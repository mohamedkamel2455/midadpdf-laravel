<?php

declare(strict_types=1);

namespace MidadPDF\Services;

use InvalidArgumentException;
use RuntimeException;

final class FontManager
{
    private array $fonts = [];

    private int $totalBytes = 0;

    public function register(
        string $family,
        string $path,
        int|string $weight = 400,
        string $style = 'normal'
    ): void {

        self::validateFamily($family);

        $weight = self::normalizeWeight($weight);

        if (!in_array($style, [
            'normal', 'italic', 'oblique'
        ], true)) {
            throw new InvalidArgumentException(
                'Invalid font style.'
            );
        }

        $resolved = realpath($path);

        if (
            $resolved === false ||
            !is_file($resolved) ||
            !is_readable($resolved)
        ) {
            throw new RuntimeException(
                'Font file not found or unreadable.'
            );
        }

        $extension = strtolower(
            pathinfo($resolved, PATHINFO_EXTENSION)
        );

        $formats = [
            'ttf' => ['font/ttf', 'truetype'],
            'otf' => ['font/otf', 'opentype'],
            'woff' => ['font/woff', 'woff'],
            'woff2' => ['font/woff2', 'woff2'],
        ];

        if (!isset($formats[$extension])) {
            throw new InvalidArgumentException(
                'Unsupported font format.'
            );
        }

        $content = file_get_contents(
            $resolved,
            false,
            null,
            0,
            4 * 1024 * 1024 + 1
        );

        if (
            $content === false ||
            strlen($content) < 12 ||
            strlen($content) > 4 * 1024 * 1024
        ) {
            throw new RuntimeException(
                'Invalid font file size.'
            );
        }

        $signatures = [
            'ttf' => ["\x00\x01\x00\x00", 'true'],
            'otf' => ['OTTO'],
            'woff' => ['wOFF'],
            'woff2' => ['wOF2'],
        ];

        if (!in_array(
            substr($content, 0, 4),
            $signatures[$extension],
            true
        )) {
            throw new RuntimeException(
                'Invalid font file signature.'
            );
        }

        $key = strtolower($family) .
            ':' . $weight . ':' . $style;

        $previous = $this->fonts[$key]['size'] ?? 0;

        $newTotal = $this->totalBytes -
            $previous + strlen($content);

        if ($newTotal > 6 * 1024 * 1024) {
            throw new RuntimeException(
                'Total embedded fonts exceed 6 MB.'
            );
        }

        [$mime, $format] = $formats[$extension];

        $this->fonts[$key] = [
            'family' => $family,
            'weight' => $weight,
            'style' => $style,
            'mime' => $mime,
            'format' => $format,
            'data' => base64_encode($content),
            'size' => strlen($content),
        ];

        $this->totalBytes = $newTotal;
    }


    private static function normalizeWeight(
        int|string $weight
    ): string {

        $value = trim((string) $weight);

        if (!preg_match(
            '/^([1-9][0-9]{0,3})(?:[ \t]+([1-9][0-9]{0,3}))?$/D',
            $value,
            $matches
        )) {
            throw new InvalidArgumentException(
                'Invalid font weight.'
            );
        }

        $minimum = (int) $matches[1];

        $maximum = isset($matches[2])
            ? (int) $matches[2]
            : $minimum;

        if (
            $minimum < 1 ||
            $maximum > 1000 ||
            $minimum > $maximum
        ) {
            throw new InvalidArgumentException(
                'Invalid font weight range.'
            );
        }

        return $minimum === $maximum
            ? (string) $minimum
            : $minimum . ' ' . $maximum;
    }

    public static function validateFamily(
        string $family
    ): void {

        if (!preg_match(
            '/^[a-zA-Z0-9][a-zA-Z0-9 _-]{0,79}$/D',
            $family
        )) {
            throw new InvalidArgumentException(
                'Invalid font family name.'
            );
        }
    }

    public function css(): string
    {
        $css = '';

        foreach ($this->fonts as $font) {

            $css .= sprintf(
                '@font-face{' .
                'font-family:"%s";' .
                'src:url("data:%s;base64,%s") ' .
                'format("%s");' .
                'font-weight:%s;' .
                'font-style:%s;' .
                'font-display:block;' .
                '}',
                $font['family'],
                $font['mime'],
                $font['data'],
                $font['format'],
                $font['weight'],
                $font['style']
            );
        }

        return $css;
    }

    public function count(): int
    {
        return count($this->fonts);
    }
}
