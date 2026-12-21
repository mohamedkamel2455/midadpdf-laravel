<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use InvalidArgumentException;
use Illuminate\View\ViewException;
use RuntimeException;
use MidadPDF\PdfFactory;
use MidadPDF\Services\NodeRenderer;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class BrandingSecurityTest extends TestCase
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

    private function factory(array $branding): PdfFactory
    {
        return new PdfFactory(
            $this->app->make(NodeRenderer::class),
            $this->app['view'],
            [],
            null,
            $branding
        );
    }

    public function test_invalid_font_family_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->factory([
            'font' => 'Cairo";color:red',
        ])->template('invoice');
    }

    public function test_missing_font_file_rejected(): void
    {
        $this->expectException(RuntimeException::class);

        $this->factory([
            'font' => 'Cairo',
            'font_path' => '/nonexistent/midadpdf-font.ttf',
        ])->template('invoice');
    }

    public function test_invalid_theme_color_rejected(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('Invalid theme color: primary');

        $this->factory([
            'theme' => [
                'primary' => 'red; background:url(https://example.com)',
            ],
        ])->template('invoice');
    }

    public function test_unknown_theme_property_rejected(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('Unknown theme property: custom_css');

        $this->factory([
            'theme' => [
                'custom_css' => 'body{display:none}',
            ],
        ])->template('invoice');
    }

    public function test_company_name_is_html_escaped(): void
    {
        $factory = $this->factory([
            'company' => [
                'name' => '<script>alert(1)</script>',
            ],
        ]);

        $pending = $factory->template('invoice');

        $method = new \ReflectionMethod(
            $pending,
            'prepareHtml'
        );

        $html = $method->invoke($pending);

        $this->assertStringNotContainsString(
            '<script>alert(1)</script>',
            $html
        );

        $this->assertStringContainsString(
            '&lt;script&gt;',
            $html
        );
    }


    public function test_external_branding_logo_is_blocked(): void
    {
        $pending = $this->factory([
            'company' => [
                'name' => 'MidadPDF Test Company',
                'logo' => 'https://example.invalid/branding-logo.png',
            ],
        ])->template('invoice');

        $result = $pending->renderWithDiagnostics();

        $this->assertStringStartsWith(
            '%PDF-',
            $result->pdf
        );

        $this->assertGreaterThan(
            0,
            $result->diagnostics['blockedResources']
        );
    }

    public function test_external_branding_logo_fails_strict_resources(): void
    {
        $pending = $this->factory([
            'company' => [
                'name' => 'MidadPDF Test Company',
                'logo' => 'https://example.invalid/branding-logo.png',
            ],
        ])->template('invoice');

        $this->expectException(\Throwable::class);
        $this->expectExceptionMessage(
            'RESOURCE_VALIDATION_FAILED'
        );

        $pending->strictResources()->output();
    }

    public function test_invalid_company_type_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->factory([
            'company' => 'unsafe',
        ])->template('invoice');
    }
}
