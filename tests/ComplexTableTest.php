<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class ComplexTableTest extends TestCase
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

    private function render(
        string $name,
        string $body,
        bool $rtl = false,
        ?string $asset = null
    ): void {

        $direction = $rtl ? 'rtl' : 'ltr';

        $html = '<!DOCTYPE html>'
            . '<html dir="' . $direction . '">'
            . '<head><meta charset="UTF-8">'
            . '<style>
                body {
                    margin: 0;
                    font-family: Arial, sans-serif;
                    font-size: 12px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    table-layout: fixed;
                }
                th, td {
                    border: 1px solid #9ca3af;
                    padding: 7px;
                    vertical-align: middle;
                    overflow-wrap: anywhere;
                }
                th {
                    background: #24496b;
                    color: white;
                }
                thead {
                    display: table-header-group;
                }
                tr {
                    break-inside: avoid;
                }
                tbody.keep {
                    break-inside: avoid;
                }
                .total {
                    background: #dbeafe;
                    font-weight: bold;
                }
                .reference {
                    direction: ltr;
                    unicode-bidi: isolate;
                }
                .nested td {
                    background: #edf2f7;
                }
                .large-row {
                    break-inside: auto;
                    vertical-align: top;
                }
                .large-row td {
                    vertical-align: top;
                }
                .large-row p {
                    margin: 0;
                    padding: 5px;
                    break-inside: avoid;
                }
            </style></head><body>'
            . $body
            . '</body></html>';

        $document = PDF::loadHTML($html)
            ->format('A4')
            ->direction($direction)
            ->language($rtl ? 'ar' : 'en')
            ->margin(20, 15, 20, 15)
            ->pageNumbers();

        if ($rtl) {
            $document->registerFont(
                'Cairo',
                dirname(__DIR__, 3)
                    . '/assets/fonts/Cairo/Cairo.ttf',
                '200 1000'
            )->font('Cairo');
        }

        if ($asset !== null) {
            $document->registerAsset(
                'table-logo',
                $asset
            );
        }

        $pdf = $document->output();

        $directory = dirname(__DIR__, 3)
            . '/output/complex-tables';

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

    public function test_colspan(): void
    {
        $html = '<table>'
            . '<thead><tr>'
            . '<th colspan="4">MERGED-TITLE</th>'
            . '</tr></thead><tbody>';

        for ($i = 1; $i <= 10; $i++) {
            $html .= '<tr>'
                . '<td colspan="3">ITEM-' . $i . '</td>'
                . '<td>' . ($i * 100) . '</td>'
                . '</tr>';
        }

        $html .= '<tr class="total">'
            . '<td colspan="3">GRAND-TOTAL</td>'
            . '<td>5,500</td>'
            . '</tr></tbody></table>';

        $this->render('colspan', $html);
    }

    public function test_rowspan(): void
    {
        $html = '<table><thead><tr>'
            . '<th>CATEGORY</th>'
            . '<th>ITEM</th>'
            . '<th>AMOUNT</th>'
            . '</tr></thead>';

        for ($group = 1; $group <= 30; $group++) {

            $html .= '<tbody class="keep">';

            for ($row = 1; $row <= 3; $row++) {

                $html .= '<tr>';

                if ($row === 1) {
                    $html .= '<td rowspan="3">'
                        . sprintf('GROUP-%02d', $group)
                        . '</td>';
                }

                $html .= '<td>'
                    . sprintf(
                        'ITEM-%02d-%02d',
                        $group,
                        $row
                    )
                    . '</td><td>1,000</td></tr>';
            }

            $html .= '</tbody>';
        }

        $html .= '</table>';

        $this->render('rowspan', $html);
    }

    public function test_multi_level_headers(): void
    {
        $html = '<table><thead>'
            . '<tr>'
            . '<th rowspan="2">REFERENCE</th>'
            . '<th colspan="2">FINANCIAL-DATA</th>'
            . '</tr><tr>'
            . '<th>NET-AMOUNT</th>'
            . '<th>TAX-AMOUNT</th>'
            . '</tr></thead><tbody>';

        for ($i = 1; $i <= 150; $i++) {
            $html .= '<tr><td>'
                . sprintf('FIN-%03d', $i)
                . '</td><td>1,000</td>'
                . '<td>150</td></tr>';
        }

        $html .= '</tbody></table>';

        $this->render('multi-header', $html);
    }

    public function test_nested_tables(): void
    {
        $html = '<table><thead><tr>'
            . '<th>PROJECT</th>'
            . '<th>DETAILS</th>'
            . '</tr></thead><tbody>';

        for ($i = 1; $i <= 20; $i++) {

            $html .= '<tr><td>'
                . sprintf('PROJECT-%02d', $i)
                . '</td><td>'
                . '<table class="nested"><tbody>';

            for ($j = 1; $j <= 3; $j++) {
                $html .= '<tr><td>'
                    . sprintf(
                        'SERVICE-%02d-%02d',
                        $i,
                        $j
                    )
                    . '</td><td>500</td></tr>';
            }

            $html .= '</tbody></table></td></tr>';
        }

        $html .= '</tbody></table>';

        $this->render('nested', $html);
    }

    public function test_images_inside_cells(): void
    {
        $html = '<table><thead><tr>'
            . '<th>REFERENCE</th>'
            . '<th>IMAGE</th>'
            . '</tr></thead><tbody>';

        for ($i = 1; $i <= 12; $i++) {
            $html .= '<tr><td>'
                . sprintf('IMAGE-%02d', $i)
                . '</td><td>'
                . '<img src="midad://asset/table-logo"'
                . ' style="width:120px;height:40px;">'
                . '</td></tr>';
        }

        $html .= '</tbody></table>';

        $this->render(
            'image-cells',
            $html,
            false,
            __DIR__ . '/fixtures/assets/vector.svg'
        );
    }

    public function test_arabic_financial_table(): void
    {
        $html = '<table><thead>'
            . '<tr><th rowspan="2">الخدمة</th>'
            . '<th colspan="3">البيانات المالية</th></tr>'
            . '<tr><th>المبلغ</th>'
            . '<th>الضريبة</th>'
            . '<th>الإجمالي</th></tr>'
            . '</thead><tbody>';

        for ($i = 1; $i <= 100; $i++) {

            $html .= '<tr><td>'
                . 'خدمات الاستشارات الهندسية<br>'
                . '<bdi dir="ltr">'
                . sprintf('AR-%03d', $i)
                . '</bdi></td>'
                . '<td><bdi>1,000.00</bdi></td>'
                . '<td><bdi>150.00</bdi></td>'
                . '<td><bdi>1,150.00</bdi></td>'
                . '</tr>';
        }

        $html .= '</tbody><tbody class="keep">'
            . '<tr class="total">'
            . '<td colspan="3">الإجمالي النهائي</td>'
            . '<td><bdi>115,000.00</bdi></td>'
            . '</tr></tbody></table>';

        $this->render('arabic-financial', $html, true);
    }

    public function test_keep_total_with_last_row(): void
    {
        $html = '<table><thead><tr>'
            . '<th>REFERENCE</th><th>AMOUNT</th>'
            . '</tr></thead><tbody>';

        for ($i = 1; $i <= 99; $i++) {
            $html .= '<tr style="height:32px;">'
                . '<td>'
                . sprintf('RECORD-%03d', $i)
                . '</td><td>100</td></tr>';
        }

        $html .= '</tbody>'
            . '<tbody class="keep">'
            . '<tr style="height:32px;">'
            . '<td>RECORD-100</td><td>100</td></tr>'
            . '<tr class="total">'
            . '<td>FINAL-TOTAL</td><td>10,000</td>'
            . '</tr></tbody></table>';

        $this->render('keep-total', $html);
    }

    public function test_oversized_row(): void
    {
        $html = '<table><thead><tr>'
            . '<th>LONG-CONTENT</th>'
            . '</tr></thead><tbody>'
            . '<tr class="large-row"><td>'
            . '<p>OVERSIZED-START</p>';

        for ($i = 1; $i <= 200; $i++) {
            $html .= '<p>'
                . sprintf('LINE-%03d', $i)
                . ' - Engineering report content'
                . '</p>';
        }

        $html .= '<p>OVERSIZED-END</p>'
            . '</td></tr></tbody></table>';

        $this->render('oversized-row', $html);
    }
}
