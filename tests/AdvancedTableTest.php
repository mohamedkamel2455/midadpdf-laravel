<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class AdvancedTableTest extends TestCase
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

    private function document(
        int $count,
        string $direction = 'ltr',
        bool $longText = false
    ): string {

        $language = $direction === 'rtl'
            ? 'ar' : 'en';

        $html = '<!DOCTYPE html>'
            . '<html lang="' . $language . '"'
            . ' dir="' . $direction . '">'
            . '<head><meta charset="UTF-8">'
            . '<style>
                body {
                    margin: 0;
                    font-family: Arial, sans-serif;
                    font-size: 11px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    table-layout: fixed;
                }
                thead {
                    display: table-header-group;
                }
                tbody {
                    display: table-row-group;
                }
                tr {
                    break-inside: avoid;
                    page-break-inside: avoid;
                }
                th, td {
                    border: 1px solid #aab5c2;
                    padding: 6px;
                    vertical-align: top;
                    overflow-wrap: anywhere;
                }
                th {
                    background: #24496b;
                    color: white;
                }
                tbody tr:nth-child(even) {
                    background: #edf2f7;
                }
                .reference {
                    direction: ltr;
                    unicode-bidi: isolate;
                    white-space: nowrap;
                }
                .total {
                    margin-top: 12px;
                    padding: 10px;
                    background: #dbeafe;
                    break-inside: avoid;
                }
            </style></head><body>';

        $html .= '<table><thead><tr>'
            . '<th style="width:20%">TABLE-HEADER</th>'
            . '<th style="width:45%">'
            . ($direction === 'rtl'
                ? 'وصف الخدمة' : 'Description')
            . '</th>'
            . '<th style="width:15%">'
            . ($direction === 'rtl'
                ? 'الكمية' : 'Quantity')
            . '</th>'
            . '<th style="width:20%">'
            . ($direction === 'rtl'
                ? 'المبلغ' : 'Amount')
            . '</th>'
            . '</tr></thead><tbody>';

        $total = 0;

        for ($i = 1; $i <= $count; $i++) {

            $reference = sprintf('ROW-%04d', $i);

            $amount = $i * 100;

            $total += $amount;

            $description = $direction === 'rtl'
                ? 'خدمات الاستشارات الهندسية والإشراف'
                : 'Engineering supervision services';

            if ($longText) {
                $description = str_repeat(
                    $description . ' ',
                    18
                );
            }

            $html .= '<tr>'
                . '<td class="reference">'
                . $reference
                . '</td>'
                . '<td>'
                . $description
                . '<br><bdi>END-'
                . sprintf('%04d', $i)
                . '</bdi></td>'
                . '<td>1</td>'
                . '<td><bdi>'
                . number_format($amount, 2)
                . '</bdi></td>'
                . '</tr>';
        }

        $html .= '</tbody></table>'
            . '<div class="total">'
            . '<bdi>GRAND-TOTAL: '
            . number_format($total, 2)
            . '</bdi></div>'
            . '</body></html>';

        return $html;
    }

    private function render(
        string $name,
        int $count,
        string $direction = 'ltr',
        bool $landscape = false,
        bool $longText = false
    ): void {

        $document = PDF::loadHTML(
            $this->document(
                $count,
                $direction,
                $longText
            )
        )
            ->format('A4')
            ->direction($direction)
            ->language(
                $direction === 'rtl' ? 'ar' : 'en'
            )
            ->orientation(
                $landscape
                    ? 'landscape' : 'portrait'
            )
            ->margin(20, 15, 20, 15)
            ->pageNumbers();

        if ($direction === 'rtl') {

            $font = dirname(__DIR__, 3)
                . '/assets/fonts/Cairo/Cairo.ttf';

            $document
                ->registerFont(
                    'Cairo',
                    $font,
                    '200 1000'
                )
                ->font('Cairo');
        }

        $pdf = $document->output();

        $directory = dirname(__DIR__, 3)
            . '/output/tables';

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

    public function test_500_row_table(): void
    {
        $this->render('large-table', 500);
    }

    public function test_arabic_rtl_table(): void
    {
        $this->render('arabic-table', 100, 'rtl');
    }

    public function test_landscape_table(): void
    {
        $this->render(
            'landscape-table',
            150,
            'ltr',
            true
        );
    }

    public function test_long_cell_content(): void
    {
        $this->render(
            'long-cell-table',
            30,
            'ltr',
            false,
            true
        );
    }

    public function test_single_page_table(): void
    {
        $this->render('single-page-table', 5);
    }

    public function test_empty_table(): void
    {
        $this->render('empty-table', 0);
    }
}
