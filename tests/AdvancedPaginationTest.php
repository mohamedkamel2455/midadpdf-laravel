<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class AdvancedPaginationTest extends TestCase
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

    private function savePdf(
        string $name,
        string $pdf
    ): void {

        $directory = dirname(__DIR__, 3)
            . '/output/advanced-pagination';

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

    public function test_exact_margin_boundaries(): void
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
html, body {
    margin: 0;
    padding: 0;
}
.marker {
    width: 100%;
    height: 257mm;
    background: #000000;
}
</style>
</head>
<body>
<div class="marker"></div>
</body>
</html>
HTML;

        $pdf = PDF::loadHTML($html)
            ->format('A4')
            ->preferCSSPageSize(false)
            ->margin(10, 20, 30, 40)
            ->printBackground(true)
            ->output();

        $this->savePdf('exact-margins', $pdf);
    }

    public function test_keep_blocks_together(): void
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
body {
    margin: 0;
    font-family: Arial, sans-serif;
}
.block {
    box-sizing: border-box;
    height: 100mm;
    padding: 10mm;
    border: 1px solid black;
    break-inside: avoid;
    page-break-inside: avoid;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
</style>
</head>
<body>
HTML;

        for ($i = 1; $i <= 10; $i++) {

            $id = sprintf('%02d', $i);

            $html .= '<section class="block">'
                . '<div>BLOCK-' . $id . '-START</div>'
                . '<div>Document content</div>'
                . '<div>BLOCK-' . $id . '-END</div>'
                . '</section>';
        }

        $html .= '</body></html>';

        $pdf = PDF::loadHTML($html)
            ->format('A4')
            ->margin(15)
            ->output();

        $this->savePdf('keep-together', $pdf);
    }

    public function test_zero_margins(): void
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html>
<head>
<style>
html, body {
    margin: 0;
    padding: 0;
}
.marker {
    width: 100%;
    height: 99mm;
    background: #000000;
}
</style>
</head>
<body>
<div class="marker"></div>
</body>
</html>
HTML;

        $pdf = PDF::loadHTML($html)
            ->paperSize(100, 100)
            ->margin(0)
            ->printBackground(true)
            ->output();

        $this->savePdf('zero-margins', $pdf);
    }
}
