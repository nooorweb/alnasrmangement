<?php
namespace App\Services;

use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpKernel\Exception\HttpException;

class StudentPhoto
{
    public const WIDTH = 400;
    public const HEIGHT = 500;
    public const JPEG_QUALITY = 80;

    public static function url(?string $value): ?string
    {
        if (!$value) return null;
        if (str_starts_with($value, 'data:image/')) return $value;
        return rtrim(config('app.url'), '/').'/media/'.basename($value);
    }

    public static function isStoredFile(?string $value): bool
    {
        return is_string($value) && $value !== '' && !str_starts_with($value, 'data:');
    }

    public static function store(UploadedFile $file): string
    {
        try {
            if (self::canProcess()) {
                $compressed = self::tryCompress($file);
                if ($compressed !== null) return $compressed;
            }
            return self::encodeOriginal($file);
        } catch (HttpException $error) {
            throw $error;
        } catch (\Throwable $error) {
            report($error);
            abort(500, 'The student photo could not be saved. Please try again.');
        }
    }

    private static function canProcess(): bool
    {
        return extension_loaded('gd')
            && function_exists('imagecreatetruecolor')
            && function_exists('imagejpeg')
            && function_exists('imagecreatefromjpeg');
    }

    private static function tryCompress(UploadedFile $file): ?string
    {
        try {
            $source = self::load($file);
            if (!$source) return null;
            $fitted = self::cover($source, self::WIDTH, self::HEIGHT);
            imagedestroy($source);
            ob_start();
            $encoded = imagejpeg($fitted, null, self::JPEG_QUALITY);
            $binary = ob_get_clean();
            imagedestroy($fitted);
            if (!$encoded || !is_string($binary) || $binary === '') return null;
            return 'data:image/jpeg;base64,'.base64_encode($binary);
        } catch (\Throwable $error) {
            if (ob_get_level() > 0) @ob_end_clean();
            report($error);
            return null;
        }
    }

    private static function encodeOriginal(UploadedFile $file): string
    {
        $path = $file->getRealPath() ?: '';
        $binary = @file_get_contents($path);
        abort_unless(is_string($binary) && $binary !== '', 500, 'The student photo could not be saved. Please try again.');
        $mime = strtolower($file->getMimeType() ?: (@mime_content_type($path) ?: 'image/jpeg'));
        if ($mime === 'image/jpg') $mime = 'image/jpeg';
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) $mime = 'image/jpeg';
        return 'data:'.$mime.';base64,'.base64_encode($binary);
    }

    private static function load(UploadedFile $file): \GdImage|false
    {
        $path = $file->getRealPath();
        if (!$path) return false;
        $mime = $file->getMimeType() ?: (@mime_content_type($path) ?: '');
        $image = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($path),
            'image/png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($path) : false,
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };
        if (!$image) return false;
        if (in_array($mime, ['image/jpeg', 'image/jpg'], true)) $image = self::orient($image, $path);
        return $image;
    }

    private static function orient(\GdImage $image, string $path): \GdImage
    {
        if (!function_exists('exif_read_data')) return $image;
        $exif = @exif_read_data($path);
        if (!is_array($exif)) return $image;
        $orientation = (int) ($exif['Orientation'] ?? 1);
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };
        if ($rotated instanceof \GdImage) {
            imagedestroy($image);
            return $rotated;
        }
        return $image;
    }

    private static function cover(\GdImage $source, int $width, int $height): \GdImage
    {
        $srcW = imagesx($source);
        $srcH = imagesy($source);
        $targetRatio = $width / $height;
        $srcRatio = $srcW / max(1, $srcH);
        if ($srcRatio > $targetRatio) {
            $cropH = $srcH;
            $cropW = max(1, (int) round($srcH * $targetRatio));
            $srcX = (int) (($srcW - $cropW) / 2);
            $srcY = 0;
        } else {
            $cropW = $srcW;
            $cropH = max(1, (int) round($srcW / $targetRatio));
            $srcX = 0;
            $srcY = (int) (($srcH - $cropH) / 2);
        }
        $canvas = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $source, 0, 0, $srcX, $srcY, $width, $height, $cropW, $cropH);
        return $canvas;
    }
}
