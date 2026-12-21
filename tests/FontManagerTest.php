<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Services\FontManager;
use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;
use InvalidArgumentException;
use RuntimeException;

final class FontManagerTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [MidadPDFServiceProvider::class];
    }

    protected function defineEnvironment($app)
    {
        $app['config']->set(
            'midadpdf.engine_path',
            dirname(__DIR__, 2) . '/core/dist/cli.js'
        );
    }

    private function fontPath(
        string $family = 'Cairo'
    ): string {
        return dirname(__DIR__, 3)
            . '/assets/fonts/'
            . $family . '/'
            . $family . '.ttf';
    }

    public function test_register_cairo(): void
    {
        $manager = new FontManager();

        $manager->register(
            'Cairo',
            $this->fontPath()
        );

        $this->assertSame(1, $manager->count());
    }

    public function test_font_face_css(): void
    {
        $manager = new FontManager();

        $manager->register(
            'Cairo',
            $this->fontPath()
        );

        $this->assertStringContainsString(
            '@font-face',
            $manager->css()
        );

        $this->assertStringContainsString(
            'data:font/ttf;base64,',
            $manager->css()
        );
    }

    public function test_multiple_fonts(): void
    {
        $manager = new FontManager();

        foreach (['Cairo', 'Roboto', 'NotoSansArabic'] as $family) {
            $manager->register(
                $family,
                $this->fontPath($family)
            );
        }

        $this->assertSame(3, $manager->count());
    }

    public function test_font_weights(): void
    {
        $manager = new FontManager();

        $manager->register(
            'Cairo',
            $this->fontPath(),
            700
        );

        $this->assertStringContainsString(
            'font-weight:700',
            $manager->css()
        );
    }

    public function test_invalid_family(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $manager = new FontManager();

        $manager->register(
            'Invalid";',
            $this->fontPath()
        );
    }

    public function test_invalid_weight(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $manager = new FontManager();

        $manager->register(
            'Cairo',
            $this->fontPath(),
            1001
        );
    }

    public function test_missing_font(): void
    {
        $this->expectException(
            RuntimeException::class
        );

        $manager = new FontManager();

        $manager->register(
            'Missing',
            '/nonexistent/font.ttf'
        );
    }

    public function test_invalid_font_signature(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'midad_');

        $font = $path . '.ttf';

        rename($path, $font);

        try {
            file_put_contents(
                $font,
                'This is not a valid font file.'
            );

            $this->expectException(
                RuntimeException::class
            );

            $manager = new FontManager();

            $manager->register('Invalid', $font);

        } finally {
            unlink($font);
        }
    }

    public function test_document_font_isolation(): void
    {
        $first = new FontManager();
        $second = new FontManager();

        $first->register(
            'Cairo',
            $this->fontPath()
        );

        $this->assertSame(1, $first->count());
        $this->assertSame(0, $second->count());
    }

    public function test_render_custom_font_pdf(): void
    {
        $html = '<html lang="ar" dir="rtl">'
            . '<head><meta charset="UTF-8"></head>'
            . '<body>'
            . '<h1>مداد لإنشاء المستندات</h1>'
            . '<p>اختبار الخطوط العربية</p>'
            . '<p dir="ltr">MidadPDF Font Manager</p>'
            . '</body></html>';

        $pdf = PDF::loadHTML($html)
            ->registerFont(
                'Cairo',
                $this->fontPath()
            )
            ->font('Cairo')
            ->language('ar')
            ->direction('rtl')
            ->format('A4')
            ->output();

        $this->assertStringStartsWith('%PDF-', $pdf);

        $this->assertGreaterThan(1000, strlen($pdf));

        $output = dirname(__DIR__, 3) . '/output';

        if (!is_dir($output)) {
            mkdir($output, 0755, true);
        }

        file_put_contents(
            $output . '/midadpdf-font-test.pdf',
            $pdf
        );
    }
}
