<?php

namespace App\Domain\Warga\Services;

use App\Domain\Shared\Crypto\FieldEncrypter;
use App\Domain\Shared\Crypto\FileRotationStatus;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Penyimpanan file sementara impor (source staging & file kredensial) secara terenkripsi
 * di disk privat menggunakan FieldEncrypter.
 */
final class EncryptedImportStorage
{
    public function __construct(
        private readonly FieldEncrypter $encrypter,
        private readonly string $disk = 'local',
    ) {}

    public function putEncrypted(string $category, string $extension, string $plaintextBytes): string
    {
        $now = Date::now();
        $path = sprintf(
            'imports/%s/%s/%s/%s.%s.enc',
            $category,
            $now->format('Y'),
            $now->format('m'),
            strtolower((string) Str::ulid()),
            $extension,
        );

        $encrypted = $this->encrypter->encrypt($plaintextBytes);

        if (! $this->storage()->put($path, $encrypted)) {
            throw new RuntimeException('Gagal menyimpan file impor terenkripsi.');
        }

        return $path;
    }

    public function getDecrypted(string $path): ?string
    {
        $normalized = $this->normalizeRelativePath($path);

        if ($normalized === null || ! $this->storage()->exists($normalized)) {
            return null;
        }

        $encrypted = $this->storage()->get($normalized);

        if ($encrypted === null) {
            return null;
        }

        return $this->encrypter->decrypt($encrypted);
    }

    public function exists(string $path): bool
    {
        $normalized = $this->normalizeRelativePath($path);

        return $normalized !== null && $this->storage()->exists($normalized);
    }

    public function rotateEncryption(string $path, bool $dryRun = false): FileRotationStatus
    {
        $normalized = $this->normalizeRelativePath($path);

        if ($normalized === null || ! $this->storage()->exists($normalized)) {
            return FileRotationStatus::Missing;
        }

        $raw = $this->storage()->get($normalized);

        if ($raw === null || $raw === '') {
            throw new DecryptException('File impor terenkripsi kosong atau tidak dapat dibaca.');
        }

        if (! $this->encrypter->needsReencryption($raw)) {
            return FileRotationStatus::Skipped;
        }

        $plaintext = $this->encrypter->decrypt($raw);

        if ($dryRun) {
            return FileRotationStatus::Rotated;
        }

        $rotated = $this->encrypter->encrypt($plaintext);

        if (! $this->storage()->put($normalized, $rotated)) {
            throw new RuntimeException('Gagal menulis ulang file impor terenkripsi.');
        }

        return FileRotationStatus::Rotated;
    }

    public function delete(?string $path): bool
    {
        if ($path === null || $path === '') {
            return false;
        }

        $normalized = $this->normalizeRelativePath($path);

        if ($normalized === null || ! $this->storage()->exists($normalized)) {
            return false;
        }

        return $this->storage()->delete($normalized);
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
