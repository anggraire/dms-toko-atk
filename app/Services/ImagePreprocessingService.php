<?php

namespace App\Services;

use Throwable;

class ImagePreprocessingService
{
    private const MAX_PIXELS = 25000000;
    private const MIN_WIDTH = 1000;
    private const MAX_WIDTH = 1400;
    private const MAX_HEIGHT = 1900;

    /**
     * Jalur abu-abu untuk teks cetak (dipakai CV Karyawan maupun Faktur).
     * Murah: tidak ada putaran piksel, hanya filter GD.
     *
     * @return array{gray: string, temp: string[]}|null  null kalau gagal / GD tidak aktif
     */
    public function gray(string $path): ?array
    {
        try {
            $src = $this->loadNormalized($path);

            if (! $src) {
                return null;
            }

            imagefilter($src, IMG_FILTER_GRAYSCALE);
            imagefilter($src, IMG_FILTER_CONTRAST, -25);

            $grayPath = $this->tempPath();
            imagepng($src, $grayPath, 1);

            return ['gray' => $grayPath, 'temp' => [$grayPath]];
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Jalur kontras tinggi ringan (fallback jika jalur gray gagal membaca faktur berwarna/pudar).
     * Menggunakan filter GD native (tanpa loop piksel PHP) agar tetap sangat cepat.
     *
     * @return array{red: string, stamp: ?string, temp: string[]}|null
     */
    public function color(string $path): ?array
    {
        try {
            $src = $this->loadNormalized($path);

            if (! $src) {
                return null;
            }

            imagefilter($src, IMG_FILTER_GRAYSCALE);
            imagefilter($src, IMG_FILTER_CONTRAST, -45);
            imagefilter($src, IMG_FILTER_BRIGHTNESS, 10);

            $redPath = $this->tempPath();
            imagepng($src, $redPath, 1);

            return [
                'red' => $redPath,
                'stamp' => null,
                'temp' => [$redPath],
            ];
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Muat gambar, putar sesuai EXIF, lalu samakan lebarnya. Null kalau GD mati / gambar tidak valid. */
    private function loadNormalized(string $path)
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $info = @getimagesize($path);

        if (! $info || ($info[0] * $info[1]) > self::MAX_PIXELS) {
            return null;
        }

        // Jangan menaikkan memory_limit secara paksa; biarkan batas server mengendalikan RAM.

        $src = $this->load($path, $info[2]);

        if (! $src) {
            return null;
        }

        $src = $this->fixOrientation($src, $path, $info[2]);

        return $this->normalizeWidth($src);
    }

    public function crop(string $pngPath, int $x, int $y, int $width, int $height, int $scale = 3): ?string
    {
        if (! function_exists('imagecreatefrompng')) {
            return null;
        }

        try {
            $image = @imagecreatefrompng($pngPath);

            if (! $image) {
                return null;
            }

            $x = max(0, $x);
            $y = max(0, $y);
            $width = min($width, imagesx($image) - $x);
            $height = min($height, imagesy($image) - $y);

            if ($x >= imagesx($image) || $y >= imagesy($image) || $width < 20 || $height < 10) {
                return null;
            }

            $cropped = imagecrop($image, ['x' => $x, 'y' => $y, 'width' => $width, 'height' => $height]);

            if (! $cropped) {
                return null;
            }

            $scaled = imagescale($cropped, $width * $scale, -1, IMG_BICUBIC);

            if (! $scaled) {
                return null;
            }

            $pad = 24;
            $sw = imagesx($scaled);
            $sh = imagesy($scaled);
            $canvas = imagecreatetruecolor($sw + 2 * $pad, $sh + 2 * $pad);
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            imagecopy($canvas, $scaled, $pad, $pad, 0, 0, $sw, $sh);

            $output = $this->tempPath();
            imagepng($canvas, $output, 1);

            return is_file($output) ? $output : null;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /** @param string[] $paths */
    public function cleanup(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    private function load(string $path, int $type)
    {
        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };

        if (! $image) {
            return false;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);

        return $canvas;
    }

    private function normalizeWidth($image)
    {
        $width = imagesx($image);
        $height = imagesy($image);

        $targetW = $width;
        if ($width < self::MIN_WIDTH) {
            $targetW = (int) round($width * min(3, self::MIN_WIDTH / $width));
        } elseif ($width > self::MAX_WIDTH) {
            $targetW = self::MAX_WIDTH;
        }

        $projectedH = (int) round($height * ($targetW / max(1, $width)));
        if ($projectedH > self::MAX_HEIGHT) {
            $targetW = max(600, (int) round($width * (self::MAX_HEIGHT / max(1, $height))));
        }

        if ($targetW === $width) {
            return $image;
        }

        $scaled = imagescale($image, $targetW, -1, IMG_BICUBIC);

        return $scaled ?: $image;
    }

    private function fixOrientation($image, string $path, int $type)
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        // Area kosong setelah rotasi harus putih, bukan hitam.
        $rotated = imagerotate($image, $angle, imagecolorallocate($image, 255, 255, 255));

        return $rotated ?: $image;
    }

    private function tempPath(): string
    {
        // tempnam() membuat nama unik secara atomik, lebih aman daripada uniqid().
        $base = tempnam(sys_get_temp_dir(), 'ocr_');

        if ($base === false) {
            throw new \RuntimeException('Tidak dapat membuat file sementara OCR.');
        }

        $path = $base . '.png';

        if (! @rename($base, $path)) {
            @unlink($base);
            throw new \RuntimeException('Tidak dapat menyiapkan file sementara OCR.');
        }

        return $path;
    }
}