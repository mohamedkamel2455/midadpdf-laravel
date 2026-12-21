<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Illuminate\Support\Facades\Blade;

class TemplatePaginationTest extends TestCase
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

    private function paginationHtml(
        string $language,
        int $count
    ): string {
        $ar = $language === 'ar';

        $rows = [];

        for ($i = 1; $i <= $count; $i++) {
            $rows[] = [
                'number' => (string) $i,
                'description' => $ar
                    ? 'خدمات استشارية وهندسية - ' . $i
                    : 'Engineering Services - ' . $i,
                'amount' => '100.00',
            ];
        }

        $blade = <<<'BLADE'
@extends('midadpdf::layouts.document')

@section('document')

    @include('midadpdf::components.header')

    @include('midadpdf::components.table')

    @include('midadpdf::components.summary')

    @include('midadpdf::components.signatures')

    @include('midadpdf::components.footer')

@endsection
BLADE;

        return Blade::render($blade, [
            'language' => $language,
            'direction' => $ar ? 'rtl' : 'ltr',

            'company' => [
                'name' => $ar
                    ? 'شركة مداد التجريبية'
                    : 'Midad Demo Company',
            ],

            'documentTitle' => $ar
                ? 'مستند متعدد الصفحات'
                : 'Multi-page Document',

            'documentMeta' => [
                ($ar ? 'الرقم' : 'Number') => '001',
            ],

            'columns' => [
                [
                    'key' => 'number',
                    'label' => '#',
                    'numeric' => true,
                ],
                [
                    'key' => 'description',
                    'label' => $ar
                        ? 'البيان'
                        : 'Description',
                ],
                [
                    'key' => 'amount',
                    'label' => $ar
                        ? 'المبلغ'
                        : 'Amount',
                    'numeric' => true,
                ],
            ],

            'rows' => $rows,

            'totals' => [
                [
                    'label' => $ar
                        ? 'الإجمالي'
                        : 'Grand Total',

                    'value' => number_format(
                        $count * 100, 2
                    ),

                    'highlight' => true,
                ],
            ],

            'signatures' => [
                [
                    'label' => $ar
                        ? 'إعداد'
                        : 'Prepared by',
                ],
                [
                    'label' => $ar
                        ? 'اعتماد'
                        : 'Approved by',
                ],
            ],

            'footerLines' => [
                'Generated using MidadPDF',
            ],
        ]);
    }

    private function exportPaginationPdf(
        string $name,
        string $language,
        int $count,
        array $margins
    ): void {
        $html = $this->paginationHtml(
            $language,
            $count
        );

        $bytes = PDF::loadHTML($html)
            ->language($language)
            ->direction(
                $language === 'ar' ? 'rtl' : 'ltr'
            )
            ->format('A4')
            ->margin(...$margins)
            ->output();

        $this->verifyPaginationPdf($name, $bytes);
    }

    private function verifyPaginationPdf(
        string $name,
        string $bytes
    ): void {
        $this->assertStringStartsWith(
            '%PDF-', $bytes
        );

        $this->assertStringEndsWith(
            '%%EOF', rtrim($bytes)
        );

        $this->assertGreaterThan(
            1000, strlen($bytes)
        );

        $directory = getenv(
            'MIDADPDF_PAGINATION_FIXTURES'
        );

        if ($directory !== false) {
            file_put_contents(
                $directory . '/' . $name . '.pdf',
                $bytes
            );
        }
    }

    public function test_default_template_margins(): void
    {
        $bytes = PDF::template('blank', [
            'title' => 'Margin Test',
            'content' => 'Default template margins',
        ])->output();

        $this->verifyPaginationPdf(
            'default-margin',
            $bytes
        );
    }

    public function test_custom_template_margins(): void
    {
        $bytes = PDF::template('blank', [
            'title' => 'Margin Test',
            'content' => 'Custom template margins',
        ])->margin(25)->output();

        $this->verifyPaginationPdf(
            'custom-margin',
            $bytes
        );
    }

    public function test_zero_template_margins(): void
    {
        $bytes = PDF::template('blank', [
            'title' => 'Margin Test',
            'content' => 'Zero template margins',
        ])->margin(0)->output();

        $this->verifyPaginationPdf(
            'zero-margin',
            $bytes
        );
    }

    public function test_large_english_table(): void
    {
        $this->exportPaginationPdf(
            'multipage-en',
            'en',
            150,
            [15]
        );
    }

    public function test_large_arabic_table(): void
    {
        $this->exportPaginationPdf(
            'multipage-ar',
            'ar',
            150,
            [15]
        );
    }

    public function test_asymmetric_margins(): void
    {
        $this->exportPaginationPdf(
            'asymmetric-ar',
            'ar',
            30,
            [20, 15, 25, 10]
        );
    }
}
