<?php

use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Shared\Files\PrivateFileDescriptor;
use App\Domain\Shared\Files\PrivateFileRegistry;
use App\Domain\Shared\Files\PrivateFileResolver;
use App\Domain\Shared\Files\PrivateFileStore;
use App\Domain\Shared\Files\PrivateFileUploadOptions;
use App\Domain\Shared\Files\StoredPrivateFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

function makeOwnedAttachment(int $ownerUserId): object
{
    return new readonly class($ownerUserId)
    {
        public function __construct(public int $ownerUserId) {}
    };
}

function makeDownloadTestPdf(string $filename = 'lampiran-ktp.pdf'): UploadedFile
{
    $tmp = tempnam(sys_get_temp_dir(), 'nw_dl_pdf_');
    file_put_contents($tmp, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");

    return new UploadedFile($tmp, $filename, 'application/pdf', null, true);
}

function makeDownloadTestJpeg(string $filename = 'bukti.jpg'): UploadedFile
{
    $image = imagecreatetruecolor(320, 240);
    $color = imagecolorallocate($image, 10, 140, 90);
    imagefilledrectangle($image, 0, 0, 320, 240, $color);

    ob_start();
    imagejpeg($image, null, 85);
    $jpeg = (string) ob_get_clean();

    $tmp = tempnam(sys_get_temp_dir(), 'nw_dl_jpg_');
    file_put_contents($tmp, $jpeg);

    return new UploadedFile($tmp, $filename, 'image/jpeg', null, true);
}

beforeEach(function (): void {
    Storage::fake('local');

    Gate::define('download', fn (User $user, object $attachment): bool => property_exists($attachment, 'ownerUserId') && $user->id === $attachment->ownerUserId);
});

afterEach(function (): void {
    app(PrivateFileRegistry::class)->forget('lampiran');
    app(PrivateFileRegistry::class)->forget('pengaduan');
});

it('redirects unauthenticated visitors to login when requesting a private file', function (): void {
    $this->get('/files/lampiran/01jtestpublicid000000000000')
        ->assertRedirect('/login');
});

it('allows the owner to download an encrypted PDF with safe headers and returns 404 to non-owners', function (): void {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $pdf = makeDownloadTestPdf('surat "penting" ../ktp.pdf');
    $expectedPlaintext = (string) file_get_contents($pdf->getRealPath());

    $stored = app(PrivateFileStore::class)->store($pdf, PrivateFileUploadOptions::documentAttachment());

    $attachment = makeOwnedAttachment($owner->id);
    $publicId = '01jtestlampiran00000000001';

    app(PrivateFileRegistry::class)->register('lampiran', new class($stored, $attachment, $publicId) implements PrivateFileResolver
    {
        public function __construct(
            private readonly StoredPrivateFile $stored,
            private readonly object $attachment,
            private readonly string $publicId,
        ) {}

        public function resolve(string $publicId): ?PrivateFileDescriptor
        {
            if ($publicId !== $this->publicId) {
                return null;
            }

            return new PrivateFileDescriptor(
                path: $this->stored->path,
                mime: $this->stored->mime,
                originalName: $this->stored->originalName,
                isEncrypted: $this->stored->isEncrypted,
                policySubject: $this->attachment,
                policyAbility: 'download',
                auditAction: 'attachment.downloaded',
            );
        }
    });

    // Pastikan ciphertext di disk tidak sama dengan plaintext.
    expect(Storage::disk('local')->get($stored->path))->not->toBe($expectedPlaintext);

    // Pemilik boleh mengunduh dan menerima plaintext utuh + header aman.
    $ownerResponse = $this->actingAs($owner)->get("/files/lampiran/{$publicId}");

    $ownerResponse->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($ownerResponse->getContent())->toBe($expectedPlaintext)
        ->and($ownerResponse->headers->get('Content-Disposition'))->toStartWith('attachment;')
        ->and($ownerResponse->headers->get('Content-Disposition'))->not->toContain('..')
        ->and($ownerResponse->headers->get('Cache-Control'))->toContain('private')
        ->and($ownerResponse->headers->get('Cache-Control'))->toContain('no-store');

    expect(AuditLog::query()->where('action', 'attachment.downloaded')->where('actor_user_id', $owner->id)->exists())
        ->toBeTrue();

    // Pengguna lain (bukan pemilik) mendapat 404, bukan 403.
    $this->actingAs($otherUser)
        ->get("/files/lampiran/{$publicId}")
        ->assertNotFound();

    // File privat tidak dapat diakses lewat URL publik.
    $this->actingAs($owner)
        ->get('/storage/'.$stored->path)
        ->assertNotFound();

    expect(file_exists(public_path($stored->path)))->toBeFalse()
        ->and(file_exists(public_path('storage/'.$stored->path)))->toBeFalse();
});

it('serves unencrypted private images inline with nosniff and private no-store headers', function (): void {
    $owner = User::factory()->create();

    $jpeg = makeDownloadTestJpeg('foto-aduan.jpg');
    $stored = app(PrivateFileStore::class)->store($jpeg, PrivateFileUploadOptions::complaintPhoto());
    $expectedBytes = (string) app(PrivateFileStore::class)->read($stored->path, false);

    $attachment = makeOwnedAttachment($owner->id);
    $publicId = '01jtestaduan00000000000001';

    app(PrivateFileRegistry::class)->register('pengaduan', new class($stored, $attachment, $publicId) implements PrivateFileResolver
    {
        public function __construct(
            private readonly StoredPrivateFile $stored,
            private readonly object $attachment,
            private readonly string $publicId,
        ) {}

        public function resolve(string $publicId): ?PrivateFileDescriptor
        {
            if ($publicId !== $this->publicId) {
                return null;
            }

            return new PrivateFileDescriptor(
                path: $this->stored->path,
                mime: $this->stored->mime,
                originalName: $this->stored->originalName,
                isEncrypted: false,
                policySubject: $this->attachment,
                policyAbility: 'download',
            );
        }
    });

    $response = $this->actingAs($owner)->get("/files/pengaduan/{$publicId}");

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->getContent())->toBe($expectedBytes)
        ->and($response->headers->get('Content-Disposition'))->toStartWith('inline;')
        ->and($response->headers->get('Cache-Control'))->toContain('private')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('returns 404 for unknown modules or unknown public IDs', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/files/modul_tidak_ada/01junknown0000000000000000')
        ->assertNotFound();
});
