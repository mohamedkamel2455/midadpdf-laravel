<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\Services\FontManager;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use InvalidArgumentException;

final class FontFormatTest extends TestCase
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

    public static function formats(): array
    {
        return [
            'TTF' => [
                'Cairo',
                'Cairo/Cairo.ttf',
                'font/ttf',
                'truetype',
                'ttf'
            ],
            'WOFF' => [
                'Cairo',
                'Cairo/Cairo.woff',
                'font/woff',
                'woff',
                'woff'
            ],
            'WOFF2' => [
                'Cairo',
                'Cairo/Cairo.woff2',
                'font/woff2',
                'woff2',
                'woff2'
            ],
            'OTF' => [
                'SourceSans3',
                'SourceSans3/SourceSans3.otf',
                'font/otf',
                'opentype',
                'otf'
            ],
        ];
    }

    private function asset(string $file): string
    {
        return dirname(__DIR__, 3)
            . '/assets/fonts/' . $file;
    }

    #[DataProvider('formats')]
    public function test_font_format_registration(
        string $family,
        string $file,
        string $mime,
        string $format,
        string $extension
    ): void {

        $manager = new FontManager();

        $manager->register(
            $family,
            $this->asset($file)
        );

        $this->assertSame(1, $manager->count());

        $this->assertStringContainsString(
            'data:' . $mime . ';base64,',
            $manager->css()
        );

        $this->assertStringContainsString(
            'format("' . $format . '")',
            $manager->css()
        );
    }

    #[DataProvider('formats')]
    public function test_font_format_rendering(
        string $family,
        string $file,
        string $mime,
        string $format,
        string $extension
    ): void {

        $html = '<!DOCTYPE html>'
            . '<html lang="en"><head>'
            . '<meta charset="UTF-8">'
            . '<style>'
            . 'body{font-size:24px;line-height:2;}'
            . '</style></head><body>'
            . '<h1>MidadPDF Font Format Test</h1>'
            . '<p>Format: ' . strtoupper($extension) . '</p>'
            . '<p>Font: ' . $family . '</p>'
            . '<p>ABCDEFGHIJKLMNOPQRSTUVWXYZ</p>'
            . '<p>0123456789</p>';

        if ($family === 'Cairo') {
            $html .= '<p dir="rtl">'
                . 'مداد لاختبار الخطوط العربية'
                . '</p>';
        }

        $html .= '</body></html>';

        $pdf = PDF::loadHTML($html)
            ->registerFont(
                $family,
                $this->asset($file)
            )
            ->font($family)
            ->format('A4')
            ->margin(15)
            ->output();

        $this->assertStringStartsWith('%PDF-', $pdf);

        $this->assertGreaterThan(1000, strlen($pdf));

        $directory = dirname(__DIR__, 3) . '/output';

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $target = $directory
            . '/midadpdf-font-' . $extension . '.pdf';

        $this->assertSame(
            strlen($pdf),
            file_put_contents($target, $pdf)
        );
    }

    public function test_unsupported_extension(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'midad_');
        $file = $path . '.txt';

        rename($path, $file);

        try {
            file_put_contents($file, 'Invalid font');

            $this->expectException(
                InvalidArgumentException::class
            );

            (new FontManager())->register(
                'Invalid',
                $file
            );
        } finally {
            unlink($file);
        }
    }
}
