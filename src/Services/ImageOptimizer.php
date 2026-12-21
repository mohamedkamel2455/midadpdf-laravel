<?php

declare(strict_types=1);

namespace MidadPDF\Services;

use InvalidArgumentException;
use RuntimeException;

final class ImageOptimizer
{
    public const MAX_INPUT_BYTES = 20 * 1024 * 1024;

    public const MAX_INPUT_PIXELS = 16000000;

    public static function optimize(
        string $path,
        int $maxWidth = 1600,
        int $maxHeight = 1600,
        int $quality = 85,
        int $pngCompression = 6
    ): array {

        if (
            $maxWidth < 1 || $maxWidth > 8000
            || $maxHeight < 1 || $maxHeight > 8000
            || $quality < 1 || $quality > 100
            || $pngCompression < 0
            || $pngCompression > 9
        ) {
            throw new InvalidArgumentException(
                'Invalid image optimization options.'
            );
        }

        if (!extension_loaded('gd')) {
            throw new RuntimeException(
                'Image optimization requires PHP GD.'
            );
        }

        $resolved = realpath($path);

        if (
            $resolved === false
            || !is_file($resolved)
            || !is_readable($resolved)
        ) {
            throw new RuntimeException(
                'Image file not found or unreadable.'
            );
        }

        $content = file_get_contents(
            $resolved,
            false,
            null,
            0,
            self::MAX_INPUT_BYTES + 1
        );

        if (
            $content === false
            || $content === ''
            || strlen($content) > self::MAX_INPUT_BYTES
        ) {
            throw new RuntimeException(
                'Invalid optimization input size.'
            );
        }

        $info = @getimagesizefromstring($content);

        if ($info === false) {
            throw new RuntimeException(
                'Invalid raster image.'
            );
        }

        $type = $info[2];

        $formats = [
            IMAGETYPE_JPEG => 'image/jpeg',
            IMAGETYPE_PNG => 'image/png',
            IMAGETYPE_WEBP => 'image/webp',
        ];

        if (!isset($formats[$type])) {
            throw new RuntimeException(
                'Unsupported optimization image format.'
            );
        }

        $gd = gd_info();

        if (
            $type === IMAGETYPE_WEBP
            && (
                empty($gd['WebP Support'])
                || !function_exists('imagewebp')
            )
        ) {
            throw new RuntimeException(
                'WebP optimization requires GD WebP support.'
            );
        }

        if (
            $type === IMAGETYPE_JPEG
            && empty($gd['JPEG Support'])
        ) {
            throw new RuntimeException(
                'GD JPEG support is unavailable.'
            );
        }

        if (
            $type === IMAGETYPE_PNG
            && empty($gd['PNG Support'])
        ) {
            throw new RuntimeException(
                'GD PNG support is unavailable.'
            );
        }

        $width = (int) $info[0];
        $height = (int) $info[1];

        if (
            $width < 1 || $height < 1
            || $width > 8000 || $height > 8000
            || $width * $height > self::MAX_INPUT_PIXELS
        ) {
            throw new RuntimeException(
                'Optimization image dimensions exceed limits.'
            );
        }

        $original = @imagecreatefromstring($content);

        if ($original === false) {
            throw new RuntimeException(
                'Unable to decode image.'
            );
        }

        $target = null;

        try {

            if (
                $type === IMAGETYPE_JPEG
                && function_exists('exif_read_data')
            ) {
                $stream = fopen('php://temp', 'w+b');

                if ($stream === false) {
                    throw new RuntimeException(
                        'Unable to read image orientation.'
                    );
                }

                try {
                    fwrite($stream, $content);
                    rewind($stream);

                    $exif = @exif_read_data($stream);

                    $orientation = (int) (
                        $exif['Orientation'] ?? 1
                    );

                } finally {
                    fclose($stream);
                }

                $original = self::orient(
                    $original,
                    $orientation
                );
            }

            $width = imagesx($original);
            $height = imagesy($original);

            $scale = min(
                1.0,
                $maxWidth / $width,
                $maxHeight / $height
            );

            $newWidth = max(
                1,
                (int) floor($width * $scale)
            );

            $newHeight = max(
                1,
                (int) floor($height * $scale)
            );

            $target = imagecreatetruecolor(
                $newWidth,
                $newHeight
            );

            if ($target === false) {
                throw new RuntimeException(
                    'Unable to allocate optimized image.'
                );
            }

            if (
                $type === IMAGETYPE_PNG
                || $type === IMAGETYPE_WEBP
            ) {
                imagealphablending($target, false);
                imagesavealpha($target, true);

                $transparent = imagecolorallocatealpha(
                    $target, 0, 0, 0, 127
                );

                imagefill($target, 0, 0, $transparent);
            }

            if (!imagecopyresampled(
                $target,
                $original,
                0, 0, 0, 0,
                $newWidth,
                $newHeight,
                $width,
                $height
            )) {
                throw new RuntimeException(
                    'Image resizing failed.'
                );
            }

            ob_start();

            try {

                $success = match ($type) {
                    IMAGETYPE_JPEG => imagejpeg(
                        $target, null, $quality
                    ),
                    IMAGETYPE_PNG => imagepng(
                        $target, null, $pngCompression
                    ),
                    IMAGETYPE_WEBP => imagewebp(
                        $target, null, $quality
                    ),
                };

                $optimized = ob_get_contents();

            } finally {
                ob_end_clean();
            }

            if (
                !$success
                || $optimized === false
                || $optimized === ''
            ) {
                throw new RuntimeException(
                    'Image encoding failed.'
                );
            }

            $verified = @getimagesizefromstring(
                $optimized
            );

            if (
                $verified === false
                || $verified[2] !== $type
                || $verified[0] !== $newWidth
                || $verified[1] !== $newHeight
            ) {
                throw new RuntimeException(
                    'Optimized image verification failed.'
                );
            }

            return [
                'content' => $optimized,
                'mime' => $formats[$type],
                'width' => $newWidth,
                'height' => $newHeight,
                'original_width' => (int) $info[0],
                'original_height' => (int) $info[1],
                'original_size' => strlen($content),
                'size' => strlen($optimized),
            ];

        } finally {

            if ($target instanceof \GdImage) {
                imagedestroy($target);
            }

            imagedestroy($original);
        }
    }

    private static function orient(
        \GdImage $image,
        int $orientation
    ): \GdImage {

        if (in_array($orientation, [2, 5, 7], true)) {
            if (!imageflip($image, IMG_FLIP_HORIZONTAL)) {
                throw new RuntimeException(
                    'Image orientation flip failed.'
                );
            }
        }

        if ($orientation === 4) {
            if (!imageflip($image, IMG_FLIP_VERTICAL)) {
                throw new RuntimeException(
                    'Image orientation flip failed.'
                );
            }
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate(
            $image,
            $angle,
            0
        );

        if ($rotated === false) {
            throw new RuntimeException(
                'Image orientation rotation failed.'
            );
        }

        imagedestroy($image);

        return $rotated;
    }
}
