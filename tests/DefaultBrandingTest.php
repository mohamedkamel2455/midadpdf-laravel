<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use InvalidArgumentException;
use MidadPDF\PdfFactory;
use MidadPDF\Services\NodeRenderer;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class DefaultBrandingTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [MidadPDFServiceProvider::class];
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

    private function render(
        PdfFactory $factory,
        array $data = []
    ): string {
        $pending = $factory->template(
            'official_letter',
            $data
        );

        $reflection = new \ReflectionMethod(
            $pending,
            'prepareHtml'
        );

        return $reflection->invoke($pending);
    }

    public function test_default_company_applied(): void
    {
        $html = $this->render($this->factory([
            'company' => [
                'name' => 'Default Company',
                'address' => 'Riyadh',
            ],
        ]));

        $this->assertStringContainsString(
            'Default Company',
            $html
        );

        $this->assertStringContainsString(
            'Riyadh',
            $html
        );
    }

    public function test_document_company_overrides_defaults(): void
    {
        $html = $this->render($this->factory([
            'company' => [
                'name' => 'Default Company',
                'address' => 'Riyadh',
            ],
        ]), [
            'company' => [
                'name' => 'Document Company',
            ],
        ]);

        $this->assertStringContainsString(
            'Document Company',
            $html
        );

        $this->assertStringContainsString(
            'Riyadh',
            $html
        );

        $this->assertStringNotContainsString(
            'Default Company',
            $html
        );
    }

    public function test_default_theme_applied(): void
    {
        $html = $this->render($this->factory([
            'theme' => [
                'primary' => '#123456',
            ],
        ]));

        $this->assertStringContainsString(
            '--md-primary: #123456',
            $html
        );
    }

    public function test_document_theme_overrides_default(): void
    {
        $html = $this->render($this->factory([
            'theme' => [
                'primary' => '#123456',
                'spacing' => 20,
            ],
        ]), [
            'theme' => [
                'primary' => '#abcdef',
            ],
        ]);

        $this->assertStringContainsString(
            '--md-primary: #abcdef',
            $html
        );

        $this->assertStringContainsString(
            '--md-spacing: 20px',
            $html
        );
    }

    public function test_branding_isolation(): void
    {
        $factory = $this->factory([
            'company' => [
                'name' => 'Default Company',
            ],
        ]);

        $first = $this->render($factory, [
            'company' => [
                'name' => 'First Company',
            ],
        ]);

        $second = $this->render($factory);

        $this->assertStringContainsString(
            'First Company',
            $first
        );

        $this->assertStringContainsString(
            'Default Company',
            $second
        );

        $this->assertStringNotContainsString(
            'First Company',
            $second
        );
    }

    public function test_invalid_company_configuration_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->factory([
            'company' => 'invalid',
        ])->template('official_letter');
    }

    public function test_invalid_theme_configuration_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->factory([
            'theme' => 'invalid',
        ])->template('official_letter');
    }

    public function test_invalid_document_company_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->factory([])->template(
            'official_letter',
            ['company' => 'invalid']
        );
    }

    public function test_invalid_branding_font_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->factory([
            'font' => 'Invalid";',
        ])->template('official_letter');
    }

    public function test_empty_branding_preserves_old_behavior(): void
    {
        $html = $this->render($this->factory([]), [
            'company' => [
                'name' => 'Legacy Company',
            ],
        ]);

        $this->assertStringContainsString(
            'Legacy Company',
            $html
        );
    }
}
