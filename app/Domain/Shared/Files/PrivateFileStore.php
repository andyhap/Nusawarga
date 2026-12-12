<?php

namespace App\Domain\Shared\Files;

use App\Domain\Shared\Crypto\FieldEncrypter;
use App\Domain\Shared\Crypto\FileRotationStatus;
use finfo;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Penyimpanan file privat di luar public/ (storage/app/private).
 *
 * Seluruh unggahan melalui jalur ini: deteksi MIME dari isi file, batas ukuran,
 * nama acak berbasis ULID, resize + pembuangan EXIF untuk gambar, sha256 plaintext,
 * serta enkripsi AES-256-GCM opsional memakai FieldEncrypter.
 */
final class PrivateFileStore
{
    /** @var array<string, string> */
    private const array MIME_TO_EXTENSION = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    public function __construct(
        private readonly FieldEncrypter $encrypter,
        private readonly ImageProcessor $imageProcessor,
        private readonly string $disk = 'local',
    ) {}

    public function store(UploadedFile $file, PrivateFileUploadOptions $options): StoredPrivateFile
    {
        if (! $file->isValid()) {
            throw new InvalidPrivateFileException('Unggahan file tidak valid atau gagal diterima server.');
        }

        $realPath = $file->getRealPath();

        if ($realPath === false || ! is_readable($realPath)) {
            throw new InvalidPrivateFileException('File unggahan tidak dapat dibaca.');
        }

        $rawBytes = file_get_contents($realPath);

        if ($rawBytes === false || $rawBytes === '') {
            throw new InvalidPrivateFileException('File unggahan kosong atau tidak dapat dibaca.');
        }

        if (strlen($rawBytes) > $options->maxBytes) {
            $maxMb = round($options->maxBytes / (1024 * 1024), 2);

            throw new InvalidPrivateFileException("Ukuran file melebihi batas maksimum {$maxMb} MB.");
        }

        $detectedMime = $this->detectMime($rawBytes);

        if (
            ! in_array($detectedMime, $options->allowedMimes, true)
            || ! isset(self::MIME_TO_EXTENSION[$detectedMime])
        ) {
            throw new InvalidPrivateFileException('Tipe file tidak diizinkan.');
        }

        $width = null;
        $height = null;

        if ($detectedMime === 'application/pdf') {
            if (! str_starts_with($rawBytes, '%PDF-')) {
                throw new InvalidPrivateFileException('File PDF tidak valid.');
            }

            $plaintextBytes = $rawBytes;
        } else {
            $processed = $this->imageProcessor->process(
                binary: $rawBytes,
                mime: $detectedMime,
                maxDimension: $options->maxImageDimension,
                jpegQuality: $options->jpegQuality,
            );

            $plaintextBytes = $processed->bytes;
            $width = $processed->width;
            $height = $processed->height;
        }

        $sha256 = hash('sha256', $plaintextBytes);
        $sizeBytes = strlen($plaintextBytes);
        $extension = self::MIME_TO_EXTENSION[$detectedMime];
        $now = Date::now();
        $path = sprintf(
            '%s/%s/%s/%s.%s',
            $options->module,
            $now->format('Y'),
            $now->format('m'),
            strtolower((string) Str::ulid()),
            $extension,
        );

        $payloadToPersist = $options->encrypt
            ? $this->encrypter->encrypt($plaintextBytes)
            : $plaintextBytes;

        if (! $this->storage()->put($path, $payloadToPersist)) {
            throw new RuntimeException('Gagal menyimpan file ke penyimpanan privat.');
        }

        return new StoredPrivateFile(
            path: $path,
            originalName: $this->sanitizeOriginalName($file->getClientOriginalName(), $extension),
            mime: $detectedMime,
            sizeBytes: $sizeBytes,
            sha256: $sha256,
            isEncrypted: $options->encrypt,
            width: $width,
            height: $height,
        );
    }

    public function read(string $path, bool $encrypted = false): ?string
    {
        $normalizedPath = $this->normalizeRelativePath($path);

        if ($normalizedPath === null || ! $this->storage()->exists($normalizedPath)) {
            return null;
        }

        $raw = $this->storage()->get($normalizedPath);

        if ($raw === null) {
            return null;
        }

        return $encrypted ? $this->encrypter->decrypt($raw) : $raw;
    }

    public function exists(string $path): bool
    {
        $normalizedPath = $this->normalizeRelativePath($path);

        return $normalizedPath !== null && $this->storage()->exists($normalizedPath);
    }

    public function delete(string $path): bool
    {
        $normalizedPath = $this->normalizeRelativePath($path);

        if ($normalizedPath === null || ! $this->storage()->exists($normalizedPath)) {
            return false;
        }

        return $this->storage()->delete($normalizedPath);
    }

    public function reencrypt(string $path): bool
    {
        return $this->rotateEncryption($path) === FileRotationStatus::Rotated;
    }

    public function rotateEncryption(string $path, bool $dryRun = false): FileRotationStatus
    {
        $normalizedPath = $this->normalizeRelativePath($path);

        if ($normalizedPath === null || ! $this->storage()->exists($normalizedPath)) {
            return FileRotationStatus::Missing;
        }

        $raw = $this->storage()->get($normalizedPath);

        if ($raw === null || $raw === '') {
            throw new DecryptException('File terenkripsi kosong atau tidak dapat dibaca.');
        }

        if (! $this->encrypter->needsReencryption($raw)) {
            return FileRotationStatus::Skipped;
        }

        $plaintext = $this->encrypter->decrypt($raw);

        if ($dryRun) {
            return FileRotationStatus::Rotated;
        }

        $rotated = $this->encrypter->encrypt($plaintext);

        if (! $this->storage()->put($normalizedPath, $rotated)) {
            throw new RuntimeException('Gagal menulis ulang file terenkripsi.');
        }

        return FileRotationStatus::Rotated;
    }

    private function detectMime(string $bytes): string
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->buffer($bytes);

        if (! is_string($detected) || $detected === '') {
            throw new InvalidPrivateFileException('Tipe isi file tidak dapat dikenali.');
        }

        return strtolower(trim($detected));
    }

    private function sanitizeOriginalName(string $originalName, string $fallbackExtension): string
    {
        $base = basename(str_replace('\\', '/', $originalName));
        $cleaned = preg_replace('/[\x00-\x1F\x7F"\/\\\\]+/', '', $base) ?? '';
        $cleaned = trim($cleaned);

        if ($cleaned === '' || $cleaned === '.' || $cleaned === '..') {
            return 'file.'.$fallbackExtension;
        }

        return Str::limit($cleaned, 255, '');
    }

    private function normalizeRelativePath(string $path): ?string
    {
        if ($path === '' || str_contains($path, "\0") || str_contains($path, '\\') || str_starts_with($path, '/')) {
            return null;
        }

        $segments = explode('/', $path);

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
        }

        return implode('/', $segments);
    }

    private function storage(): Filesystem
    {
        return Storage::disk($this->disk);
    }
}
