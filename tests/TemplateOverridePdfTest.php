<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

class TemplateOverridePdfTest extends TestCase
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

    private function renderPdf(
        string $language,
        string $direction,
        string $title,
        string $content
    ): string {
        $this->app['view']->addNamespace(
            'hostdocs',
            __DIR__ . '/Fixtures/views'
        );

        PDF::overrideTemplate(
            'invoice',
            'hostdocs::custom-template'
        );

        return PDF::template('invoice', [
            'language' => $language,
            'direction' => $direction,
            'title' => $title,
            'content' => $content,
        ])
            ->language($language)
            ->direction($direction)
            ->format('A4')
            ->output();
    }

    public function test_english_override_pdf(): void
    {
        $bytes = $this->renderPdf(
            'en',
            'ltr',
            'OVERRIDE ENGLISH TITLE',
            'OVERRIDE ENGLISH CONTENT'
        );

        $this->assertStringStartsWith('%PDF-', $bytes);
        $this->assertStringEndsWith('%%EOF', rtrim($bytes));
        $this->assertGreaterThan(1000, strlen($bytes));

        $directory = getenv('MIDADPDF_OVERRIDE_FIXTURES');

        if ($directory !== false) {
            file_put_contents(
                $directory . '/override-english.pdf',
                $bytes
            );
        }
    }

    public function test_arabic_override_pdf(): void
    {
        $bytes = $this->renderPdf(
            'ar',
            'rtl',
            'عنوان القالب المخصص',
            'محتوى المستند المخصص'
        );

        $this->assertStringStartsWith('%PDF-', $bytes);
        $this->assertStringEndsWith('%%EOF', rtrim($bytes));
        $this->assertGreaterThan(1000, strlen($bytes));

        $directory = getenv('MIDADPDF_OVERRIDE_FIXTURES');

        if ($directory !== false) {
            file_put_contents(
                $directory . '/override-arabic.pdf',
                $bytes
            );
        }
    }
}
