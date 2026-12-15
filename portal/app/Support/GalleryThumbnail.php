<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Small copies of gallery pictures for the website's album cards and thumbnail grids,
 * so visitors (often on mobile data) do not download 5-10 MB originals just to see a thumbnail.
 * Making a thumbnail is always optional: any problem returns null and the original is used.
 */
class GalleryThumbnail
{
    public const MAX_WIDTH = 640;
    public const QUALITY = 80;
    public const FOLDER = 'website/media/thumbs';

    /** Create a thumbnail for a picture on the public disk. Returns its path, or null when it could not be made. */
    public static function make(?string $path): ?string
    {
        if (!$path || !function_exists('imagecreatetruecolor')) {
            return null;
        }

        try {
            $disk = Storage::disk('public');
            if (!$disk->exists($path)) {
                return null;
            }
            $bytes = $disk->get($path);

            $size = @getimagesizefromstring($bytes);
            if (!$size || empty($size[0]) || empty($size[1])) {
                return null; // not a picture GD can read
            }
            if (!self::fitsInMemory((int) $size[0], (int) $size[1])) {
                return null;
            }

            $image = (new ImageManager(new Driver()))->read($bytes);
            if ($image->width() > self::MAX_WIDTH) {
                $image->scaleDown(width: self::MAX_WIDTH);
            }

            $thumb = self::FOLDER . '/' . pathinfo($path, PATHINFO_FILENAME) . '.jpg';
            $disk->put($thumb, (string) $image->toJpeg(self::QUALITY));

            return $thumb;
        } catch (Throwable $e) {
            return null;
        }
    }

    /** GD holds a picture as ~4 bytes per pixel; skip pictures that would not fit the PHP memory limit. */
    private static function fitsInMemory(int $width, int $height): bool
    {
        $limit = self::memoryLimitBytes();
        if ($limit < 0) {
            return true; // unlimited
        }
        $needed = (int) ($width * $height * 4 * 2.2); // decoded source + the resized copy + overhead
        return $needed <= max(0, $limit - memory_get_usage(true));
    }

    private static function memoryLimitBytes(): int
    {
        $value = trim((string) ini_get('memory_limit'));
        if ($value === '' || $value === '-1') {
            return -1;
        }
        $number = (int) $value;
        switch (strtolower(substr($value, -1))) {
            case 'g': return $number * 1024 * 1024 * 1024;
            case 'm': return $number * 1024 * 1024;
            case 'k': return $number * 1024;
            default:  return $number;
        }
    }
}
