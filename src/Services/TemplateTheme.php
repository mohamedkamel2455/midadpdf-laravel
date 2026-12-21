<?php

declare(strict_types=1);

namespace MidadPDF\Services;

use InvalidArgumentException;

final class TemplateTheme
{
    private const DEFAULTS = [
        'primary' => '#24364b',
        'text' => '#172033',
        'muted' => '#64748b',
        'border' => '#dbe2ea',
        'surface' => '#f4f6f8',
        'white' => '#ffffff',
        'font_size' => 10,
        'line_height' => 1.65,
        'spacing' => 12,
    ];

    private const COLORS = [
        'primary',
        'text',
        'muted',
        'border',
        'surface',
        'white',
    ];

    public function defaults(): array
    {
        return self::DEFAULTS;
    }

    public function resolve(array $theme = []): array
    {
        $resolved = self::DEFAULTS;

        foreach ($theme as $key => $value) {
            if (!array_key_exists($key, self::DEFAULTS)) {
                throw new InvalidArgumentException(
                    'Unknown theme property: ' . $key
                );
            }

            if (in_array($key, self::COLORS, true)) {
                if (
                    !is_string($value) ||
                    !preg_match('/\A#[0-9a-fA-F]{6}\z/', $value)
                ) {
                    throw new InvalidArgumentException(
                        'Invalid theme color: ' . $key
                    );
                }

                $resolved[$key] = strtolower($value);

                continue;
            }

            $resolved[$key] = match ($key) {
                'font_size' => $this->number(
                    $key, $value, 6, 36
                ),
                'line_height' => $this->number(
                    $key, $value, 1, 3
                ),
                'spacing' => $this->number(
                    $key, $value, 0, 64
                ),
            };
        }

        return $resolved;
    }

    private function number(
        string $key,
        mixed $value,
        float $minimum,
        float $maximum
    ): int|float {
        if (
            (!is_int($value) && !is_float($value)) ||
            !is_finite((float) $value) ||
            $value < $minimum ||
            $value > $maximum
        ) {
            throw new InvalidArgumentException(
                'Invalid theme value: ' . $key
            );
        }

        return $value;
    }
}
