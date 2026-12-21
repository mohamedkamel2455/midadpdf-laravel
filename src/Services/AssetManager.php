<?php

declare(strict_types=1);

namespace MidadPDF\Services;

use InvalidArgumentException;
use RuntimeException;

final class AssetManager
{
    public const MAX_FILE_BYTES = 2 * 1024 * 1024;

    public const MAX_TOTAL_BYTES = 4 * 1024 * 1024;

    public const MAX_PIXELS = 16000000;

    public const MAX_ASSETS = 100;

    private array $assets = [];

    private int $totalBytes = 0;

    public static function validateName(string $name): void
    {
        if (!preg_match(
            '/^[a-zA-Z0-9][a-zA-Z0-9_-]{0,79}$/D',
            $name
        )) {
            throw new InvalidArgumentException(
                'Invalid asset name.'
            );
        }
    }

    public function register(
        string $name,
        string $path
    ): void {

        self::validateName($name);

        $resolved = realpath($path);

        if (
            $resolved === false
            || !is_file($resolved)
            || !is_readable($resolved)
        ) {
            throw new RuntimeException(
                'Asset file not found or unreadable.'
            );
        }

        $content = file_get_contents(
            $resolved,
            false,
            null,
            0,
            self::MAX_FILE_BYTES + 1
        );

        if (
            $content === false
            || strlen($content) === 0
            || strlen($content) > self::MAX_FILE_BYTES
        ) {
            throw new RuntimeException(
                'Invalid asset file size.'
            );
        }

        if (
            strtolower(pathinfo(
                $resolved,
                PATHINFO_EXTENSION
            )) === 'svg'
        ) {
            [$width, $height] =
                SvgValidator::validate($content);

            $mime = 'image/svg+xml';

        } else {

            $info = @getimagesizefromstring($content);

            if ($info === false) {
                throw new RuntimeException(
                    'Invalid image content.'
                );
            }

            $allowed = [
                IMAGETYPE_PNG => 'image/png',
                IMAGETYPE_JPEG => 'image/jpeg',
                IMAGETYPE_WEBP => 'image/webp',
            ];

            $type = $info[2];

            if (!isset($allowed[$type])) {
                throw new InvalidArgumentException(
                    'Unsupported asset image type.'
                );
            }

            $width = (int) $info[0];
            $height = (int) $info[1];
            $mime = $allowed[$type];
        }

        if (
            $width < 1
            || $height < 1
            || $width > 8000
            || $height > 8000
            || ($width * $height) > self::MAX_PIXELS
        ) {
            throw new RuntimeException(
                'Asset image dimensions exceed limits.'
            );
        }

        if (
            !isset($this->assets[$name])
            && count($this->assets) >= self::MAX_ASSETS
        ) {
            throw new RuntimeException(
                'Maximum asset count exceeded.'
            );
        }

        $previous = $this->assets[$name]['size'] ?? 0;

        $size = strlen($content);

        $newTotal =
            $this->totalBytes - $previous + $size;

        if ($newTotal > self::MAX_TOTAL_BYTES) {
            throw new RuntimeException(
                'Total asset size exceeds limit.'
            );
        }

        $this->assets[$name] = [
            'mime' => $mime,
            'size' => $size,
            'width' => $width,
            'height' => $height,
            'uri' => 'data:' . $mime . ';base64,'
                . base64_encode($content),
        ];

        $this->totalBytes = $newTotal;
    }


    public function registerOptimized(
        string $name,
        string $path,
        int $maxWidth = 1600,
        int $maxHeight = 1600,
        int $quality = 85,
        int $pngCompression = 6
    ): void {

        self::validateName($name);

        if (
            !$this->has($name)
            && $this->count() >= self::MAX_ASSETS
        ) {
            throw new RuntimeException(
                'Maximum asset count exceeded.'
            );
        }

        $image = ImageOptimizer::optimize(
            $path,
            $maxWidth,
            $maxHeight,
            $quality,
            $pngCompression
        );

        $size = $image['size'];

        if ($size > self::MAX_FILE_BYTES) {
            throw new RuntimeException(
                'Optimized image exceeds asset size limit.'
            );
        }

        $previous = $this->assets[$name]['size'] ?? 0;

        $total = $this->totalBytes - $previous + $size;

        if ($total > self::MAX_TOTAL_BYTES) {
            throw new RuntimeException(
                'Total asset size exceeds limit.'
            );
        }

        $this->assets[$name] = [
            'mime' => $image['mime'],
            'size' => $size,
            'width' => $image['width'],
            'height' => $image['height'],
            'optimized' => true,
            'original_size' => $image['original_size'],
            'original_width' => $image['original_width'],
            'original_height' => $image['original_height'],
            'uri' => 'data:' . $image['mime']
                . ';base64,'
                . base64_encode($image['content']),
        ];

        $this->totalBytes = $total;
    }

    public function has(string $name): bool
    {
        return isset($this->assets[$name]);
    }

    public function uri(string $name): string
    {
        self::validateName($name);

        if (!$this->has($name)) {
            throw new RuntimeException(
                'Unregistered asset: ' . $name
            );
        }

        return $this->assets[$name]['uri'];
    }

    public function metadata(string $name): array
    {
        $this->uri($name);

        $asset = $this->assets[$name];

        unset($asset['uri']);

        return $asset;
    }

    public function remove(string $name): void
    {
        if (!$this->has($name)) {
            return;
        }

        $this->totalBytes -=
            $this->assets[$name]['size'];

        unset($this->assets[$name]);
    }

    public function count(): int
    {
        return count($this->assets);
    }

    public function totalBytes(): int
    {
        return $this->totalBytes;
    }

    public function resolve(string $html): string
    {
        $pattern =
            '~midad://asset/([a-zA-Z0-9]'
            . '[a-zA-Z0-9_-]{0,79})'
            . '(?=["\'\s)<>,]|$)~';

        $projected = strlen($html);

        $result = preg_replace_callback(
            $pattern,
            function (array $match) use (&$projected): string {

                $uri = $this->uri($match[1]);

                $projected +=
                    strlen($uri) - strlen($match[0]);

                if ($projected > 10 * 1024 * 1024) {
                    throw new RuntimeException(
                        'Resolved asset content exceeds limit.'
                    );
                }

                return $uri;
            },
            $html
        );

        if ($result === null) {
            throw new RuntimeException(
                'Asset resolution failed.'
            );
        }

        if (str_contains($result, 'midad://asset/')) {
            throw new RuntimeException(
                'Invalid or unresolved asset reference.'
            );
        }

        return $result;
    }
}
