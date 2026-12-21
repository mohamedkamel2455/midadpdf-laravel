<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use PHPUnit\Framework\TestCase;
use MidadPDF\Services\TemplateTheme;
use InvalidArgumentException;

class TemplateThemeTest extends TestCase
{
    public function test_default_theme(): void
    {
        $manager = new TemplateTheme();

        $theme = $manager->resolve();

        $this->assertCount(9, $theme);
        $this->assertSame('#24364b', $theme['primary']);
        $this->assertSame(10, $theme['font_size']);
        $this->assertSame(1.65, $theme['line_height']);
        $this->assertSame(12, $theme['spacing']);
        $this->assertSame($manager->defaults(), $theme);
    }

    public function test_custom_primary_color(): void
    {
        $theme = (new TemplateTheme())->resolve([
            'primary' => '#14532D',
        ]);

        $this->assertSame('#14532d', $theme['primary']);
        $this->assertSame('#172033', $theme['text']);
    }

    public function test_all_custom_colors(): void
    {
        $colors = [
            'primary' => '#112233',
            'text' => '#223344',
            'muted' => '#334455',
            'border' => '#445566',
            'surface' => '#556677',
            'white' => '#ffffff',
        ];

        $theme = (new TemplateTheme())->resolve($colors);

        foreach ($colors as $key => $value) {
            $this->assertSame($value, $theme[$key]);
        }
    }

    public function test_custom_typography(): void
    {
        $theme = (new TemplateTheme())->resolve([
            'font_size' => 12,
            'line_height' => 1.8,
        ]);

        $this->assertSame(12, $theme['font_size']);
        $this->assertSame(1.8, $theme['line_height']);
    }

    public function test_custom_spacing(): void
    {
        $theme = (new TemplateTheme())->resolve([
            'spacing' => 20,
        ]);

        $this->assertSame(20, $theme['spacing']);
    }

    public function test_unknown_property_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new TemplateTheme())->resolve([
            'custom_css' => 'body { display: none; }',
        ]);
    }

    public function test_invalid_colors_rejected(): void
    {
        foreach ([
            'red',
            '#123',
            '#12345678',
            '#gggggg',
            '',
            123456,
            null,
            [],
        ] as $value) {
            $this->assertRejected([
                'primary' => $value,
            ]);
        }
    }

    public function test_css_injection_rejected(): void
    {
        foreach ([
            '#ffffff; display:none',
            'url(https://example.com)',
            '</style><script>alert(1)</script>',
            'var(--custom)',
            '#ffffff' . "\n",
        ] as $value) {
            $this->assertRejected([
                'primary' => $value,
            ]);
        }
    }

    public function test_invalid_font_sizes_rejected(): void
    {
        foreach ([
            0, 5, 37, -1,
            '12pt', '12', true, null,
            INF, NAN,
        ] as $value) {
            $this->assertRejected([
                'font_size' => $value,
            ]);
        }
    }

    public function test_invalid_line_heights_rejected(): void
    {
        foreach ([
            0, 0.5, 3.1, -1,
            'normal', '1.5', INF, NAN,
        ] as $value) {
            $this->assertRejected([
                'line_height' => $value,
            ]);
        }
    }

    public function test_invalid_spacing_rejected(): void
    {
        foreach ([
            -1, 65, '20px', '20',
            false, INF, NAN,
        ] as $value) {
            $this->assertRejected([
                'spacing' => $value,
            ]);
        }
    }

    public function test_boundary_values_accepted(): void
    {
        $manager = new TemplateTheme();

        $minimum = $manager->resolve([
            'font_size' => 6,
            'line_height' => 1,
            'spacing' => 0,
        ]);

        $maximum = $manager->resolve([
            'font_size' => 36,
            'line_height' => 3,
            'spacing' => 64,
        ]);

        $this->assertSame(6, $minimum['font_size']);
        $this->assertSame(1, $minimum['line_height']);
        $this->assertSame(0, $minimum['spacing']);

        $this->assertSame(36, $maximum['font_size']);
        $this->assertSame(3, $maximum['line_height']);
        $this->assertSame(64, $maximum['spacing']);
    }

    public function test_theme_isolation(): void
    {
        $manager = new TemplateTheme();

        $first = $manager->resolve([
            'primary' => '#ff0000',
            'font_size' => 18,
        ]);

        $second = $manager->resolve();

        $this->assertSame('#ff0000', $first['primary']);
        $this->assertSame(18, $first['font_size']);

        $this->assertSame('#24364b', $second['primary']);
        $this->assertSame(10, $second['font_size']);
    }

    public function test_defaults_remain_unchanged(): void
    {
        $manager = new TemplateTheme();

        $before = $manager->defaults();

        $manager->resolve([
            'primary' => '#000000',
            'spacing' => 32,
        ]);

        $this->assertSame(
            $before,
            $manager->defaults()
        );
    }

    private function assertRejected(array $theme): void
    {
        try {
            (new TemplateTheme())->resolve($theme);
        } catch (InvalidArgumentException $exception) {
            $this->assertNotEmpty(
                $exception->getMessage()
            );

            return;
        }

        $this->fail('Invalid theme value was accepted.');
    }
}
