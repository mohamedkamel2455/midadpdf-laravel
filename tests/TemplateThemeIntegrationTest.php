<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Illuminate\Support\Facades\Blade;
use InvalidArgumentException;

class TemplateThemeIntegrationTest extends TestCase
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

    private function renderThemeHtml(
        array $theme = [],
        string $language = 'en'
    ): string {
        $ar = $language === 'ar';

        $blade = <<<'BLADE'
@extends('midadpdf::layouts.document')

@section('document')
    @include('midadpdf::components.header')

    @include('midadpdf::components.information')

    @include('midadpdf::components.table')

    @include('midadpdf::components.summary')

    @include('midadpdf::components.signatures')

    @include('midadpdf::components.footer')
@endsection
BLADE;

        return Blade::render($blade, [
            'theme' => $theme,
            'language' => $language,
            'direction' => $ar ? 'rtl' : 'ltr',

            'title' => 'Theme Test',

            'company' => [
                'name' => $ar
                    ? 'شركة مداد التجريبية'
                    : 'Midad Demo Company',

                'email' => 'info@example.com',
            ],

            'documentTitle' => $ar
                ? 'مستند تجريبي'
                : 'Sample Document',

            'documentMeta' => [
                ($ar ? 'الرقم' : 'Number') => '001',
            ],

            'heading' => $ar
                ? 'بيانات العميل'
                : 'Customer Information',

            'fields' => [
                ($ar ? 'الاسم' : 'Name') =>
                    $ar ? 'عميل تجريبي' : 'Demo Customer',
            ],

            'columns' => [
                [
                    'key' => 'description',
                    'label' => $ar ? 'البيان' : 'Description',
                ],
                [
                    'key' => 'amount',
                    'label' => $ar ? 'المبلغ' : 'Amount',
                    'numeric' => true,
                ],
            ],

            'rows' => [
                [
                    'description' => $ar
                        ? 'خدمات استشارية'
                        : 'Consulting Services',

                    'amount' => '1,000.00',
                ],
                [
                    'description' => $ar
                        ? 'الضريبة'
                        : 'Tax',

                    'amount' => '150.00',
                ],
            ],

            'totals' => [
                [
                    'label' => $ar ? 'الإجمالي' : 'Total',
                    'value' => '1,150.00',
                    'highlight' => true,
                ],
            ],

            'signatures' => [
                ['label' => $ar ? 'إعداد' : 'Prepared by'],
                ['label' => $ar ? 'اعتماد' : 'Approved by'],
            ],

            'footerLines' => [
                $ar
                    ? 'تم إنشاء المستند بواسطة مداد'
                    : 'Generated using MidadPDF',
            ],
        ]);
    }

    public function test_default_theme_css(): void
    {
        $html = $this->renderThemeHtml();

        foreach ([
            '--md-primary: #24364b;',
            '--md-text: #172033;',
            '--md-muted: #64748b;',
            '--md-border: #dbe2ea;',
            '--md-surface: #f4f6f8;',
            '--md-white: #ffffff;',
            '--md-font-size: 10pt;',
            '--md-line-height: 1.65;',
            '--md-spacing: 12px;',
        ] as $token) {
            $this->assertStringContainsString(
                $token, $html
            );
        }
    }

    public function test_custom_colors_reach_css(): void
    {
        $colors = [
            'primary' => '#14532d',
            'text' => '#112233',
            'muted' => '#334455',
            'border' => '#d1d5db',
            'surface' => '#f0fdf4',
            'white' => '#fafafa',
        ];

        $html = $this->renderThemeHtml($colors);

        foreach ($colors as $key => $value) {
            $this->assertStringContainsString(
                '--md-' . $key . ': ' . $value . ';',
                $html
            );
        }
    }

    public function test_custom_typography_reaches_css(): void
    {
        $html = $this->renderThemeHtml([
            'font_size' => 12.5,
            'line_height' => 1.8,
        ]);

        $this->assertStringContainsString(
            '--md-font-size: 12.5pt;', $html
        );

        $this->assertStringContainsString(
            '--md-line-height: 1.8;', $html
        );
    }

    public function test_custom_spacing_reaches_css(): void
    {
        $html = $this->renderThemeHtml([
            'spacing' => 20,
        ]);

        $this->assertStringContainsString(
            '--md-spacing: 20px;', $html
        );

        $this->assertStringContainsString(
            'padding: var(--md-spacing);', $html
        );

        $this->assertStringContainsString(
            'gap: var(--md-spacing);', $html
        );
    }

    public function test_partial_theme_preserves_defaults(): void
    {
        $html = $this->renderThemeHtml([
            'primary' => '#14532d',
        ]);

        $this->assertStringContainsString(
            '--md-primary: #14532d;', $html
        );

        $this->assertStringContainsString(
            '--md-font-size: 10pt;', $html
        );

        $this->assertStringContainsString(
            '--md-surface: #f4f6f8;', $html
        );
    }

    public function test_theme_does_not_leak_between_documents(): void
    {
        $first = $this->renderThemeHtml([
            'primary' => '#ff0000',
            'font_size' => 18,
        ]);

        $second = $this->renderThemeHtml();

        $this->assertStringContainsString(
            '--md-primary: #ff0000;', $first
        );

        $this->assertStringContainsString(
            '--md-font-size: 18pt;', $first
        );

        $this->assertStringContainsString(
            '--md-primary: #24364b;', $second
        );

        $this->assertStringContainsString(
            '--md-font-size: 10pt;', $second
        );

        $this->assertStringNotContainsString(
            '--md-primary: #ff0000;', $second
        );
    }

    public function test_invalid_theme_rejected_by_blade(): void
    {
        $this->assertThemeRejected([
            'font_size' => 100,
        ]);
    }

    public function test_css_injection_rejected_by_blade(): void
    {
        $this->assertThemeRejected([
            'primary' => '#ffffff; display:none',
        ]);
    }

    public function test_unknown_property_rejected_by_blade(): void
    {
        $this->assertThemeRejected([
            'custom_css' => 'body { display:none; }',
        ]);
    }

    private function assertThemeRejected(array $theme): void
    {
        try {
            $this->renderThemeHtml($theme);
        } catch (\Throwable $exception) {
            $current = $exception;

            do {
                if ($current instanceof InvalidArgumentException) {
                    $this->assertNotEmpty(
                        $current->getMessage()
                    );

                    return;
                }

                $current = $current->getPrevious();
            } while ($current !== null);

            throw $exception;
        }

        $this->fail('Invalid theme was accepted.');
    }

    public function test_default_theme_pdf(): void
    {
        $this->exportThemePdf('default-en', [], 'en');
    }

    public function test_forest_theme_arabic_pdf(): void
    {
        $this->exportThemePdf('forest-ar', [
            'primary' => '#14532d',
            'surface' => '#f0fdf4',
            'font_size' => 11,
            'line_height' => 1.7,
            'spacing' => 14,
        ], 'ar');
    }

    public function test_blue_theme_english_pdf(): void
    {
        $this->exportThemePdf('blue-en', [
            'primary' => '#1d4ed8',
            'surface' => '#eff6ff',
            'font_size' => 12,
            'spacing' => 16,
        ], 'en');
    }

    public function test_monochrome_theme_arabic_pdf(): void
    {
        $this->exportThemePdf('monochrome-ar', [
            'primary' => '#18181b',
            'text' => '#18181b',
            'surface' => '#f4f4f5',
            'border' => '#a1a1aa',
        ], 'ar');
    }

    private function exportThemePdf(
        string $name,
        array $theme,
        string $language
    ): void {
        $html = $this->renderThemeHtml(
            $theme, $language
        );

        $this->assertStringContainsString(
            $language === 'ar'
                ? 'dir="rtl"'
                : 'dir="ltr"',
            $html
        );

        foreach ($theme as $key => $value) {
            $token = str_replace('_', '-', $key);

            $unit = match ($key) {
                'font_size' => 'pt',
                'spacing' => 'px',
                default => '',
            };

            $this->assertStringContainsString(
                '--md-' . $token . ': ' . $value . $unit . ';',
                $html
            );
        }

        $bytes = PDF::loadHTML($html)
            ->language($language)
            ->direction(
                $language === 'ar' ? 'rtl' : 'ltr'
            )
            ->format('A4')
            ->margin(15)
            ->output();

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
            'MIDADPDF_THEME_FIXTURES'
        );

        if ($directory !== false) {
            file_put_contents(
                $directory . '/' . $name . '.pdf',
                $bytes
            );

            file_put_contents(
                $directory . '/' . $name . '.html',
                $html
            );
        }
    }
}
