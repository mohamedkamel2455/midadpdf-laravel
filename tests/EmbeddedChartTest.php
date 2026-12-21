<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class EmbeddedChartTest extends TestCase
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

    private function svg(string $content): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg"'
            . ' width="600" height="280"'
            . ' viewBox="0 0 600 280"'
            . ' style="width:100%;height:auto;">'
            . $content
            . '</svg>';
    }

    private function barChart(): string
    {
        $svg = '<path d="M45 15 V240 H580"'
            . ' fill="none" stroke="#64748b"/>';

        $values = [70, 110, 95, 150, 180, 210];

        foreach ($values as $i => $value) {

            $x = 65 + $i * 85;
            $y = 240 - $value;

            $svg .= '<rect x="' . $x
                . '" y="' . $y
                . '" width="55" height="' . $value
                . '" fill="#2563eb"/>';

            $svg .= '<text x="' . ($x + 27)
                . '" y="' . ($y - 7)
                . '" text-anchor="middle"'
                . ' font-size="14">'
                . $value . '</text>';

            $svg .= '<text x="' . ($x + 27)
                . '" y="260" text-anchor="middle"'
                . ' font-size="14">M'
                . ($i + 1) . '</text>';
        }

        return $this->svg($svg);
    }

    private function lineChart(): string
    {
        $svg = '<path d="M45 15 V240 H580"'
            . ' fill="none" stroke="#64748b"/>';

        $points = [
            [60, 210],
            [150, 165],
            [240, 185],
            [330, 100],
            [420, 120],
            [550, 35],
        ];

        $coordinates = [];

        foreach ($points as [$x, $y]) {
            $coordinates[] = $x . ',' . $y;
        }

        $svg .= '<polyline points="'
            . implode(' ', $coordinates)
            . '" fill="none" stroke="#16a34a"'
            . ' stroke-width="5"/>';

        foreach ($points as [$x, $y]) {
            $svg .= '<circle cx="' . $x
                . '" cy="' . $y
                . '" r="7" fill="#16a34a"/>';
        }

        return $this->svg($svg);
    }

    private function pieChart(): string
    {
        return $this->svg(
            '<path d="M300 140 L300 30'
            . ' A110 110 0 0 1 300 250 Z"'
            . ' fill="#2563eb"/>'
            . '<path d="M300 140 L300 250'
            . ' A110 110 0 0 1 190 140 Z"'
            . ' fill="#16a34a"/>'
            . '<path d="M300 140 L190 140'
            . ' A110 110 0 0 1 300 30 Z"'
            . ' fill="#f59e0b"/>'
        );
    }

    private function doughnutChart(): string
    {
        return $this->svg(
            '<circle cx="300" cy="140" r="90"'
            . ' fill="none" stroke="#e2e8f0"'
            . ' stroke-width="35"/>'
            . '<circle cx="300" cy="140" r="90"'
            . ' fill="none" stroke="#2563eb"'
            . ' stroke-width="35"'
            . ' stroke-dasharray="424.115 141.372"'
            . ' transform="rotate(-90 300 140)"/>'
            . '<text x="300" y="153"'
            . ' text-anchor="middle"'
            . ' font-size="38" font-weight="bold">'
            . '75%</text>'
        );
    }

    private function panel(
        string $title,
        string $chart
    ): string {

        return '<section class="chart">'
            . '<h2>' . $title . '</h2>'
            . $chart
            . '</section>';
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
                    color: #172033;
                    font-size: 12px;
                }
                h1 {
                    font-size: 22px;
                }
                h2 {
                    font-size: 16px;
                    margin: 0 0 8px;
                }
                .chart {
                    padding: 12px;
                    border: 1px solid #cbd5e1;
                    margin-bottom: 12px;
                    break-inside: avoid;
                    box-sizing: border-box;
                }
                .dashboard {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 12px;
                }
                .dashboard .chart {
                    margin: 0;
                }
                .new-page {
                    break-before: page;
                }
                svg {
                    display: block;
                    max-width: 100%;
                }
                .legend {
                    display: flex;
                    gap: 15px;
                    margin-top: 10px;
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
                'external-chart',
                $asset
            );
        }

        $pdf = $document->output();

        $directory = dirname(__DIR__, 3)
            . '/output/charts';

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

    public function test_bar_chart(): void
    {
        $this->render(
            'bar',
            $this->panel(
                'BAR-CHART',
                $this->barChart()
            )
        );
    }

    public function test_line_chart(): void
    {
        $this->render(
            'line',
            $this->panel(
                'LINE-CHART',
                $this->lineChart()
            )
        );
    }

    public function test_pie_chart(): void
    {
        $this->render(
            'pie',
            $this->panel(
                'PIE-CHART',
                $this->pieChart()
            )
        );
    }

    public function test_doughnut_chart(): void
    {
        $this->render(
            'doughnut',
            $this->panel(
                'DOUGHNUT-CHART',
                $this->doughnutChart()
            )
        );
    }

    public function test_arabic_chart(): void
    {
        $html = '<h1>تقرير الأداء السنوي</h1>'
            . $this->panel(
                'مؤشرات الأداء - ARABIC-CHART',
                $this->barChart()
            )
            . '<div class="legend">'
            . '<span>الإيرادات</span>'
            . '<span>المصروفات</span>'
            . '<span>صافي الأرباح</span>'
            . '</div>';

        $this->render('arabic', $html, true);
    }

    public function test_dashboard(): void
    {
        $html = '<h1>EXECUTIVE-DASHBOARD</h1>'
            . '<div class="dashboard">'
            . $this->panel(
                'BAR-CHART',
                $this->barChart()
            )
            . $this->panel(
                'LINE-CHART',
                $this->lineChart()
            )
            . $this->panel(
                'PIE-CHART',
                $this->pieChart()
            )
            . $this->panel(
                'DOUGHNUT-CHART',
                $this->doughnutChart()
            )
            . '</div>';

        $this->render('dashboard', $html);
    }

    public function test_multipage_charts(): void
    {
        $html = '';

        for ($i = 1; $i <= 3; $i++) {

            $html .= '<div class="'
                . ($i > 1 ? 'new-page' : '')
                . '"><h1>CHART-PAGE-'
                . $i . '</h1>'
                . $this->panel(
                    'MONTHLY-PERFORMANCE',
                    $this->barChart()
                )
                . $this->panel(
                    'PERFORMANCE-TREND',
                    $this->lineChart()
                )
                . '</div>';
        }

        $this->render('multipage', $html);
    }

    public function test_external_raster_chart(): void
    {
        $this->render(
            'external',
            $this->panel(
                'EXTERNAL-CHART',
                '<img src="midad://asset/external-chart"'
                    . ' style="width:100%;height:auto;">'
            ),
            false,
            __DIR__ . '/fixtures/charts/external.png'
        );
    }
}
