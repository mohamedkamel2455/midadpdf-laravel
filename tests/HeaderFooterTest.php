<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class HeaderFooterTest extends TestCase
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

    private function document(): string
    {
        $html = '<!DOCTYPE html><html><head>'
            . '<meta charset="UTF-8">'
            . '<style>'
            . 'body{margin:0;font-family:Arial;}'
            . 'section{break-after:page;}'
            . 'section:last-child{break-after:auto;}'
            . '</style></head><body>';

        for ($i = 1; $i <= 3; $i++) {

            $html .= '<section>'
                . '<h1>CONTENT-PAGE-' . $i . '</h1>'
                . '<p>MidadPDF document content.</p>'
                . '</section>';
        }

        return $html . '</body></html>';
    }

    private function savePdf(
        string $name,
        string $pdf
    ): void {

        $directory = dirname(__DIR__, 3)
            . '/output/header-footer';

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $this->assertStringStartsWith('%PDF-', $pdf);

        $this->assertGreaterThan(1000, strlen($pdf));

        $this->assertSame(
            strlen($pdf),
            file_put_contents(
                $directory . '/' . $name . '.pdf',
                $pdf
            )
        );
    }

    public function test_repeated_header_and_footer(): void
    {
        $pdf = PDF::loadHTML($this->document())
            ->format('A4')
            ->margin(30, 15, 25, 15)
            ->header(
                '<div style="width:100%;'
                . 'text-align:center;font-size:12px;">'
                . 'MIDAD-HEADER</div>'
            )
            ->footer(
                '<div style="width:100%;'
                . 'text-align:center;font-size:10px;">'
                . 'MIDAD-FOOTER</div>'
            )
            ->output();

        $this->savePdf('repeated', $pdf);
    }

    public function test_page_numbers(): void
    {
        $pdf = PDF::loadHTML($this->document())
            ->format('A4')
            ->margin(30, 15, 25, 15)
            ->footer(
                '<div style="width:100%;'
                . 'text-align:center;font-size:10px;">'
                . 'PAGE-<span class="pageNumber"></span>'
                . '-OF-<span class="totalPages"></span>'
                . '</div>'
            )
            ->output();

        $this->savePdf('numbered', $pdf);
    }

    public function test_page_numbers_api(): void
    {
        $pdf = PDF::loadHTML($this->document())
            ->format('A4')
            ->margin(30, 15, 25, 15)
            ->pageNumbers()
            ->output();

        $this->savePdf('numbers-api', $pdf);
    }

    public function test_header_only(): void
    {
        $pdf = PDF::loadHTML($this->document())
            ->format('A4')
            ->margin(30, 15, 25, 15)
            ->header(
                '<div style="width:100%;'
                . 'text-align:center;font-size:12px;">'
                . 'HEADER-ONLY</div>'
            )
            ->output();

        $this->savePdf('header-only', $pdf);
    }

    public function test_footer_only(): void
    {
        $pdf = PDF::loadHTML($this->document())
            ->format('A4')
            ->margin(30, 15, 25, 15)
            ->footer(
                '<div style="width:100%;'
                . 'text-align:center;font-size:12px;">'
                . 'FOOTER-ONLY</div>'
            )
            ->output();

        $this->savePdf('footer-only', $pdf);
    }

    public function test_without_header_footer(): void
    {
        $pdf = PDF::loadHTML($this->document())
            ->format('A4')
            ->margin(30, 15, 25, 15)
            ->output();

        $this->savePdf('disabled', $pdf);
    }
}
