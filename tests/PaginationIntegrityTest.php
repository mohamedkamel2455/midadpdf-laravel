<?php

namespace MidadPDF\Tests;

use Illuminate\Support\Facades\Blade;
use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;
use Symfony\Component\Process\Process;

class PaginationIntegrityTest extends TestCase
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

    private function pages(string $pdf): array
    {
        $file = tempnam(sys_get_temp_dir(), 'midadpdf_');

        if ($file === false) {
            throw new \RuntimeException('Cannot create temporary PDF file.');
        }

        try {
            file_put_contents($file, $pdf);

            $info = new Process(['pdfinfo', $file]);
            $info->run();

            $this->assertTrue($info->isSuccessful(), $info->getErrorOutput());
            $this->assertMatchesRegularExpression('/Pages:\s+(\d+)/', $info->getOutput());

            preg_match('/Pages:\s+(\d+)/', $info->getOutput(), $match);
            $count = (int) $match[1];

            $pages = [];

            for ($i = 1; $i <= $count; $i++) {
                $text = new Process([
                    'pdftotext',
                    '-f', (string) $i,
                    '-l', (string) $i,
                    '-layout',
                    $file,
                    '-',
                ]);

                $text->run();

                $this->assertTrue(
                    $text->isSuccessful(),
                    $text->getErrorOutput()
                );

                $pages[$i] = $text->getOutput();
            }

            return $pages;
        } finally {
            @unlink($file);
        }
    }

    private function pageOf(array $pages, string $needle): ?int
    {
        foreach ($pages as $number => $text) {
            if (str_contains($text, $needle)) {
                return $number;
            }
        }

        return null;
    }

    public function test_keep_together_blocks_remain_on_same_page(): void
    {
        $html = '<html><head><style>
            @page { size: A4; margin: 15mm; }
            body { margin: 0; font-family: Arial, sans-serif; }
            .block {
                height: 100mm;
                box-sizing: border-box;
                padding: 10mm;
                border: 1px solid black;
                break-inside: avoid;
                page-break-inside: avoid;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
            }
        </style></head><body>';

        for ($i = 1; $i <= 10; $i++) {
            $id = sprintf('%02d', $i);

            $html .= '<section class="block">'
                . '<div>BLOCK-' . $id . '-START</div>'
                . '<div>Document content</div>'
                . '<div>BLOCK-' . $id . '-END</div>'
                . '</section>';
        }

        $html .= '</body></html>';

        $pages = $this->pages(
            PDF::loadHTML($html)->format('A4')->margin(15)->output()
        );

        $this->assertGreaterThan(1, count($pages));

        for ($i = 1; $i <= 10; $i++) {
            $id = sprintf('%02d', $i);

            $start = $this->pageOf($pages, "BLOCK-$id-START");
            $end = $this->pageOf($pages, "BLOCK-$id-END");

            $this->assertNotNull($start, "Missing block $id start");
            $this->assertNotNull($end, "Missing block $id end");
            $this->assertSame($start, $end, "Block $id split across pages");
        }
    }

    public function test_final_total_stays_with_last_record(): void
    {
        $html = '<html><head><style>
            @page { size: A4; margin: 15mm; }
            body { font-family: Arial, sans-serif; }
            table { width: 100%; border-collapse: collapse; }
            td, th { border: 1px solid #333; padding: 5px; }
            thead { display: table-header-group; }
            tbody.keep { break-inside: avoid; page-break-inside: avoid; }
            tr { break-inside: avoid; }
        </style></head><body><table><thead><tr>
            <th>REFERENCE</th><th>AMOUNT</th>
        </tr></thead><tbody>';

        for ($i = 1; $i <= 99; $i++) {
            $html .= '<tr style="height:32px;"><td>'
                . sprintf('RECORD-%03d', $i)
                . '</td><td>100</td></tr>';
        }

        $html .= '</tbody><tbody class="keep">
            <tr style="height:32px;"><td>RECORD-100</td><td>100</td></tr>
            <tr><td>FINAL-TOTAL</td><td>10,000</td></tr>
            </tbody></table></body></html>';

        $pages = $this->pages(
            PDF::loadHTML($html)->format('A4')->margin(15)->output()
        );

        $this->assertGreaterThan(1, count($pages));

        $record = $this->pageOf($pages, 'RECORD-100');
        $total = $this->pageOf($pages, 'FINAL-TOTAL');

        $this->assertNotNull($record);
        $this->assertNotNull($total);
        $this->assertSame($record, $total);
    }

    public function test_oversized_row_preserves_all_lines(): void
    {
        $html = '<html><head><style>
            @page { size: A4; margin: 15mm; }
            body { font-family: Arial, sans-serif; }
            table { width: 100%; border-collapse: collapse; }
            td { border: 1px solid #333; }
            p { margin: 4px 0; }
        </style></head><body><table><tr><td>
            <p>OVERSIZED-START</p>';

        for ($i = 1; $i <= 200; $i++) {
            $html .= '<p>' . sprintf('LINE-%03d', $i)
                . ' - Engineering report content</p>';
        }

        $html .= '<p>OVERSIZED-END</p>
            </td></tr></table></body></html>';

        $pages = $this->pages(
            PDF::loadHTML($html)->format('A4')->margin(15)->output()
        );

        $this->assertGreaterThan(1, count($pages));

        $text = implode("\n", $pages);

        $this->assertSame(1, substr_count($text, 'OVERSIZED-START'));
        $this->assertSame(1, substr_count($text, 'OVERSIZED-END'));

        for ($i = 1; $i <= 200; $i++) {
            $marker = sprintf('LINE-%03d', $i);

            $this->assertSame(
                1,
                substr_count($text, $marker),
                "Missing or duplicated $marker"
            );
        }
    }

    private function renderRealComponents(
        string $component,
        array $data
    ): string {
        $blade = "@extends('midadpdf::layouts.document')\n"
            . "@section('document')\n"
            . "@include('midadpdf::components."
            . $component
            . "', \$componentData)\n"
            . "@endsection";

        return Blade::render($blade, [
            'componentData' => $data,
        ]);
    }

    public function test_financial_summary_stays_on_one_page(): void
    {
        $totals = [
            ['label' => 'SUBTOTAL-MARKER', 'value' => '1000'],
            ['label' => 'TAX-MARKER', 'value' => '150'],
            [
                'label' => 'FINAL-SUMMARY-MARKER',
                'value' => '1150',
                'highlight' => true,
            ],
        ];

        $component = $this->renderRealComponents(
            'summary',
            ['totals' => $totals]
        );

        $html = str_replace(
            '</body>',
            str_repeat(
                '<p style="height:25px">PREFACE-CONTENT</p>',
                25
            ) . $component,
            '<html><body></body></html>'
        );

        $pages = $this->pages(
            PDF::loadHTML($html)->format('A4')->margin(15)->output()
        );

        $this->assertNotEmpty($pages);

        $a = $this->pageOf($pages, 'SUBTOTAL-MARKER');
        $b = $this->pageOf($pages, 'TAX-MARKER');
        $c = $this->pageOf($pages, 'FINAL-SUMMARY-MARKER');

        $this->assertNotNull($a);
        $this->assertNotNull($b);
        $this->assertNotNull($c);

        $this->assertSame($a, $b);
        $this->assertSame($b, $c);
    }

    public function test_signatures_stay_on_one_page(): void
    {
        $signatures = [
            ['label' => 'SIGNATURE-ONE', 'name' => 'PERSON-ONE'],
            ['label' => 'SIGNATURE-TWO', 'name' => 'PERSON-TWO'],
            ['label' => 'SIGNATURE-THREE', 'name' => 'PERSON-THREE'],
        ];

        $component = $this->renderRealComponents(
            'signatures',
            ['signatures' => $signatures]
        );

        $html = '<html><head><style>'
            . '.md-keep-together { break-inside: avoid; }'
            . '.md-signatures { display:flex; gap:24px; }'
            . '.md-signature { flex:1; }'
            . '</style></head><body>'
            . str_repeat(
                '<p style="height:25px">PREFACE-CONTENT</p>',
                25
            )
            . $component
            . '</body></html>';

        $pages = $this->pages(
            PDF::loadHTML($html)->format('A4')->margin(15)->output()
        );

        $this->assertNotEmpty($pages);

        $pageNumbers = [];

        foreach ([
            'SIGNATURE-ONE',
            'SIGNATURE-TWO',
            'SIGNATURE-THREE',
            'PERSON-ONE',
            'PERSON-TWO',
            'PERSON-THREE',
        ] as $marker) {
            $page = $this->pageOf($pages, $marker);
            $this->assertNotNull($page, "Missing $marker");
            $pageNumbers[] = $page;
        }

        $this->assertCount(1, array_unique($pageNumbers));
    }

}
