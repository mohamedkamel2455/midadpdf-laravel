<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\PendingPdf;
use MidadPDF\MidadPDFServiceProvider;
use MidadPDF\Exceptions\TemplateNotFoundException;
use InvalidArgumentException;

class TemplateApiTest extends TestCase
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

    public function test_builtin_template_discovery(): void
    {
        $this->assertTrue(
            PDF::hasTemplate('blank')
        );

        $this->assertFalse(
            PDF::hasTemplate('unknown')
        );

        $this->assertContains(
            'blank',
            array_column(PDF::templates(), 'id')
        );
    }

    public function test_template_information(): void
    {
        $info = PDF::templateInfo('blank');

        $this->assertSame(
            'blank',
            $info['id']
        );

        $this->assertSame(
            'midadpdf::templates.blank',
            $info['view']
        );
    }

    public function test_unknown_template_rejected(): void
    {
        $this->expectException(
            TemplateNotFoundException::class
        );

        PDF::template('unknown');
    }

    public function test_missing_custom_view_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        PDF::registerTemplate(
            'missing',
            'nonexistent.document'
        );
    }

    public function test_custom_template_registration(): void
    {
        PDF::registerTemplate(
            'custom',
            'midadpdf::templates.blank',
            ['name' => 'Custom Document']
        );

        $this->assertTrue(
            PDF::hasTemplate('custom')
        );

        $this->assertSame(
            'Custom Document',
            PDF::templateInfo('custom')['name']
        );
    }

    public function test_duplicate_template_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        PDF::registerTemplate(
            'blank',
            'midadpdf::templates.blank'
        );
    }

    public function test_existing_html_api_unchanged(): void
    {
        $pdf = PDF::loadHTML(
            '<h1>Existing HTML API</h1>'
        );

        $this->assertInstanceOf(
            PendingPdf::class,
            $pdf
        );

        $this->assertStringStartsWith(
            '%PDF-',
            $pdf->output()
        );
    }

    public function test_existing_view_api_unchanged(): void
    {
        $this->assertTrue(
            $this->app['view']->exists(
                'midadpdf::templates.blank'
            )
        );

        $this->assertInstanceOf(
            PendingPdf::class,
            PDF::loadView(
                'midadpdf::templates.blank',
                [
                    'title' => 'Test Document',
                    'content' => 'Test Content',
                    'body' => 'Test Body',
                    'language' => 'en',
                    'direction' => 'ltr',
                    'lang' => 'en',
                    'dir' => 'ltr'
                ]
            )
        );
    }
}
