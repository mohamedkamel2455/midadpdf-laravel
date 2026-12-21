<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\PendingPdf;
use MidadPDF\MidadPDFServiceProvider;

class TemplateRenderingTest extends TestCase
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
        string $language = 'en'
    ): PendingPdf {
        $arabic = $language === 'ar';

        return PDF::template('blank', [
            'title' => $arabic
                ? 'مستند تجريبي من مداد'
                : 'MidadPDF Test Document',

            'content' => $arabic
                ? 'هذا مستند تم إنشاؤه باستخدام مكتبة مداد.'
                : 'This document was generated using MidadPDF.',

            'language' => $language,

            'direction' => $arabic
                ? 'rtl'
                : 'ltr',
        ])
        ->language($language)
        ->direction($arabic ? 'rtl' : 'ltr')
        ->format('A4');
    }

    private function assertPdf(string $bytes): void
    {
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
    }

    private function exportFixture(
        string $filename,
        string $bytes
    ): void {
        $directory = getenv(
            'MIDADPDF_TEMPLATE_FIXTURES'
        );

        if ($directory !== false) {
            file_put_contents(
                $directory . '/' . $filename,
                $bytes
            );
        }
    }

    public function test_template_returns_pending_pdf(): void
    {
        $this->assertInstanceOf(
            PendingPdf::class,
            $this->document()
        );
    }

    public function test_english_template_output(): void
    {
        $bytes = $this->document('en')->output();

        $this->assertPdf($bytes);

        $this->exportFixture(
            'template-english.pdf',
            $bytes
        );
    }

    public function test_arabic_template_output(): void
    {
        $bytes = $this->document('ar')->output();

        $this->assertPdf($bytes);

        $this->exportFixture(
            'template-arabic.pdf',
            $bytes
        );
    }

    public function test_template_default_data(): void
    {
        $bytes = PDF::template('blank')->output();

        $this->assertPdf($bytes);
    }

    public function test_template_save(): void
    {
        $path = tempnam(
            sys_get_temp_dir(),
            'midadpdf-template-'
        );

        try {
            $this->document()->save($path);

            $this->assertFileExists($path);

            $this->assertPdf(
                file_get_contents($path)
            );
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_template_download(): void
    {
        $response = $this->document()->download(
            'template.pdf'
        );

        $this->assertSame(
            'application/pdf',
            $response->headers->get('Content-Type')
        );

        $this->assertStringContainsString(
            'attachment',
            $response->headers->get(
                'Content-Disposition'
            )
        );

        $this->assertPdf(
            $response->getContent()
        );
    }

    public function test_template_stream(): void
    {
        $response = $this->document()->stream(
            'template.pdf'
        );

        $this->assertSame(
            'application/pdf',
            $response->headers->get('Content-Type')
        );

        $this->assertStringContainsString(
            'inline',
            $response->headers->get(
                'Content-Disposition'
            )
        );

        $this->assertPdf(
            $response->getContent()
        );
    }

    public function test_template_preview(): void
    {
        $response = $this->document('ar')->preview(
            'template.pdf',
            'ar'
        );

        $this->assertSame(
            200,
            $response->getStatusCode()
        );

        $html = $response->getContent();

        $this->assertStringContainsString(
            'dir="rtl"',
            $html
        );

        $this->assertSame(
            1,
            preg_match(
                '/id="pdf-data" hidden>([^<]+)</',
                $html,
                $matches
            )
        );

        $bytes = base64_decode(
            $matches[1],
            true
        );

        $this->assertNotFalse($bytes);

        $this->assertPdf($bytes);
    }

    public function test_custom_template_output(): void
    {
        PDF::registerTemplate(
            'custom-document',
            'midadpdf::templates.blank'
        );

        $bytes = PDF::template(
            'custom-document',
            [
                'title' => 'Custom Document',
                'content' => 'Custom template content.',
            ]
        )->output();

        $this->assertPdf($bytes);
    }

    public function test_template_data_is_escaped(): void
    {
        $payload = '<script>alert(1)</script>';

        $html = $this->app['view']->make(
            'midadpdf::templates.blank',
            [
                'title' => $payload,
                'content' => $payload,
            ]
        )->render();

        $this->assertStringNotContainsString(
            $payload,
            $html
        );

        $this->assertStringContainsString(
            '&lt;script&gt;alert(1)&lt;/script&gt;',
            $html
        );
    }

    public function test_template_data_isolated(): void
    {
        $view = $this->app['view'];

        $first = $view->make(
            'midadpdf::templates.blank',
            [
                'title' => 'FIRST_DOCUMENT_123',
                'content' => 'FIRST_CONTENT_123',
            ]
        )->render();

        $second = $view->make(
            'midadpdf::templates.blank',
            [
                'title' => 'SECOND_DOCUMENT_456',
                'content' => 'SECOND_CONTENT_456',
            ]
        )->render();

        $this->assertStringContainsString(
            'FIRST_DOCUMENT_123',
            $first
        );

        $this->assertStringContainsString(
            'SECOND_DOCUMENT_456',
            $second
        );

        $this->assertStringNotContainsString(
            'FIRST_DOCUMENT_123',
            $second
        );

        $this->assertStringNotContainsString(
            'FIRST_CONTENT_123',
            $second
        );
    }
}
