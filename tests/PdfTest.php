<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use MidadPDF\PdfFactory;
use MidadPDF\Exceptions\RenderingException;
use InvalidArgumentException;

class PdfTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [
            MidadPDFServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app)
    {
        $app['config']->set(
            'midadpdf.engine_path',
            dirname(__DIR__, 2) .
            '/core/dist/cli.js'
        );
    }

    public function test_service_provider(): void
    {
        $this->assertInstanceOf(
            PdfFactory::class,
            $this->app->make(PdfFactory::class)
        );
    }

    public function test_html_rendering(): void
    {
        $pdf = PDF::loadHTML(
            '<h1>Hello MidadPDF</h1>'
        )->output();

        $this->assertStringStartsWith(
            '%PDF-',
            $pdf
        );
    }

    public function test_arabic_rendering(): void
    {
        $pdf = PDF::loadHTML(
            '<h1>مرحباً بكم في مداد</h1>'
        )
        ->language('ar')
        ->direction('rtl')
        ->format('A4')
        ->margin(15)
        ->output();

        $this->assertStringStartsWith(
            '%PDF-',
            $pdf
        );
    }

    public function test_blade_rendering(): void
    {
        $pdf = PDF::loadView(
            'midadpdf::templates.blank',
            [
                'title' => 'اختبار Blade',
                'content' => 'مرحباً بكم',
                'language' => 'ar',
                'direction' => 'rtl',
            ]
        )->output();

        $this->assertStringStartsWith(
            '%PDF-',
            $pdf
        );
    }

    public function test_download(): void
    {
        $response = PDF::loadHTML(
            '<h1>Download</h1>'
        )->download('document.pdf');

        $this->assertSame(
            200,
            $response->getStatusCode()
        );

        $this->assertSame(
            'application/pdf',
            $response->headers->get('Content-Type')
        );

        $this->assertStringContainsString(
            'attachment',
            $response->headers->get('Content-Disposition')
        );
    }

    public function test_inline_preview(): void
    {
        $response = PDF::loadHTML(
            '<h1>Preview</h1>'
        )->stream();

        $this->assertStringContainsString(
            'inline',
            $response->headers->get('Content-Disposition')
        );
    }

    public function test_invalid_direction(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        PDF::loadHTML('<p>Test</p>')
            ->direction('invalid');
    }

    public function test_save(): void
    {
        $path = tempnam(
            sys_get_temp_dir(),
            'midadpdf-test-'
        );

        try {

            PDF::loadHTML('<h1>Save PDF</h1>')
                ->save($path);

            $this->assertStringStartsWith(
                '%PDF-',
                file_get_contents($path)
            );

        } finally {

            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_empty_html_rejected(): void
    {
        $this->expectException(
            RenderingException::class
        );

        PDF::loadHTML('')->output();
    }

    public function test_invalid_format(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        PDF::loadHTML('<p>Test</p>')
            ->format('INVALID');
    }
}
