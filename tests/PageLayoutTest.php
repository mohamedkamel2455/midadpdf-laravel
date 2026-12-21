<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use InvalidArgumentException;

final class PageLayoutTest extends TestCase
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

    public static function pageFormats(): array
    {
        $cases = [];

        foreach (['A3', 'A4', 'A5', 'Letter', 'Legal'] as $format) {
            foreach (['portrait', 'landscape'] as $orientation) {
                $cases[$format . '-' . $orientation] = [
                    $format,
                    $orientation
                ];
            }
        }

        return $cases;
    }

    private function savePdf(
        string $name,
        string $pdf
    ): void {

        $directory = dirname(__DIR__, 3)
            . '/output/layout';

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

    #[DataProvider('pageFormats')]
    public function test_page_format(
        string $format,
        string $orientation
    ): void {

        $html = '<html><body>'
            . '<h1>MidadPDF Page Layout</h1>'
            . '<p>' . $format . '</p>'
            . '<p>' . $orientation . '</p>'
            . '</body></html>';

        $pdf = PDF::loadHTML($html)
            ->format($format)
            ->orientation($orientation)
            ->preferCSSPageSize(false)
            ->margin(15)
            ->output();

        $this->savePdf(
            $format . '-' . $orientation,
            $pdf
        );
    }

    public function test_independent_margins(): void
    {
        $pdf = PDF::loadHTML(
            '<html><body style="margin:0">'
            . '<div style="border:1px solid black">'
            . 'Independent page margins'
            . '</div></body></html>'
        )
            ->format('A4')
            ->margin(10, 20, 30, 40)
            ->output();

        $this->savePdf('independent-margins', $pdf);
    }

    public function test_forced_page_breaks(): void
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html>
<head>
<style>
body { margin: 0; }
.page {
    break-after: page;
}
.page:last-child {
    break-after: auto;
}
</style>
</head>
<body>
<section class="page"><h1>Page 1</h1></section>
<section class="page"><h1>Page 2</h1></section>
<section class="page"><h1>Page 3</h1></section>
</body>
</html>
HTML;

        $pdf = PDF::loadHTML($html)
            ->format('A4')
            ->margin(15)
            ->output();

        $this->savePdf('forced-page-breaks', $pdf);
    }

    public function test_long_table(): void
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html>
<head>
<style>
body {
    font-family: Arial, sans-serif;
    font-size: 12px;
}
table {
    width: 100%;
    border-collapse: collapse;
}
thead {
    display: table-header-group;
}
tr {
    break-inside: avoid;
}
th, td {
    padding: 12px;
    border: 1px solid #999;
}
th {
    background: #eeeeee;
}
</style>
</head>
<body>
<h1>Multipage Table</h1>
<table>
<thead>
<tr>
    <th>ROW HEADER</th>
    <th>DESCRIPTION</th>
    <th>AMOUNT</th>
</tr>
</thead>
<tbody>
HTML;

        for ($i = 1; $i <= 150; $i++) {

            $html .= '<tr>'
                . '<td>ROW-' . sprintf('%03d', $i) . '</td>'
                . '<td>Document service item</td>'
                . '<td>' . ($i * 100) . ' SAR</td>'
                . '</tr>';
        }

        $html .= '</tbody></table></body></html>';

        $pdf = PDF::loadHTML($html)
            ->format('A4')
            ->margin(15)
            ->output();

        $this->savePdf('long-table', $pdf);
    }

    public function test_css_custom_page_size(): void
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html>
<head>
<style>
@page {
    size: 180mm 240mm;
    margin: 15mm;
}
body {
    margin: 0;
}
</style>
</head>
<body>
<h1>Custom CSS Page Size</h1>
<p>180 x 240 mm</p>
</body>
</html>
HTML;

        $pdf = PDF::loadHTML($html)
            ->preferCSSPageSize(true)
            ->output();

        $this->savePdf('css-custom-size', $pdf);
    }

    public function test_invalid_orientation(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        PDF::loadHTML('<p>Test</p>')
            ->orientation('invalid');
    }

    public function test_negative_margin(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        PDF::loadHTML('<p>Test</p>')
            ->margin(-10);
    }
}
