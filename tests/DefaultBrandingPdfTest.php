<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\PdfFactory;
use MidadPDF\Services\NodeRenderer;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class DefaultBrandingPdfTest extends TestCase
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

    private function factory(): PdfFactory
    {
        return new PdfFactory(
            $this->app->make(NodeRenderer::class),
            $this->app['view'],
            [],
            null,
            [
                'company' => [
                    'name' => 'Midad Branding Test',
                    'address' => 'Riyadh',
                ],
                'theme' => [
                    'primary' => '#14532d',
                ],
                'font' => 'Cairo',
                'font_path' => dirname(__DIR__, 3)
                    . '/assets/fonts/Cairo/Cairo.ttf',
            ]
        );
    }

    public function test_english_pdf_with_branding(): void
    {
        $pdf = $this->factory()
            ->template('official_letter', [
                'language' => 'en',
                'direction' => 'ltr',
                'title' => 'Branding Test',
            ])
            ->format('A4')
            ->output();

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
    }

    public function test_arabic_pdf_with_branding(): void
    {
        $pdf = $this->factory()
            ->template('official_letter', [
                'language' => 'ar',
                'direction' => 'rtl',
                'title' => 'اختبار الهوية البصرية',
            ])
            ->format('A4')
            ->output();

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
    }
}
