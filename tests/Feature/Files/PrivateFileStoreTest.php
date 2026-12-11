<?php

use App\Domain\Shared\Crypto\FieldEncrypter;
use App\Domain\Shared\Files\ImageProcessor;
use App\Domain\Shared\Files\InvalidPrivateFileException;
use App\Domain\Shared\Files\PrivateFileStore;
use App\Domain\Shared\Files\PrivateFileUploadOptions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Buat file JPEG asli di direktori sementara, opsional dengan segmen EXIF APP1 berisi GPS/Make.
 */
function makeTempJpeg(int $width, int $height, bool $withExif = false, string $filename = 'photo.jpg'): UploadedFile
{
    $image = imagecreatetruecolor($width, $height);
    $color = imagecolorallocate($image, 42, 120, 200);
    imagefilledrectangle($image, 0, 0, $width, $height, $color);

    ob_start();
    imagejpeg($image, null, 90);
    $jpeg = (string) ob_get_clean();

    if ($withExif) {
        $jpeg = injectExifSegment($jpeg);
    }

    $tmp = tempnam(sys_get_temp_dir(), 'nw_img_');
    file_put_contents($tmp, $jpeg);

    return new UploadedFile($tmp, $filename, 'image/jpeg', null, true);
}

/**
 * Sisipkan segmen EXIF APP1 minimal dengan tag Make = "NusawargaGPS" setelah SOI (FFD8).
 */
function injectExifSegment(string $jpeg): string
{
    $makeValue = "NusawargaGPS\0";
    $makeOffset = 8 + 2 + 12 + 4; // TIFF header (8) + entry count (2) + 1 entry (12) + next IFD (4)

    $tiff = 'II'
        .pack('v', 42)
        .pack('V', 8)
        .pack('v', 1)
        .pack('v', 0x010F) // Make tag
        .pack('v', 2)      // ASCII
        .pack('V', strlen($makeValue))
        .pack('V', $makeOffset)
        .pack('V', 0)
        .$makeValue;

    $payload = "Exif\0\0".$tiff;
    $app1 = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;

    return substr($jpeg, 0, 2).$app1.substr($jpeg, 2);
}

function makeTempPdf(string $filename = 'lampiran.pdf', int $paddingBytes = 0): UploadedFile
{
    $content = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n";

    if ($paddingBytes > 0) {
        $content .= str_repeat('%', $paddingBytes)."\n";
    }

    $content .= "%%EOF\n";

    $tmp = tempnam(sys_get_temp_dir(), 'nw_pdf_');
    file_put_contents($tmp, $content);

    return new UploadedFile($tmp, $filename, 'application/pdf', null, true);
}

beforeEach(function (): void {
    Storage::fake('local');
});

it('rejects a PHP script renamed to .jpg based on file content MIME detection', function (): void {
    $tmp = tempnam(sys_get_temp_dir(), 'nw_php_');
    file_put_contents($tmp, "<?php echo 'malicious'; ?>");

    $fakeImage = new UploadedFile($tmp, 'foto-ktp.jpg', 'image/jpeg', null, true);
    $store = app(PrivateFileStore::class);

    expect(fn () => $store->store($fakeImage, PrivateFileUploadOptions::documentAttachment()))
        ->toThrow(InvalidPrivateFileException::class, 'Tipe file tidak diizinkan.');
});

it('rejects a corrupt file claiming to be JPEG', function (): void {
    $tmp = tempnam(sys_get_temp_dir(), 'nw_bad_');
    file_put_contents($tmp, "\xFF\xD8\xFF\xE0not-actually-a-valid-jpeg-stream");

    $badImage = new UploadedFile($tmp, 'rusak.jpg', 'image/jpeg', null, true);
    $store = app(PrivateFileStore::class);

    expect(fn () => $store->store($badImage, PrivateFileUploadOptions::announcementImage()))
        ->toThrow(InvalidPrivateFileException::class);
});

it('rejects files exceeding the configured size limit', function (): void {
    $oversizedPdf = makeTempPdf('besar.pdf', 3 * 1024 * 1024);
    $store = app(PrivateFileStore::class);

    expect(fn () => $store->store($oversizedPdf, PrivateFileUploadOptions::documentAttachment()))
        ->toThrow(InvalidPrivateFileException::class, 'melebihi batas maksimum');
});

it('rejects PDF when the upload profile only allows images', function (): void {
    $pdf = makeTempPdf('dokumen.pdf');
    $store = app(PrivateFileStore::class);

    expect(fn () => $store->store($pdf, PrivateFileUploadOptions::complaintPhoto()))
        ->toThrow(InvalidPrivateFileException::class, 'Tipe file tidak diizinkan.');
});

it('resizes landscape and portrait images to max 1600 px on the longest side and strips EXIF metadata', function (): void {
    $store = app(PrivateFileStore::class);

    $landscape = makeTempJpeg(2400, 1200, withExif: true, filename: 'gedung.jpg');
    $storedLandscape = $store->store($landscape, PrivateFileUploadOptions::complaintPhoto());

    expect($storedLandscape->width)->toBe(1600)
        ->and($storedLandscape->height)->toBe(800)
        ->and($storedLandscape->mime)->toBe('image/jpeg')
        ->and($storedLandscape->isEncrypted)->toBeFalse()
        ->and($storedLandscape->path)->toMatch('#^pengaduan/\d{4}/\d{2}/[0-9a-z]{26}\.jpg$#');

    $savedBytes = $store->read($storedLandscape->path, false);

    expect($savedBytes)->not->toBeNull()
        ->and(hash('sha256', (string) $savedBytes))->toBe($storedLandscape->sha256)
        ->and((string) $savedBytes)->not->toContain('NusawargaGPS')
        ->and((string) $savedBytes)->not->toContain("Exif\0\0");

    $dimensions = getimagesizefromstring((string) $savedBytes);
    expect($dimensions[0])->toBe(1600)
        ->and($dimensions[1])->toBe(800);

    $portrait = makeTempJpeg(1000, 2000, withExif: false, filename: 'potret.jpg');
    $storedPortrait = $store->store($portrait, PrivateFileUploadOptions::eventPhoto());

    expect($storedPortrait->width)->toBe(800)
        ->and($storedPortrait->height)->toBe(1600);
});

it('does not upscale images smaller than 1600 px while still stripping EXIF', function (): void {
    $store = app(PrivateFileStore::class);
    $small = makeTempJpeg(640, 480, withExif: true, filename: 'kecil.jpg');

    $stored = $store->store($small, PrivateFileUploadOptions::announcementImage());
    $savedBytes = (string) $store->read($stored->path, false);

    expect($stored->width)->toBe(640)
        ->and($stored->height)->toBe(480)
        ->and($savedBytes)->not->toContain('NusawargaGPS');
});

it('stores encrypted attachments as ciphertext on disk and returns plaintext when read', function (): void {
    $store = app(PrivateFileStore::class);
    $pdf = makeTempPdf('surat-pengantar.pdf');
    $originalPlaintext = file_get_contents($pdf->getRealPath());

    $stored = $store->store($pdf, PrivateFileUploadOptions::documentAttachment());
    $rawOnDisk = Storage::disk('local')->get($stored->path);

    expect($stored->isEncrypted)->toBeTrue()
        ->and($stored->mime)->toBe('application/pdf')
        ->and($stored->width)->toBeNull()
        ->and($stored->height)->toBeNull()
        ->and($stored->sha256)->toBe(hash('sha256', (string) $originalPlaintext))
        ->and($rawOnDisk)->not->toBe($originalPlaintext)
        ->and((string) $rawOnDisk)->toStartWith('v1:')
        ->and((string) $rawOnDisk)->not->toContain('%PDF-1.4');

    $decrypted = $store->read($stored->path, encrypted: true);

    expect($decrypted)->toBe($originalPlaintext);
});

it('re-encrypts files after key rotation', function (): void {
    $oldKey = 'base64:'.base64_encode(random_bytes(32));
    $newKey = 'base64:'.base64_encode(random_bytes(32));

    $oldStore = new PrivateFileStore(new FieldEncrypter($oldKey), new ImageProcessor);
    $pdf = makeTempPdf('nota-kas.pdf');
    $originalPlaintext = file_get_contents($pdf->getRealPath());

    $stored = $oldStore->store($pdf, PrivateFileUploadOptions::cashReceipt());
    $beforeRotation = Storage::disk('local')->get($stored->path);

    $rotatedStore = new PrivateFileStore(new FieldEncrypter($newKey, [$oldKey]), new ImageProcessor);

    expect($rotatedStore->reencrypt($stored->path))->toBeTrue();

    $afterRotation = Storage::disk('local')->get($stored->path);
    expect($afterRotation)->not->toBe($beforeRotation);

    $newOnlyStore = new PrivateFileStore(new FieldEncrypter($newKey), new ImageProcessor);
    expect($newOnlyStore->read($stored->path, encrypted: true))->toBe($originalPlaintext);
});

it('rejects path traversal attempts when reading or deleting', function (): void {
    $store = app(PrivateFileStore::class);

    expect($store->read('../.env'))->toBeNull()
        ->and($store->read('/etc/passwd'))->toBeNull()
        ->and($store->read('lampiran/../../secret.txt'))->toBeNull()
        ->and($store->delete('../.env'))->toBeFalse();
});
