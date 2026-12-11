<?php

namespace App\Domain\Shared\Crypto;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\EncryptException;
use InvalidArgumentException;
use SensitiveParameter;

/**
 * Enkripsi level aplikasi memakai AES-256-GCM dengan kunci khusus (terpisah dari APP_KEY).
 *
 * Format simpan: v1:<key_id>:<base64(iv||ciphertext||tag)>
 * - iv: 12 byte acak per nilai
 * - tag: 16 byte authentication tag GCM
 * - AAD: "v1:<key_id>" untuk mengikat versi dan identitas kunci
 */
final class FieldEncrypter
{
    private const VERSION = 'v1';

    private const CIPHER = 'aes-256-gcm';

    private const KEY_LENGTH = 32;

    private const IV_LENGTH = 12;

    private const TAG_LENGTH = 16;

    private readonly string $key;

    private readonly string $keyId;

    /** @var array<string, string> */
    private readonly array $keysById;

    /**
     * @param  list<string>  $previousKeys
     */
    public function __construct(
        #[SensitiveParameter] string $key,
        #[SensitiveParameter] array $previousKeys = [],
    ) {
        $this->key = self::parseKey($key, 'DATA_ENCRYPTION_KEY');
        $this->keyId = self::deriveKeyId($this->key);

        $keysById = [$this->keyId => $this->key];

        foreach ($previousKeys as $previousKey) {
            if (trim($previousKey) === '') {
                continue;
            }

            $rawPrevious = self::parseKey($previousKey, 'DATA_ENCRYPTION_KEY_PREVIOUS');
            $keysById[self::deriveKeyId($rawPrevious)] = $rawPrevious;
        }

        $this->keysById = $keysById;
    }

    public static function fromConfig(): self
    {
        $currentKey = config('nusawarga.crypto.data_encryption_key');

        if (! is_string($currentKey) || trim($currentKey) === '') {
            throw new InvalidArgumentException('DATA_ENCRYPTION_KEY belum dikonfigurasi.');
        }

        $previousRaw = config('nusawarga.crypto.data_encryption_key_previous');
        $previousKeys = is_string($previousRaw) && trim($previousRaw) !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $previousRaw)), static fn (string $k): bool => $k !== ''))
            : [];

        return new self($currentKey, $previousKeys);
    }

    public static function parseKey(#[SensitiveParameter] string $encodedKey, string $name = 'key'): string
    {
        $trimmed = trim($encodedKey);

        if ($trimmed === '') {
            throw new InvalidArgumentException("{$name} tidak boleh kosong.");
        }

        if (str_starts_with($trimmed, 'base64:')) {
            $trimmed = substr($trimmed, 7);
        }

        $decoded = base64_decode($trimmed, true);

        if ($decoded === false || strlen($decoded) !== self::KEY_LENGTH) {
            throw new InvalidArgumentException("{$name} harus berupa kunci 32 byte dalam format base64.");
        }

        return $decoded;
    }

    public static function deriveKeyId(#[SensitiveParameter] string $rawKey): string
    {
        return substr(hash('sha256', $rawKey), 0, 8);
    }

    public function keyId(): string
    {
        return $this->keyId;
    }

    public function encrypt(#[SensitiveParameter] string $plaintext): string
    {
        $iv = random_bytes(self::IV_LENGTH);
        $header = self::VERSION.':'.$this->keyId;
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $this->key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $header,
            self::TAG_LENGTH,
        );

        if ($ciphertext === false || strlen($tag) !== self::TAG_LENGTH) {
            throw new EncryptException('Gagal mengenkripsi data.');
        }

        return $header.':'.base64_encode($iv.$ciphertext.$tag);
    }

    public function decrypt(string $payload): string
    {
        [$version, $keyId, $encoded] = $this->parsePayload($payload);

        if ($version !== self::VERSION) {
            throw new DecryptException('Versi ciphertext tidak didukung.');
        }

        $key = $this->keysById[$keyId] ?? null;

        if ($key === null) {
            throw new DecryptException('Kunci dekripsi tidak dikenali.');
        }

        $binary = base64_decode($encoded, true);

        if ($binary === false || strlen($binary) < self::IV_LENGTH + self::TAG_LENGTH) {
            throw new DecryptException('Payload ciphertext tidak valid.');
        }

        $iv = substr($binary, 0, self::IV_LENGTH);
        $tag = substr($binary, -self::TAG_LENGTH);
        $ciphertext = substr($binary, self::IV_LENGTH, strlen($binary) - self::IV_LENGTH - self::TAG_LENGTH);
        $header = $version.':'.$keyId;

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $header,
        );

        if ($plaintext === false) {
            throw new DecryptException('Gagal mendekripsi data.');
        }

        return $plaintext;
    }

    public function needsReencryption(string $payload): bool
    {
        [$version, $keyId] = $this->parsePayload($payload);

        return $version !== self::VERSION || $keyId !== $this->keyId;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function parsePayload(string $payload): array
    {
        $parts = explode(':', $payload, 3);

        if (count($parts) !== 3 || $parts[0] === '' || $parts[1] === '' || $parts[2] === '') {
            throw new DecryptException('Format ciphertext tidak valid.');
        }

        return [$parts[0], $parts[1], $parts[2]];
    }
}
