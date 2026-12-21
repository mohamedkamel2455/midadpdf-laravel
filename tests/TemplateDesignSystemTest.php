<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;

class TemplateDesignSystemTest extends TestCase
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

    private function html(string $language = 'en'): string
    {
        $direction = $language === 'ar' ? 'rtl' : 'ltr';

        $blade = <<<'BLADE'
@extends('midadpdf::layouts.document')

@section('document')
    <section class="md-section">
        <h1>{{ $heading }}</h1>

        <div class="md-panel">
            {{ $description }}
        </div>

        <table class="md-table">
            <thead>
                <tr>
                    <th>{{ $heading }}</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $description }}</td>
                    <td class="md-number">1,250.00</td>
                </tr>
            </tbody>
        </table>
    </section>
@endsection
BLADE;

        return \Illuminate\Support\Facades\Blade::render(
            $blade,
            [
                'language' => $language,
                'direction' => $direction,
                'title' => 'Design System Test',
                'heading' => $language === 'ar'
                    ? 'مستند مداد'
                    : 'MidadPDF Document',
                'description' => $language === 'ar'
                    ? 'اختبار نظام التصميم'
                    : 'Design system validation',
            ]
        );
    }

    public function test_shared_layout_available(): void
    {
        $this->assertTrue(
            $this->app['view']->exists(
                'midadpdf::layouts.document'
            )
        );
    }

    public function test_shared_styles_available(): void
    {
        $this->assertTrue(
            $this->app['view']->exists(
                'midadpdf::styles.document'
            )
        );
    }

    public function test_english_layout(): void
    {
        $html = $this->html('en');

        $this->assertStringContainsString(
            'lang="en"',
            $html
        );

        $this->assertStringContainsString(
            'dir="ltr"',
            $html
        );

        $this->assertStringContainsString(
            'MidadPDF Document',
            $html
        );
    }

    public function test_arabic_layout(): void
    {
        $html = $this->html('ar');

        $this->assertStringContainsString(
            'lang="ar"',
            $html
        );

        $this->assertStringContainsString(
            'dir="rtl"',
            $html
        );

        $this->assertStringContainsString(
            'مستند مداد',
            $html
        );
    }

    public function test_design_tokens(): void
    {
        $html = $this->html();

        foreach ([
            '--md-primary',
            '--md-text',
            '--md-muted',
            '--md-border',
            '--md-surface',
            '--md-font-size',
        ] as $token) {
            $this->assertStringContainsString(
                $token,
                $html
            );
        }
    }

    public function test_print_styles(): void
    {
        $html = $this->html();

        foreach ([
            'print-color-adjust: exact',
            'display: table-header-group',
            'break-inside: avoid',
            'break-before: page',
            'text-align: start',
        ] as $rule) {
            $this->assertStringContainsString(
                $rule,
                $html
            );
        }
    }

    public function test_no_external_stylesheets(): void
    {
        $html = $this->html();

        $this->assertStringNotContainsString(
            '<link',
            $html
        );

        $this->assertStringNotContainsString(
            '@import',
            $html
        );
    }

    public function test_english_pdf_rendering(): void
    {
        $this->renderPdf('en');
    }

    public function test_arabic_pdf_rendering(): void
    {
        $this->renderPdf('ar');
    }

    private function renderPdf(string $language): void
    {
        $bytes = PDF::loadHTML(
            $this->html($language)
        )
        ->language($language)
        ->direction(
            $language === 'ar' ? 'rtl' : 'ltr'
        )
        ->format('A4')
        ->output();

        $this->assertStringStartsWith(
            '%PDF-',
            $bytes
        );

        $this->assertStringEndsWith(
            '%%EOF',
            rtrim($bytes)
        );

        $this->assertGreaterThan(
            1000,
            strlen($bytes)
        );

        $directory = getenv(
            'MIDADPDF_DESIGN_FIXTURES'
        );

        if ($directory !== false) {
            file_put_contents(
                $directory . '/design-' . $language . '.pdf',
                $bytes
            );
        }
    }
}
