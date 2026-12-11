<?php

namespace App\Domain\Shared\Files;

use InvalidArgumentException;

final readonly class PrivateFileUploadOptions
{
    public const int MAX_BYTES_ATTACHMENT = 2 * 1024 * 1024;

    public const int MAX_BYTES_PHOTO = 5 * 1024 * 1024;

    public const int DEFAULT_MAX_IMAGE_DIMENSION = 1600;

    /** @var list<string> */
    public const array IMAGE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /** @var list<string> */
    public const array ATTACHMENT_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/pdf',
    ];

    /**
     * @param  list<string>  $allowedMimes
     */
    public function __construct(
        public string $module,
        public array $allowedMimes = self::ATTACHMENT_MIMES,
        public int $maxBytes = self::MAX_BYTES_ATTACHMENT,
        public bool $encrypt = false,
        public int $maxImageDimension = self::DEFAULT_MAX_IMAGE_DIMENSION,
        public int $jpegQuality = 85,
    ) {
        if (! preg_match('/^[a-z0-9][a-z0-9_-]{0,39}$/', $this->module)) {
            throw new InvalidArgumentException('Nama modul penyimpanan tidak valid.');
        }

        if ($this->allowedMimes === []) {
            throw new InvalidArgumentException('Daftar tipe MIME yang diizinkan tidak boleh kosong.');
        }

        if ($this->maxBytes <= 0) {
            throw new InvalidArgumentException('Batas ukuran file harus lebih besar dari nol.');
        }

        if ($this->maxImageDimension <= 0) {
            throw new InvalidArgumentException('Batas dimensi gambar harus lebih besar dari nol.');
        }
    }

    public static function documentAttachment(): self
    {
        return new self(
            module: 'lampiran',
            allowedMimes: self::ATTACHMENT_MIMES,
            maxBytes: self::MAX_BYTES_ATTACHMENT,
            encrypt: true,
        );
    }

    public static function cashReceipt(): self
    {
        return new self(
            module: 'nota',
            allowedMimes: self::ATTACHMENT_MIMES,
            maxBytes: self::MAX_BYTES_ATTACHMENT,
            encrypt: true,
        );
    }

    public static function announcementImage(): self
    {
        return new self(
            module: 'pengumuman',
            allowedMimes: self::IMAGE_MIMES,
            maxBytes: self::MAX_BYTES_ATTACHMENT,
            encrypt: false,
        );
    }

    public static function complaintPhoto(): self
    {
        return new self(
            module: 'pengaduan',
            allowedMimes: self::IMAGE_MIMES,
            maxBytes: self::MAX_BYTES_PHOTO,
            encrypt: false,
        );
    }

    public static function eventPhoto(): self
    {
        return new self(
            module: 'dokumentasi',
            allowedMimes: self::IMAGE_MIMES,
            maxBytes: self::MAX_BYTES_PHOTO,
            encrypt: false,
        );
    }
}
