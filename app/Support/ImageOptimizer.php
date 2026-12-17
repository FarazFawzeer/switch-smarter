<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * One place for every image the app stores or shows.
 *
 *  - store():      uploads are resized (longest side ≤ $maxSide), turned the right way up, stripped of
 *                  hidden data (incl. the GPS position phones write into photos) and re-saved compactly.
 *                  Anything that is not a plain JPEG/PNG/WebP image (PDF, Word…) is stored untouched.
 *  - thumbnail():  small WebP copies for lists, avatars and photo grids, made once and kept in .thumbs/.
 *  - shrinkFile(): the same treatment for a file already on disk (used by `php artisan media:optimize`).
 *
 * If the server cannot process an image (unknown format, not enough memory) the original is kept,
 * so an upload never fails because of optimisation.
 */
class ImageOptimizer
{
    public const PHOTO = 1600;     // job / material photos: sharp on any phone or laptop screen
    public const DOCUMENT = 2200;  // photographed quotations / documents: text stays readable
    public const AVATAR = 512;     // profile photos

    public const THUMB_WIDTHS = [160, 400, 800];

    private const JPEG_QUALITY = 80;
    private const WEBP_QUALITY = 76;

    /** Store an upload on the public disk; returns the stored path (the extension may become .jpg). */
    public static function store(UploadedFile $file, string $dir, string $filename, int $maxSide = self::PHOTO): string
    {
        try {
            return self::storeOptimised($file, $dir, $filename, $maxSide);
        } catch (\Throwable $e) {
            // never let optimisation stop an upload: keep the file exactly as it came
            report($e);
            $file->storeAs($dir, $filename, 'public');

            return trim($dir, '/') . '/' . $filename;
        }
    }

    private static function storeOptimised(UploadedFile $file, string $dir, string $filename, int $maxSide): string
    {
        $path = trim($dir, '/') . '/' . $filename;
        // already shrunk on the phone (small JPEG, no hidden data): keep it as is, no second compression
        $out = self::alreadyOptimal($file->getRealPath(), $maxSide)
            ? null
            : self::encode($file->getRealPath(), $maxSide, pathinfo($filename, PATHINFO_FILENAME));
        if ($out === null && self::alreadyOptimal($file->getRealPath(), $maxSide)) {
            $path = trim($dir, '/') . '/' . pathinfo($filename, PATHINFO_FILENAME) . '.jpg';
            Storage::disk('public')->put($path, file_get_contents($file->getRealPath()));

            return $path;
        }

        if ($out === null) {
            $file->storeAs($dir, $filename, 'public');

            return $path;
        }

        [$bytes, $ext] = $out;
        $path = trim($dir, '/') . '/' . pathinfo($filename, PATHINFO_FILENAME) . '.' . $ext;
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    /**
     * Re-save a file in place (same name and format, so nothing that points to it changes).
     * Returns [bytesBefore, bytesAfter] or null when it was left alone.
     */
    public static function shrinkFile(string $absPath, int $maxSide = self::PHOTO, bool $write = true): ?array
    {
        if (! self::canProcess()) {
            return null;
        }
        $before = @filesize($absPath);
        $out = self::encode($absPath, $maxSide, null, keepFormat: true);
        if (! $before || $out === null || strlen($out[0]) >= $before * 0.9) {
            return null;   // not an image we handle, or not worth it (< 10% saved)
        }
        if ($write) {
            $tmp = $absPath . '.opt';
            file_put_contents($tmp, $out[0]);
            rename($tmp, $absPath);
        }

        return [$before, strlen($out[0])];
    }

    /** Path (on the public disk) of a small WebP copy of $path, made on first request. Null if not possible. */
    public static function thumbnail(string $path, int $width): ?string
    {
        if (! in_array($width, self::THUMB_WIDTHS, true) || ! function_exists('imagewebp') || ! self::canProcess()) {
            return null;
        }
        $disk = Storage::disk('public');
        $thumb = '.thumbs/' . $width . '/' . $path . '.webp';
        $source = $disk->path($path);

        if ($disk->exists($thumb) && @filemtime($disk->path($thumb)) >= @filemtime($source)) {
            return $thumb;
        }

        try {
            $img = self::load($source);
        } catch (\Throwable $e) {
            return null;   // the original is served instead
        }
        if (! $img) {
            return null;
        }
        $img = self::resize($img, $width, $width * 4);   // width-bound; very tall images still capped
        ob_start();
        imagewebp($img, null, self::WEBP_QUALITY);
        imagedestroy($img);
        $disk->put($thumb, ob_get_clean());

        return $thumb;
    }

    /** Remove the cached thumbnails of a file (call when the file itself is deleted). */
    public static function forgetThumbnails(?string $path): void
    {
        if (! $path) {
            return;
        }
        foreach (self::THUMB_WIDTHS as $w) {
            Storage::disk('public')->delete('.thumbs/' . $w . '/' . $path . '.webp');
        }
    }

    // ------------------------------------------------------------------ internals

    /** The server has the GD image library (without it, files are simply kept as uploaded). */
    public static function canProcess(): bool
    {
        return function_exists('imagecreatefromjpeg') && function_exists('imagecreatefrompng') && function_exists('imagejpeg');
    }

    /** @return array{0:string,1:string}|null  [bytes, extension] */
    private static function encode(string $source, int $maxSide, ?string $name, bool $keepFormat = false): ?array
    {
        if (! self::canProcess()) {
            return null;
        }
        $type = self::type($source);
        if (! $type) {
            return null;
        }
        $img = self::load($source, $type);
        if (! $img) {
            return null;
        }
        $img = self::resize($img, $maxSide, $maxSide);

        // PNG with real transparency (logos, cut-outs) stays PNG; every other photo becomes JPEG
        $format = match (true) {
            $keepFormat => $type,
            $type === IMAGETYPE_WEBP => IMAGETYPE_WEBP,
            $type === IMAGETYPE_PNG && self::hasAlpha($img) => IMAGETYPE_PNG,
            default => IMAGETYPE_JPEG,
        };

        ob_start();
        $ok = match ($format) {
            IMAGETYPE_PNG => imagepng($img, null, 9),
            IMAGETYPE_WEBP => function_exists('imagewebp') && imagewebp($img, null, self::JPEG_QUALITY),
            default => (function () use ($img) { imageinterlace($img, true); return imagejpeg($img, null, self::JPEG_QUALITY); })(),
        };
        $bytes = ob_get_clean();
        imagedestroy($img);

        if (! $ok || ! $bytes) {
            return null;
        }

        return [$bytes, match ($format) { IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', default => 'jpg' }];
    }

/** A JPEG within the size limit, under 700 KB, with no EXIF block (so no GPS and no rotation flag). */
    private static function alreadyOptimal(string $source, int $maxSide): bool
    {
        $info = @getimagesize($source);
        if (! $info || $info[2] !== IMAGETYPE_JPEG || max($info[0], $info[1]) > $maxSide || @filesize($source) > 700 * 1024) {
            return false;
        }

        return ! function_exists('exif_read_data') || empty(@exif_read_data($source, 'EXIF')) && empty(@exif_read_data($source, 'GPS'));
    }

        private static function type(string $source): ?int
    {
        $info = @getimagesize($source);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return null;
        }
        // decoding needs ~5 bytes a pixel; skip what would not fit in memory and keep the original
        $limit = self::memoryLimit();
        if ($limit > 0 && $info[0] * $info[1] * 5 > ($limit - memory_get_usage()) * 0.8) {
            return null;
        }

        return $info[2];
    }

    private static function load(string $source, ?int $type = null): ?\GdImage
    {
        $type ??= self::type($source);
        $img = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            default => false,
        };
        if (! $img) {
            return null;
        }
        if (! imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }
        imagealphablending($img, false);
        imagesavealpha($img, true);

        // phones save photos sideways plus an "orientation" flag; apply it so the picture is upright
        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $o = (int) (@exif_read_data($source)['Orientation'] ?? 1);
            $rotated = match ($o) {
                3 => imagerotate($img, 180, 0),
                6 => imagerotate($img, -90, 0),
                8 => imagerotate($img, 90, 0),
                default => null,
            };
            if ($rotated) {
                imagedestroy($img);
                $img = $rotated;
            }
        }

        return $img;
    }

    private static function resize(\GdImage $img, int $maxW, int $maxH): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, $maxW / $w, $maxH / $h);
        if ($scale >= 1) {
            return $img;
        }
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);

        return $out;
    }

    /** True when any sampled pixel is (partly) transparent. */
    private static function hasAlpha(\GdImage $img): bool
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $step = max(1, (int) floor(min($w, $h) / 40));
        for ($y = 0; $y < $h; $y += $step) {
            for ($x = 0; $x < $w; $x += $step) {
                if ((imagecolorat($img, $x, $y) >> 24) & 0x7F) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function memoryLimit(): int
    {
        $v = trim((string) ini_get('memory_limit'));
        if ($v === '' || $v === '-1') {
            return 0;
        }
        $n = (int) $v;

        return match (strtolower(substr($v, -1))) {
            'g' => $n * 1024 ** 3, 'm' => $n * 1024 ** 2, 'k' => $n * 1024, default => $n,
        };
    }
}
