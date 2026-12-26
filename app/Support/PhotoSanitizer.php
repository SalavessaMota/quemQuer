<?php

namespace App\Support;

use App\Exceptions\UnreadablePhotoException;
use GdImage;
use Illuminate\Http\UploadedFile;

/**
 * Re-encodes uploaded photos so nothing but the pixels is published:
 * EXIF data (including GPS coordinates), comments and colour profiles are dropped.
 */
class PhotoSanitizer
{
    public const MAX_SIDE = 1600;

    public const MAX_PIXELS = 25_000_000;

    private const QUALITY = 88;

    /**
     * Decoding a 25 megapixel photo with GD peaks at about 200 MB.
     */
    private const MEMORY_LIMIT = '384M';

    /**
     * @return array{contents: string, extension: string}
     *
     * @throws UnreadablePhotoException
     */
    public function sanitize(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $info = $path === false ? false : @getimagesize($path);

        if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw new UnreadablePhotoException('The photo cannot be read or is too large.');
        }

        $this->ensureMemory();

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };

        if ($image === false) {
            throw new UnreadablePhotoException('The photo cannot be decoded.');
        }

        // Scale down first so rotating works on the smaller copy.
        $image = $this->fit($image);

        if ($info[2] === IMAGETYPE_JPEG) {
            $image = $this->applyOrientation($image, $path);
        }

        return match ($info[2]) {
            IMAGETYPE_PNG => ['contents' => $this->encode(fn () => imagepng($image, null, 6)), 'extension' => 'png'],
            IMAGETYPE_WEBP => ['contents' => $this->encode(fn () => imagewebp($image, null, self::QUALITY)), 'extension' => 'webp'],
            default => ['contents' => $this->encode(fn () => imagejpeg($image, null, self::QUALITY)), 'extension' => 'jpg'],
        };
    }

    private function fit(GdImage $image): GdImage
    {
        imagepalettetotruecolor($image);

        $width = imagesx($image);
        $height = imagesy($image);
        $longest = max($width, $height);

        if ($longest > self::MAX_SIDE) {
            $ratio = self::MAX_SIDE / $longest;
            $scaled = imagescale($image, max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)), IMG_BICUBIC);

            if ($scaled !== false) {
                $image = $scaled;
            }
        }

        // Keep transparency when the image is written back as PNG or WebP.
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    /**
     * Phone cameras store the rotation in EXIF, which is about to be dropped.
     */
    private function applyOrientation(GdImage $image, string $path): GdImage
    {
        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        // imagerotate() turns counter-clockwise.
        $angle = match ($orientation) {
            3, 4 => 180,
            5, 6 => -90,
            7, 8 => 90,
            default => 0,
        };

        if ($angle !== 0) {
            $rotated = imagerotate($image, $angle, 0);

            if ($rotated !== false) {
                $image = $rotated;
            }
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    private function ensureMemory(): void
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($limit !== -1 && $limit < ini_parse_quantity(self::MEMORY_LIMIT)) {
            ini_set('memory_limit', self::MEMORY_LIMIT);
        }
    }

    /**
     * @param  callable(): bool  $write
     */
    private function encode(callable $write): string
    {
        ob_start();
        $written = $write();
        $contents = (string) ob_get_clean();

        if (! $written || $contents === '') {
            throw new UnreadablePhotoException('The photo cannot be encoded.');
        }

        return $contents;
    }
}
