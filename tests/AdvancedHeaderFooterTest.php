<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;
use InvalidArgumentException;

final class AdvancedHeaderFooterTest extends TestCase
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

    protected function setUp(): void
    {
        parent::setUp();

        $this->app['view']->addNamespace(
            'midad-test',
            __DIR__ . '/fixtures/views'
        );
    }

    private function document(): string
    {
        return '<html><head><style>'
            . 'section{break-after:page;}'
            . 'section:last-child{break-after:auto;}'
            . '</style></head><body>'
            . '<section><h1>CONTENT-1</h1></section>'
            . '<section><h1>CONTENT-2</h1></section>'
            . '<section><h1>CONTENT-3</h1></section>'
            . '</body></html>';
    }

    private function pdf()
    {
        return PDF::loadHTML($this->document())
            ->format('A4')
            ->margin(35, 15, 35, 15);
    }

    private function savePdf(
        string $name,
        string $pdf
    ): void {

        $directory = dirname(__DIR__, 3)
            . '/output/header-footer-advanced';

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

    public function test_blade_header_footer(): void
    {
        $pdf = $this->pdf()
            ->headerView('midad-test::header', [
                'company' => 'MIDAD-COMPANY'
            ])
            ->footerView('midad-test::footer', [
                'reference' => 'REF-2026-001'
            ])
            ->output();

        $this->savePdf('blade', $pdf);
    }

    public function test_combined_footer_and_numbers(): void
    {
        $pdf = $this->pdf()
            ->footer(
                '<div style="font-size:10px;">'
                . 'CUSTOM-FOOTER</div>'
            )
            ->pageNumbers('Page {page} of {total}')
            ->output();

        $this->savePdf('combined', $pdf);
    }

    public function test_reverse_call_order(): void
    {
        $pdf = $this->pdf()
            ->pageNumbers('Page {page} of {total}')
            ->footer(
                '<div style="font-size:10px;">'
                . 'CUSTOM-FOOTER</div>'
            )
            ->output();

        $this->savePdf('reverse-order', $pdf);
    }

    public function test_without_header(): void
    {
        $pdf = $this->pdf()
            ->header('<div>REMOVE-HEADER</div>')
            ->footer(
                '<div style="font-size:10px;">'
                . 'KEEP-FOOTER</div>'
            )
            ->withoutHeader()
            ->output();

        $this->savePdf('without-header', $pdf);
    }

    public function test_without_footer(): void
    {
        $pdf = $this->pdf()
            ->header(
                '<div style="font-size:10px;">'
                . 'KEEP-HEADER</div>'
            )
            ->footer('<div>REMOVE-FOOTER</div>')
            ->withoutFooter()
            ->output();

        $this->savePdf('without-footer', $pdf);
    }

    public function test_without_page_numbers(): void
    {
        $pdf = $this->pdf()
            ->footer(
                '<div style="font-size:10px;">'
                . 'KEEP-FOOTER</div>'
            )
            ->pageNumbers('REMOVE-{page}')
            ->withoutPageNumbers()
            ->output();

        $this->savePdf('without-numbers', $pdf);
    }

    public function test_without_header_footer(): void
    {
        $pdf = $this->pdf()
            ->header('<div>REMOVE-HEADER</div>')
            ->footer('<div>REMOVE-FOOTER</div>')
            ->pageNumbers()
            ->withoutHeaderFooter()
            ->output();

        $this->savePdf('disabled', $pdf);
    }

    public function test_repeated_render_no_duplication(): void
    {
        $document = $this->pdf()
            ->footer(
                '<div style="font-size:10px;">'
                . 'CUSTOM-FOOTER</div>'
            )
            ->pageNumbers('Page {page} of {total}');

        $this->savePdf(
            'first-render',
            $document->output()
        );

        $this->savePdf(
            'second-render',
            $document->output()
        );
    }

    public function test_invalid_number_format(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->pdf()->pageNumbers('Invalid format');
    }
}
