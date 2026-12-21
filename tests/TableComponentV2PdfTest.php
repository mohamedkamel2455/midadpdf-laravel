<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Illuminate\Support\Facades\Blade;
use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class TableComponentV2PdfTest extends TestCase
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

    private function renderDocument(
        string $language,
        array $rows,
        ?string $emptyMessage = null
    ): string {
        $arabic = $language === 'ar';

        $blade = <<<'BLADE'
@extends('midadpdf::layouts.document')

@section('document')
    @include('midadpdf::components.table', [
        'columns' => $columns,
        'rows' => $rows,
        'emptyMessage' => $emptyMessage,
    ])
@endsection
BLADE;

        return Blade::render($blade, [
            'language' => $language,
            'direction' => $arabic ? 'rtl' : 'ltr',
            'columns' => [
                [
                    'key' => 'description',
                    'label' => $arabic ? 'الوصف' : 'Description',
                    'align' => 'start',
                ],
                [
                    'key' => 'amount',
                    'label' => $arabic ? 'المبلغ' : 'Amount',
                    'numeric' => true,
                    'align' => 'center',
                ],
            ],
            'rows' => $rows,
            'emptyMessage' => $emptyMessage,
        ]);
    }

    private function assertValidPdf(string $html, string $language): void
    {
        $bytes = PDF::loadHTML($html)
            ->language($language)
            ->direction($language === 'ar' ? 'rtl' : 'ltr')
            ->format('A4')
            ->margin(15)
            ->output();

        $this->assertStringStartsWith('%PDF-', $bytes);
        $this->assertStringEndsWith('%%EOF', rtrim($bytes));
        $this->assertGreaterThan(1000, strlen($bytes));
    }

    public function test_arabic_rtl_table_pdf(): void
    {
        $html = $this->renderDocument('ar', [
            ['description' => 'خدمات هندسية', 'amount' => '1,000'],
        ]);

        $this->assertStringContainsString('dir="rtl"', $html);
        $this->assertStringContainsString('md-center', $html);
        $this->assertStringContainsString('خدمات هندسية', $html);

        $this->assertValidPdf($html, 'ar');
    }

    public function test_english_ltr_table_pdf(): void
    {
        $html = $this->renderDocument('en', [
            ['description' => 'Engineering Services', 'amount' => '1,000'],
        ]);

        $this->assertStringContainsString('dir="ltr"', $html);
        $this->assertStringContainsString('md-start', $html);

        $this->assertValidPdf($html, 'en');
    }

    public function test_arabic_empty_table_pdf(): void
    {
        $html = $this->renderDocument(
            'ar',
            [],
            'لا توجد بيانات'
        );

        $this->assertStringContainsString('لا توجد بيانات', $html);
        $this->assertStringContainsString('colspan="2"', $html);

        $this->assertValidPdf($html, 'ar');
    }

    public function test_long_table_pdf(): void
    {
        $rows = [];

        for ($i = 1; $i <= 150; $i++) {
            $rows[] = [
                'description' => 'Service ' . $i,
                'amount' => number_format($i * 100),
            ];
        }

        $html = $this->renderDocument('en', $rows);

        $this->assertStringContainsString('Service 150', $html);
        $this->assertStringContainsString(
            'display: table-header-group',
            $html
        );

        $this->assertValidPdf($html, 'en');
    }
}
