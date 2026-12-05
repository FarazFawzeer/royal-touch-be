<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Makes a fast-loading WebP copy next to an uploaded picture, with the same file name:
 *   uploads/products/20261205_ab12.jpg  ->  uploads/products/20261205_ab12.webp
 * The original is kept untouched (used for print / PDFs and as a fallback).
 */
class ImageOptimizer
{
    /** Longest side of the WebP copy. Big enough for a full-width product photo on a retina screen. */
    public const MAX_SIDE = 1600;

    /** WebP quality (0-100). 80 looks the same as the original to the eye at a fraction of the size. */
    public const QUALITY = 80;

    /** Pictures bigger than this (in pixels) are skipped, so a huge photo can't exhaust server memory. */
    private const MAX_PIXELS = 40_000_000;

    private const SOURCE_TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_BMP];

    public static function supported(): bool
    {
        return function_exists('imagewebp') && function_exists('imagecreatefromjpeg');
    }

    /** The WebP sibling of a path: same folder, same name, .webp extension. */
    public static function webpPath(string $path): string
    {
        return preg_replace('/\.[^.\/\\\\]+$/', '', $path).'.webp';
    }

    /**
     * Create the WebP copy for a file on disk. Returns the WebP's absolute path, or null when
     * the file isn't a picture we convert (PDF, WebP already, animated GIF, too big, no GD).
     */
    public function makeWebp(string $absolutePath, bool $overwrite = false): ?string
    {
        if (! self::supported() || ! is_file($absolutePath)) {
            return null;
        }
        $info = @getimagesize($absolutePath);
        if (! $info || ! in_array($info[2], self::SOURCE_TYPES, true)) {
            return null;
        }
        [$w, $h, $type] = $info;
        if ($w < 1 || $h < 1 || $w * $h > self::MAX_PIXELS) {
            return null;
        }
        if ($type === IMAGETYPE_GIF && $this->isAnimatedGif($absolutePath)) {
            return null; // GD would keep only the first frame
        }

        $target = self::webpPath($absolutePath);
        if (! $overwrite && is_file($target)) {
            return $target;
        }

        $oldLimit = ini_get('memory_limit');
        @ini_set('memory_limit', '512M');
        try {
            $src = match ($type) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($absolutePath),
                IMAGETYPE_PNG => @imagecreatefrompng($absolutePath),
                IMAGETYPE_GIF => @imagecreatefromgif($absolutePath),
                IMAGETYPE_BMP => function_exists('imagecreatefrombmp') ? @imagecreatefrombmp($absolutePath) : false,
            };
            if (! $src) {
                return null;
            }
            if ($type === IMAGETYPE_JPEG) {
                $src = $this->applyExifRotation($src, $absolutePath);
                [$w, $h] = [imagesx($src), imagesy($src)];
            }

            // Shrink (never enlarge) to MAX_SIDE, keeping the shape.
            $scale = min(1, self::MAX_SIDE / max($w, $h));
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));

            $out = imagecreatetruecolor($nw, $nh);
            imagealphablending($out, false);
            imagesavealpha($out, true);
            imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
            imagecopyresampled($out, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

            $ok = imagewebp($out, $target, self::QUALITY);
            imagedestroy($src);
            imagedestroy($out);

            // Keep the copy only when it actually helps.
            if (! $ok || ! is_file($target) || filesize($target) === 0) {
                @unlink($target);

                return null;
            }

            return $target;
        } catch (\Throwable $e) {
            Log::warning('WebP conversion failed', ['file' => basename($absolutePath), 'error' => $e->getMessage()]);
            @unlink($target);

            return null;
        } finally {
            @ini_set('memory_limit', $oldLimit);
        }
    }

    /** Phone photos are often stored sideways with a rotation flag; apply it so the copy is upright. */
    private function applyExifRotation(\GdImage $img, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle === 0) {
            return $img;
        }
        $rotated = imagerotate($img, $angle, 0);
        if ($rotated) {
            imagedestroy($img);

            return $rotated;
        }

        return $img;
    }

    private function isAnimatedGif(string $path): bool
    {
        $data = @file_get_contents($path, false, null, 0, 1024 * 1024);

        return $data !== false && preg_match_all('/\x00\x21\xF9\x04.{4}\x00[\x2C\x21]/s', $data) > 1;
    }
}
