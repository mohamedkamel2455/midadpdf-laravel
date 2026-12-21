<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Services\FontManager;
use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;
use InvalidArgumentException;

final class VariableFontTest extends TestCase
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

    private function cairo(): string
    {
        return dirname(__DIR__, 3)
            . '/assets/fonts/Cairo/Cairo.ttf';
    }

    public function test_variable_weight_range(): void
    {
        $manager = new FontManager();

        $manager->register(
            'Cairo',
            $this->cairo(),
            '200 1000'
        );

        $this->assertStringContainsString(
            'font-weight:200 1000;',
            $manager->css()
        );
    }

    public function test_static_weight_compatibility(): void
    {
        $manager = new FontManager();

        $manager->register(
            'Cairo',
            $this->cairo(),
            400
        );

        $this->assertStringContainsString(
            'font-weight:400;',
            $manager->css()
        );
    }

    public function test_range_normalization(): void
    {
        $manager = new FontManager();

        $manager->register(
            'Cairo',
            $this->cairo(),
            '200   1000'
        );

        $this->assertStringContainsString(
            'font-weight:200 1000;',
            $manager->css()
        );
    }

    public function test_reversed_range_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new FontManager())->register(
            'Cairo',
            $this->cairo(),
            '900 200'
        );
    }

    public function test_out_of_bounds_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new FontManager())->register(
            'Cairo',
            $this->cairo(),
            '100 1001'
        );
    }

    public function test_css_injection_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new FontManager())->register(
            'Cairo',
            $this->cairo(),
            '400; color:red'
        );
    }

    public function test_variable_font_rendering(): void
    {
        $html = '<!DOCTYPE html>'
            . '<html lang="ar" dir="rtl">'
            . '<head><meta charset="UTF-8">'
            . '<style>'
            . 'body{font-size:24px;line-height:2;}'
            . '</style></head><body>'
            . '<h1>اختبار أوزان الخطوط</h1>';

        foreach ([200, 300, 400, 500, 600,
                  700, 800, 900, 1000] as $weight) {

            $html .= '<div style="font-weight:'
                . $weight . '">'
                . $weight
                . ' — مداد لإنشاء المستندات'
                . ' — MidadPDF'
                . '</div>';
        }

        $html .= '</body></html>';

        $pdf = PDF::loadHTML($html)
            ->registerFont(
                'Cairo',
                $this->cairo(),
                '200 1000'
            )
            ->font('Cairo')
            ->direction('rtl')
            ->language('ar')
            ->format('A4')
            ->margin(15)
            ->output();

        $this->assertStringStartsWith('%PDF-', $pdf);

        $this->assertGreaterThan(1000, strlen($pdf));

        $output = dirname(__DIR__, 3)
            . '/output/midadpdf-variable-fonts.pdf';

        $this->assertSame(
            strlen($pdf),
            file_put_contents($output, $pdf)
        );
    }
}
