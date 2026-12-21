<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use InvalidArgumentException;
use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use MidadPDF\Services\TemplateRegistry;
use MidadPDF\Exceptions\TemplateNotFoundException;
use Orchestra\Testbench\TestCase;

class TemplateOverrideTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [MidadPDFServiceProvider::class];
    }

    private function hostView(): string
    {
        $this->app['view']->addNamespace(
            'hostdocs',
            __DIR__ . '/Fixtures/views'
        );

        return 'hostdocs::custom-template';
    }

    public function test_registry_override_changes_view(): void
    {
        $registry = new TemplateRegistry();

        $registry->override(
            'invoice',
            'company.documents.invoice'
        );

        $this->assertSame(
            'company.documents.invoice',
            $registry->view('invoice')
        );
    }

    public function test_registry_override_preserves_metadata(): void
    {
        $registry = new TemplateRegistry();

        $before = $registry->get('invoice');

        $registry->override(
            'invoice',
            'company.invoice'
        );

        $after = $registry->get('invoice');

        $this->assertSame(
            $before['id'],
            $after['id']
        );

        $this->assertSame(
            $before['name'],
            $after['name']
        );

        $this->assertSame(
            $before['description'],
            $after['description']
        );

        $this->assertSame(
            $before['category'],
            $after['category']
        );
    }

    public function test_registry_rejects_unknown_template(): void
    {
        $registry = new TemplateRegistry();

        $this->expectException(
            TemplateNotFoundException::class
        );

        $registry->override(
            'unknown_template',
            'company.invoice'
        );
    }

    public function test_registry_rejects_invalid_view(): void
    {
        $registry = new TemplateRegistry();

        $this->expectException(
            InvalidArgumentException::class
        );

        $registry->override(
            'invoice',
            '../unsafe'
        );
    }

    public function test_facade_override_changes_template_view(): void
    {
        $view = $this->hostView();

        PDF::overrideTemplate('invoice', $view);

        $this->assertSame(
            $view,
            PDF::templateInfo('invoice')['view']
        );
    }

    public function test_override_does_not_change_other_templates(): void
    {
        $view = $this->hostView();

        $quotationBefore = PDF::templateInfo('quotation');

        PDF::overrideTemplate('invoice', $view);

        $this->assertSame(
            $quotationBefore,
            PDF::templateInfo('quotation')
        );
    }

    public function test_override_renders_host_blade(): void
    {
        $view = $this->hostView();

        PDF::overrideTemplate('invoice', $view);

        $html = $this->app['view']->make(
            PDF::templateInfo('invoice')['view'],
            [
                'title' => 'OVERRIDE_TITLE_123',
                'content' => 'OVERRIDE_CONTENT_456',
            ]
        )->render();

        $this->assertStringContainsString(
            'OVERRIDE_TITLE_123',
            $html
        );

        $this->assertStringContainsString(
            'OVERRIDE_CONTENT_456',
            $html
        );
    }

    public function test_missing_override_view_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        PDF::overrideTemplate(
            'invoice',
            'company.missing_view'
        );
    }

    public function test_failed_override_preserves_original_view(): void
    {
        $original = PDF::templateInfo('invoice')['view'];

        try {
            PDF::overrideTemplate(
                'invoice',
                'company.missing_view'
            );

            $this->fail('Missing view was accepted');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame(
                $original,
                PDF::templateInfo('invoice')['view']
            );
        }
    }

    public function test_override_does_not_register_new_template(): void
    {
        $this->hostView();

        $before = count(PDF::templates());

        PDF::overrideTemplate(
            'invoice',
            'hostdocs::custom-template'
        );

        $this->assertCount(
            $before,
            PDF::templates()
        );
    }
}
