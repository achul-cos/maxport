<?php

namespace App\Services\Products;

use GdImage;
use RuntimeException;

/** Mengubah foto unggahan menjadi WebP maksimal 1920 px dengan watermark MAXPORT di tengah. */
class ProductImageProcessor
{
    public const MAX_SIDE = 1920;

    /** GD memakai 4 byte per piksel, jadi batas ini menjaga proses di bawah memory_limit 256M. */
    public const MAX_PIXELS = 40_000_000;

    private const QUALITY = 82;

    /** Bagian lebar dan tinggi foto yang boleh ditempati watermark. */
    private const WATERMARK_SHARE = 0.5;

    /** @throws RuntimeException dengan pesan yang bisa ditampilkan ke pengguna */
    public function toWebp(string $file): string
    {
        [$width, $height, $type] = @getimagesize($file) ?: [0, 0, 0];

        if ($width * $height > self::MAX_PIXELS) {
            throw new RuntimeException('has too many pixels. The limit is 40 megapixels.');
        }

        $source = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file),
            default => false,
        };

        if (! $source) {
            throw new RuntimeException('could not be read. Please use a JPG, PNG, or still WebP file.');
        }

        // Diperkecil dulu, baru diputar, supaya hemat memori.
        $image = $this->resize($source, $width, $height);
        unset($source);
        $image = $type === IMAGETYPE_JPEG ? $this->upright($image, $file) : $image;
        $this->watermark($image);

        ob_start();
        $encoded = imagewebp($image, null, self::QUALITY);
        $webp = ob_get_clean();

        if (! $encoded || ! $webp) {
            throw new RuntimeException('could not be converted. Please try another file.');
        }

        return $webp;
    }

    private function resize(GdImage $source, int $width, int $height): GdImage
    {
        $scale = min(1, self::MAX_SIDE / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $image = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $image;
    }

    /** Kamera ponsel menyimpan arah foto di EXIF, yang hilang saat diubah ke WebP. */
    private function upright(GdImage $image, string $file): GdImage
    {
        $orientation = (int) ((@exif_read_data($file) ?: [])['Orientation'] ?? 1);

        $angle = match ($orientation) {
            3, 4 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };

        if ($angle !== 0) {
            $image = imagerotate($image, $angle, 0);
        }
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    private function watermark(GdImage $image): void
    {
        // Logo putih dari public/logo/maxport-horizontal-white.svg, sudah beropasitas 20%.
        $logo = imagecreatefrompng(resource_path('images/watermark.png'));
        $width = imagesx($image);
        $height = imagesy($image);

        $scale = self::WATERMARK_SHARE * min($width / imagesx($logo), $height / imagesy($logo));
        $logoWidth = max(1, (int) round(imagesx($logo) * $scale));
        $logoHeight = max(1, (int) round(imagesy($logo) * $scale));

        imagealphablending($image, true);
        imagecopyresampled(
            $image, $logo,
            intdiv($width - $logoWidth, 2), intdiv($height - $logoHeight, 2), 0, 0,
            $logoWidth, $logoHeight, imagesx($logo), imagesy($logo)
        );
        imagesavealpha($image, true);
    }
}
