<?php

namespace App\Domain\Shared\Files;

use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageManagerInterface;
use Throwable;

/**
 * Men-decode ulang gambar lewat Intervention Image (driver GD), mengecilkan sisi
 * terpanjang ke batas maksimum (NFR-03), dan membuang metadata EXIF/GPS (security.md §3).
 */
final class ImageProcessor
{
    private const int MAX_SOURCE_DIMENSION = 12000;

    private const int MAX_SOURCE_PIXELS = 64_000_000;

    private readonly ImageManagerInterface $manager;

    public function __construct(?ImageManagerInterface $manager = null)
    {
        $this->manager = $manager ?? ImageManager::usingDriver(GdDriver::class, strip: true);
    }

    public function process(
        string $binary,
        string $mime,
        int $maxDimension = PrivateFileUploadOptions::DEFAULT_MAX_IMAGE_DIMENSION,
        int $jpegQuality = 85,
    ): ProcessedImage {
        $info = @getimagesizefromstring($binary);

        if ($info === false || $info[0] <= 0 || $info[1] <= 0) {
            throw new InvalidPrivateFileException('File gambar tidak valid atau rusak.');
        }

        if (
            $info[0] > self::MAX_SOURCE_DIMENSION
            || $info[1] > self::MAX_SOURCE_DIMENSION
            || ($info[0] * $info[1]) > self::MAX_SOURCE_PIXELS
        ) {
            throw new InvalidPrivateFileException('Dimensi gambar terlalu besar untuk diproses.');
        }

        try {
            $image = $this->manager->decodeBinary($binary);
            $image->orient();
            $image->scaleDown(width: $maxDimension, height: $maxDimension);

            $quality = max(1, min(100, $jpegQuality));
            $encoder = match ($mime) {
                'image/jpeg' => new JpegEncoder(quality: $quality, strip: true),
                'image/png' => new PngEncoder(strip: true),
                'image/webp' => new WebpEncoder(quality: $quality, strip: true),
                default => throw new InvalidPrivateFileException('Format gambar tidak didukung.'),
            };

            $encoded = $image->encode($encoder);
            $bytes = $encoded->toString();
        } catch (InvalidPrivateFileException $e) {
            throw $e;
        } catch (Throwable) {
            throw new InvalidPrivateFileException('File gambar tidak dapat diproses.');
        }

        if ($bytes === '') {
            throw new InvalidPrivateFileException('Gagal menyimpan gambar yang diproses.');
        }

        return new ProcessedImage(
            bytes: $bytes,
            width: $image->width(),
            height: $image->height(),
        );
    }
}
