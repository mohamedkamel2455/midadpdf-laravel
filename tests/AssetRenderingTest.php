<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;
use RuntimeException;

final class AssetRenderingTest extends TestCase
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

    private function fixture(string $name): string
    {
        return __DIR__ . '/fixtures/assets/' . $name;
    }

    public function test_assets_in_all_regions(): void
    {
        $html = '<html><head><style>'
            . 'body{margin:0;}'
            . 'section{break-after:page;}'
            . 'section:last-child{break-after:auto;}'
            . '</style></head><body>';

        for ($i = 1; $i <= 3; $i++) {

            $html .= '<section>'
                . '<h1>ASSET-PAGE-' . $i . '</h1>'
                . '<img src="midad://asset/signature"'
                . ' style="width:240px;height:80px;">'
                . '</section>';
        }

        $html .= '</body></html>';

        $pdf = PDF::loadHTML($html)
            ->registerAsset(
                'logo',
                $this->fixture('logo.png')
            )
            ->registerAsset(
                'signature',
                $this->fixture('signature.jpg')
            )
            ->registerAsset(
                'stamp',
                $this->fixture('stamp.webp')
            )
            ->header(
                '<div style="text-align:center;">'
                . '<img src="midad://asset/logo"'
                . ' style="width:120px;height:40px;">'
                . '</div>'
            )
            ->footer(
                '<div style="text-align:center;">'
                . '<img src="midad://asset/stamp"'
                . ' style="width:120px;height:40px;">'
                . '</div>'
            )
            ->pageNumbers()
            ->format('A4')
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
                $directory . '/all-regions.pdf',
                $pdf
            )
        );
    }

    public function test_missing_body_asset(): void
    {
        $this->expectException(RuntimeException::class);

        PDF::loadHTML(
            '<img src="midad://asset/missing">'
        )->output();
    }

    public function test_missing_header_asset(): void
    {
        $this->expectException(RuntimeException::class);

        PDF::loadHTML('<h1>Test</h1>')
            ->header(
                '<img src="midad://asset/missing">'
            )
            ->output();
    }

    public function test_missing_footer_asset(): void
    {
        $this->expectException(RuntimeException::class);

        PDF::loadHTML('<h1>Test</h1>')
            ->footer(
                '<img src="midad://asset/missing">'
            )
            ->output();
    }

    public function test_document_asset_isolation(): void
    {
        $first = PDF::loadHTML('<h1>First</h1>')
            ->registerAsset(
                'logo',
                $this->fixture('logo.png')
            );

        $this->assertStringStartsWith(
            'data:image/png;base64,',
            $first->assetUri('logo')
        );

        $second = PDF::loadHTML(
            '<img src="midad://asset/logo">'
        );

        $this->expectException(RuntimeException::class);

        $second->output();
    }
}
