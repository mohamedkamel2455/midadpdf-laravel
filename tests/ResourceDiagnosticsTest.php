<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\DiagnosticRenderResult;
use MidadPDF\Exceptions\RenderingException;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class ResourceDiagnosticsTest extends TestCase
{
    private const BROKEN_IMAGE =
        '<img src="data:image/png;base64,aW52YWxpZA==">';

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

    public function test_healthy_document(): void
    {
        $result = PDF::loadHTML('<h1>Healthy</h1>')
            ->renderWithDiagnostics();

        $this->assertInstanceOf(
            DiagnosticRenderResult::class,
            $result
        );

        $this->assertStringStartsWith(
            '%PDF-',
            $result->pdf
        );

        $this->assertFalse(
            $result->hasResourceFailures()
        );
    }

    public function test_result_size(): void
    {
        $result = PDF::loadHTML('<h1>Size</h1>')
            ->renderWithDiagnostics();

        $this->assertSame(
            strlen($result->pdf),
            $result->size()
        );
    }

    public function test_corrupted_image_diagnostics(): void
    {
        $result = PDF::loadHTML(self::BROKEN_IMAGE)
            ->renderWithDiagnostics();

        $this->assertSame(
            1,
            $result->diagnostics['images']['failed']
        );

        $this->assertTrue(
            $result->hasResourceFailures()
        );
    }

    public function test_strict_rejects_corrupted_image(): void
    {
        $this->expectException(
            RenderingException::class
        );

        $this->expectExceptionMessage(
            'RESOURCE_VALIDATION_FAILED'
        );

        PDF::loadHTML(self::BROKEN_IMAGE)
            ->strictResources()
            ->output();
    }

    public function test_strict_accepts_healthy_document(): void
    {
        $pdf = PDF::loadHTML('<h1>Healthy strict</h1>')
            ->strictResources()
            ->output();

        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_strict_can_be_disabled(): void
    {
        $pdf = PDF::loadHTML(self::BROKEN_IMAGE)
            ->strictResources()
            ->strictResources(false)
            ->output();

        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_default_behavior_unchanged(): void
    {
        $pdf = PDF::loadHTML(self::BROKEN_IMAGE)
            ->output();

        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_strict_download(): void
    {
        $response = PDF::loadHTML('<h1>Download</h1>')
            ->strictResources()
            ->download('strict.pdf');

        $this->assertSame(
            'application/pdf',
            $response->headers->get('Content-Type')
        );

        $this->assertStringStartsWith(
            '%PDF-',
            $response->getContent()
        );
    }

    public function test_strict_stream(): void
    {
        $response = PDF::loadHTML('<h1>Preview</h1>')
            ->strictResources()
            ->stream('preview.pdf');

        $this->assertStringContainsString(
            'inline',
            $response->headers->get(
                'Content-Disposition'
            )
        );

        $this->assertStringStartsWith(
            '%PDF-',
            $response->getContent()
        );
    }

    public function test_strict_save(): void
    {
        $path = tempnam(
            sys_get_temp_dir(),
            'midadpdf_'
        );

        try {

            PDF::loadHTML('<h1>Save</h1>')
                ->strictResources()
                ->save($path);

            $this->assertStringStartsWith(
                '%PDF-',
                file_get_contents($path)
            );

        } finally {
            @unlink($path);
        }
    }

    public function test_strict_failure_does_not_save_pdf(): void
    {
        $path = tempnam(
            sys_get_temp_dir(),
            'midadpdf_'
        );

        try {

            file_put_contents($path, 'ORIGINAL');

            try {

                PDF::loadHTML(self::BROKEN_IMAGE)
                    ->strictResources()
                    ->save($path);

                $this->fail(
                    'Expected strict resource exception'
                );

            } catch (RenderingException $exception) {

                $this->assertStringContainsString(
                    'RESOURCE_VALIDATION_FAILED',
                    $exception->getMessage()
                );
            }

            $this->assertSame(
                'ORIGINAL',
                file_get_contents($path)
            );

        } finally {
            @unlink($path);
        }
    }

    public function test_registered_asset_diagnostics(): void
    {
        $result = PDF::loadHTML(
            '<img src="midad://asset/logo">'
        )
            ->registerAsset(
                'logo',
                __DIR__ . '/fixtures/assets/logo.png'
            )
            ->strictResources()
            ->renderWithDiagnostics();

        $this->assertSame(
            1,
            $result->diagnostics['images']['loaded']
        );

        $this->assertFalse(
            $result->hasResourceFailures()
        );
    }

    public function test_registered_font_diagnostics(): void
    {
        $result = PDF::loadHTML(
            '<h1>تقرير الموارد والخطوط</h1>'
        )
            ->direction('rtl')
            ->language('ar')
            ->registerFont(
                'Cairo',
                dirname(__DIR__, 3)
                    . '/assets/fonts/Cairo/Cairo.ttf',
                '200 1000'
            )
            ->font('Cairo')
            ->strictResources()
            ->renderWithDiagnostics();

        $this->assertGreaterThan(
            0,
            $result->diagnostics['fonts']['loaded']
        );

        $this->assertSame(
            0,
            $result->diagnostics['fonts']['failed']
        );
    }

    public function test_blocked_resource_diagnostics(): void
    {
        $result = PDF::loadHTML(
            '<img src="https://example.invalid/'
            . 'logo.png?token=private-value">'
        )->renderWithDiagnostics();

        $this->assertGreaterThan(
            0,
            $result->diagnostics['blockedResources']
        );

        $this->assertStringNotContainsString(
            'private-value',
            json_encode($result->diagnostics)
        );
    }

    public function test_diagnostics_do_not_leak_between_documents(): void
    {
        $first = PDF::loadHTML(self::BROKEN_IMAGE)
            ->renderWithDiagnostics();

        $second = PDF::loadHTML('<h1>Healthy</h1>')
            ->renderWithDiagnostics();

        $this->assertTrue(
            $first->hasResourceFailures()
        );

        $this->assertFalse(
            $second->hasResourceFailures()
        );
    }
}
