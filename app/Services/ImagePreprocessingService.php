<?php

namespace App\Services;

use Throwable;

class ImagePreprocessingService
{
    private const MAX_PIXELS = 25000000;
    private const MIN_WIDTH = 1200;
    private const MAX_WIDTH = 1800;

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
            imagepng($src, $grayPath);
            imagedestroy($src);

            return ['gray' => $grayPath, 'temp' => [$grayPath]];
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Jalur warna, KHUSUS Faktur (tabel berwarna, kertas berwarna, stempel LUNAS).
     * Mahal karena ada putaran piksel di PHP, jadi CV Karyawan tidak memanggil ini.
     * Gambar dinormalisasi dengan cara yang sama seperti gray(), jadi koordinat kata
     * dari kedua jalur sebangun.
     *
     *  - red  : nilai R dijadikan abu-abu.
     *  - stamp: "kemerahan" (R dikurangi G/B terbesar) dibalik, sehingga hanya merah pekat yang gelap.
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

            $width = imagesx($src);
            $height = imagesy($src);

            $red = imagecreatetruecolor($width, $height);
            $stamp = imagecreatetruecolor($width, $height);
            imagefill($stamp, 0, 0, imagecolorallocate($stamp, 255, 255, 255));

            $ink = 0;
            $minX = $width;
            $minY = $height;
            $maxX = -1;
            $maxY = -1;

            for ($y = 0; $y < $height; $y++) {
                for ($x = 0; $x < $width; $x++) {
                    $rgb = imagecolorat($src, $x, $y);
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $b = $rgb & 0xFF;

                    imagesetpixel($red, $x, $y, ($r << 16) | ($r << 8) | $r);

                    $redness = $r - max($g, $b);

                    if ($redness > 20) {
                        $v = max(0, 255 - (int) round($redness * 1.6));
                        imagesetpixel($stamp, $x, $y, ($v << 16) | ($v << 8) | $v);

                        if ($v < 128) {
                            $ink++;
                            $minX = min($minX, $x);
                            $minY = min($minY, $y);
                            $maxX = max($maxX, $x);
                            $maxY = max($maxY, $y);
                        }
                    }
                }
            }

            imagedestroy($src);
            imagefilter($red, IMG_FILTER_CONTRAST, -25);

            $stampPath = $this->saveStampCrop($stamp, $width, $height, $ink, $minX, $minY, $maxX, $maxY);
            imagedestroy($stamp);

            $redPath = $this->tempPath();
            imagepng($red, $redPath);
            imagedestroy($red);

            return [
                'red' => $redPath,
                'stamp' => $stampPath,
                'temp' => array_values(array_filter([$redPath, $stampPath])),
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
                imagedestroy($image);

                return null;
            }

            $cropped = imagecrop($image, ['x' => $x, 'y' => $y, 'width' => $width, 'height' => $height]);
            imagedestroy($image);

            if (! $cropped) {
                return null;
            }

            $scaled = imagescale($cropped, $width * $scale, -1, IMG_BICUBIC);
            imagedestroy($cropped);

            if (! $scaled) {
                return null;
            }

            $pad = 24;
            $sw = imagesx($scaled);
            $sh = imagesy($scaled);
            $canvas = imagecreatetruecolor($sw + 2 * $pad, $sh + 2 * $pad);
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            imagecopy($canvas, $scaled, $pad, $pad, 0, 0, $sw, $sh);
            imagedestroy($scaled);

            $output = $this->tempPath();
            imagepng($canvas, $output);
            imagedestroy($canvas);

            return is_file($output) ? $output : null;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    
    public function stampCandidate(string $stampPng, int $angle, float $margin): ?string
    {
        try {
            $image = @imagecreatefrompng($stampPng);

            if (! $image) {
                return null;
            }

            if ($angle !== 0) {
                $rotated = imagerotate($image, $angle, imagecolorallocate($image, 255, 255, 255));
                imagedestroy($image);
                $image = $rotated;
            }

            if (! $image) {
                return null;
            }

            $rw = imagesx($image);
            $rh = imagesy($image);
            $x = (int) round($rw * $margin * 0.8);
            $y = (int) round($rh * $margin * 1.3);
            $w = (int) round($rw * (1 - 1.6 * $margin));
            $h = (int) round($rh * (1 - 2.6 * $margin));

            if ($w < 30 || $h < 20) {
                imagedestroy($image);

                return null;
            }

            $inner = imagecrop($image, ['x' => $x, 'y' => $y, 'width' => $w, 'height' => $h]);
            imagedestroy($image);

            if (! $inner) {
                return null;
            }

            $scaled = imagescale($inner, $w * 2, -1, IMG_BICUBIC);
            imagedestroy($inner);

            if (! $scaled) {
                return null;
            }

            $output = $this->tempPath();
            imagepng($scaled, $output);
            imagedestroy($scaled);

            return is_file($output) ? $output : null;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    
    private function saveStampCrop($stamp, int $width, int $height, int $ink, int $minX, int $minY, int $maxX, int $maxY): ?string
    {
        $area = $width * $height;

        if ($maxX < 0 || $ink < $area * 0.002 || $ink > $area * 0.15) {
            return null;
        }

        $boxW = $maxX - $minX + 1;
        $boxH = $maxY - $minY + 1;
        $ratio = $boxW / max(1, $boxH);

        // Tinta merah yang tersebar ke seluruh halaman (logo, teks cetak merah) bukan stempel.
        if ($boxW * $boxH > $area * 0.35 || $ratio < 1.2 || $ratio > 10) {
            return null;
        }

        $pad = 20;
        $x = max(0, $minX - $pad);
        $y = max(0, $minY - $pad);
        $cropped = imagecrop($stamp, [
            'x' => $x,
            'y' => $y,
            'width' => min($width - $x, $boxW + 2 * $pad),
            'height' => min($height - $y, $boxH + 2 * $pad),
        ]);

        if (! $cropped) {
            return null;
        }

        $path = $this->tempPath();
        imagepng($cropped, $path);
        imagedestroy($cropped);

        return is_file($path) ? $path : null;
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
        imagedestroy($image);

        return $canvas;
    }

    private function normalizeWidth($image)
    {
        $width = imagesx($image);

        if ($width >= self::MIN_WIDTH && $width <= self::MAX_WIDTH) {
            return $image;
        }

        $target = $width < self::MIN_WIDTH
            ? (int) round($width * min(3, self::MIN_WIDTH / $width))
            : self::MAX_WIDTH;

        $scaled = imagescale($image, $target, -1, IMG_BICUBIC);

        if ($scaled) {
            imagedestroy($image);

            return $scaled;
        }

        return $image;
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

        if ($rotated) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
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