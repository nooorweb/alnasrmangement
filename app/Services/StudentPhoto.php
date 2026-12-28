<?php
namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class StudentPhoto
{
    public const WIDTH = 400;
    public const HEIGHT = 500;
    public const JPEG_QUALITY = 80;

    public static function url(?string $path): ?string
    {
        return $path ? rtrim(config('app.url'), '/').'/media/'.basename($path) : null;
    }

    public static function store(UploadedFile $file): string
    {
        Storage::disk('public')->makeDirectory('students');
        try {
            return self::canProcess() ? self::storeCompressed($file) : self::storeOriginal($file);
        } catch (HttpException $error) {
            throw $error;
        } catch (\Throwable $error) {
            report($error);
            abort(500, 'The student photo could not be saved. Please try again.');
        }
    }

    private static function canProcess(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatetruecolor') && function_exists('imagejpeg') && function_exists('imagecreatefromjpeg');
    }

    private static function storeCompressed(UploadedFile $file): string
    {
        $source = self::load($file);
        abort_unless($source, 422, 'The student photo could not be read. Use a JPEG, PNG or WebP image.');
        $fitted = self::cover($source, self::WIDTH, self::HEIGHT);
        imagedestroy($source);
        ob_start();
        $encoded = imagejpeg($fitted, null, self::JPEG_QUALITY);
        $binary = ob_get_clean();
        imagedestroy($fitted);
        abort_unless($encoded && is_string($binary) && $binary !== '', 500, 'The student photo could not be saved. Please try again.');
        $path = 'students/'.Str::lower(Str::random(40)).'.jpg';
        abort_unless(Storage::disk('public')->put($path, $binary), 500, 'The student photo could not be saved. Please try again.');
        return $path;
    }

    private static function storeOriginal(UploadedFile $file): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) $extension = 'jpg';
        $path = 'students/'.Str::lower(Str::random(40)).'.'.$extension;
        $binary = @file_get_contents($file->getRealPath() ?: '');
        abort_unless(is_string($binary) && $binary !== '' && Storage::disk('public')->put($path, $binary), 500, 'The student photo could not be saved. Please try again.');
        return $path;
    }

    private static function load(UploadedFile $file): \GdImage|false
    {
        $path = $file->getRealPath();
        $mime = $file->getMimeType() ?: (mime_content_type($path) ?: '');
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
