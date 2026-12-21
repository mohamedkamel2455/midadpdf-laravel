<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class SvgRenderingTest extends TestCase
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

    public function test_svg_in_all_regions(): void
    {
        $image = '<img src="midad://asset/vector"'
            . ' style="width:120px;height:40px;">';

        $html = '<html><head><style>'
            . 'body{margin:0;}'
            . 'section{break-after:page;}'
            . 'section:last-child{break-after:auto;}'
            . '</style></head><body>';

        for ($i = 1; $i <= 3; $i++) {

            $html .= '<section>'
                . '<h1>SVG-PAGE-' . $i . '</h1>'
                . $image
                . '</section>';
        }

        $html .= '</body></html>';

        $pdf = PDF::loadHTML($html)
            ->registerAsset(
                'vector',
                __DIR__ . '/fixtures/assets/vector.svg'
            )
            ->header(
                '<div style="text-align:center;">'
                . $image . '</div>'
            )
            ->footer(
                '<div style="text-align:center;">'
                . $image . '</div>'
            )
            ->pageNumbers()
            ->margin(40, 15, 40, 15)
            ->output();

        $directory = dirname(__DIR__, 3)
            . '/output/assets';

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $this->assertStringStartsWith('%PDF-', $pdf);

        $this->assertGreaterThan(1000, strlen($pdf));

        $this->assertSame(
            strlen($pdf),
            file_put_contents(
                $directory . '/svg-all-regions.pdf',
                $pdf
            )
        );
    }
}
