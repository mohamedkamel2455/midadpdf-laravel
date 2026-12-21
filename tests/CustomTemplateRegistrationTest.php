<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\PendingPdf;
use MidadPDF\MidadPDFServiceProvider;
use InvalidArgumentException;

class CustomTemplateRegistrationTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [MidadPDFServiceProvider::class];
    }

    private function registerHostView(): void
    {
        $this->app['view']->addNamespace(
            'hostdocs',
            __DIR__ . '/Fixtures/views'
        );
    }

    public function test_host_view_exists(): void
    {
        $this->registerHostView();

        $this->assertTrue(
            $this->app['view']->exists(
                'hostdocs::custom-template'
            )
        );
    }

    public function test_custom_registration(): void
    {
        $this->registerHostView();

        PDF::registerTemplate(
            'employee_contract',
            'hostdocs::custom-template',
            [
                'name' => 'Employee Contract',
                'category' => 'business',
            ]
        );

        $this->assertTrue(
            PDF::hasTemplate('employee_contract')
        );

        $this->assertSame(
            'hostdocs::custom-template',
            PDF::templateInfo('employee_contract')['view']
        );

        $this->assertSame(
            'business',
            PDF::templateInfo('employee_contract')['category']
        );
    }

    public function test_custom_template_rendering(): void
    {
        $this->registerHostView();

        PDF::registerTemplate(
            'host_document',
            'hostdocs::custom-template'
        );

        $pdf = PDF::template('host_document', [
            'title' => 'Host Document',
            'content' => 'Host Content',
        ]);

        $this->assertInstanceOf(
            PendingPdf::class,
            $pdf
        );
    }

    public function test_duplicate_registration_rejected(): void
    {
        $this->registerHostView();

        PDF::registerTemplate(
            'host_duplicate',
            'hostdocs::custom-template'
        );

        $this->expectException(
            InvalidArgumentException::class
        );

        PDF::registerTemplate(
            'host_duplicate',
            'hostdocs::custom-template'
        );
    }

    public function test_builtin_template_protected(): void
    {
        $this->registerHostView();

        $this->expectException(
            InvalidArgumentException::class
        );

        PDF::registerTemplate(
            'invoice',
            'hostdocs::custom-template'
        );
    }

    public function test_missing_view_rejected(): void
    {
        $this->registerHostView();

        $this->expectException(
            InvalidArgumentException::class
        );

        PDF::registerTemplate(
            'missing_host',
            'hostdocs::missing-view'
        );
    }

    public function test_custom_template_discovery(): void
    {
        $this->registerHostView();

        PDF::registerTemplate(
            'listed_host',
            'hostdocs::custom-template'
        );

        $this->assertContains(
            'listed_host',
            array_column(PDF::templates(), 'id')
        );
    }

    public function test_host_data_escaped(): void
    {
        $this->registerHostView();

        $html = $this->app['view']->make(
            'hostdocs::custom-template',
            [
                'title' => '<script>alert(1)</script>',
                'content' => 'Safe Content',
            ]
        )->render();

        $this->assertStringNotContainsString(
            '<script>alert(1)</script>',
            $html
        );

        $this->assertStringContainsString(
            '&lt;script&gt;alert(1)&lt;/script&gt;',
            $html
        );
    }
}
