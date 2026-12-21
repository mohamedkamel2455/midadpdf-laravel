<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class ViewerTest extends TestCase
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

    public function test_arabic_preview(): void
    {
        $html = '';

        for ($page = 1; $page <= 3; $page++) {
            $style = $page < 3
                ? 'break-after:page;'
                : '';

            $html .= '<section style="' . $style . '">'
                . '<h1>مداد لإنشاء المستندات</h1>'
                . '<h2>PAGE-' . $page . '</h2>'
                . '<p>عرض سعر تجريبي</p>'
                . '</section>';
        }

        $response = PDF::loadHTML($html)
            ->language('ar')
            ->direction('rtl')
            ->format('A4')
            ->preview('عرض سعر.pdf', 'ar');

        $this->assertSame(200, $response->getStatusCode());

        $content = $response->getContent();

        $this->assertStringContainsString(
            'lang="ar" dir="rtl"', $content
        );

        $this->assertStringContainsString(
            'عرض سعر.pdf', $content
        );

        $this->assertSame(
            1,
            preg_match(
                '/id="pdf-data" hidden>([^<]+)</',
                $content,
                $matches
            )
        );

        $pdf = base64_decode(trim($matches[1]), true);

        $this->assertIsString($pdf);
        $this->assertStringStartsWith('%PDF-', $pdf);

        $fixture = getenv('MIDADPDF_VIEWER_FIXTURE');

        if ($fixture) {
            $fixtureHtml = str_replace(
                asset('vendor/midadpdf/viewer'),
                '/vendor/midadpdf/viewer',
                $content
            );

            $this->assertNotFalse(
                file_put_contents($fixture, $fixtureHtml)
            );
        }
    }

    public function test_english_preview(): void
    {
        $response = PDF::loadHTML('<h1>Hello</h1>')
            ->preview('document.pdf', 'en');

        $this->assertStringContainsString(
            'lang="en" dir="ltr"',
            $response->getContent()
        );

        $this->assertStringContainsString(
            'Download',
            $response->getContent()
        );
    }


    public function test_english_browser_fixture(): void
    {
        $html = '';

        for ($page = 1; $page <= 3; $page++) {
            $style = $page < 3
                ? 'break-after:page;'
                : '';

            $html .= '<section style="' . $style . '">'
                . '<h1>MidadPDF Document Viewer</h1>'
                . '<h2>PAGE-' . $page . '</h2>'
                . '<p>English document preview.</p>'
                . '</section>';
        }

        $response = PDF::loadHTML($html)
            ->language('en')
            ->direction('ltr')
            ->format('A4')
            ->preview('document.pdf', 'en');

        $this->assertSame(
            200,
            $response->getStatusCode()
        );

        $content = $response->getContent();

        $this->assertStringContainsString(
            'lang="en" dir="ltr"',
            $content
        );

        $this->assertStringContainsString(
            'document.pdf',
            $content
        );

        $fixture = getenv(
            'MIDADPDF_ENGLISH_VIEWER_FIXTURE'
        );

        if ($fixture) {
            $fixtureHtml = str_replace(
                asset('vendor/midadpdf/viewer'),
                '/vendor/midadpdf/viewer',
                $content
            );

            $this->assertNotFalse(
                file_put_contents(
                    $fixture,
                    $fixtureHtml
                )
            );
        }
    }


    public function test_large_document_preview(): void
    {
        $html = '';

        for ($page = 1; $page <= 100; $page++) {
            $style = $page < 100
                ? 'break-after:page;'
                : '';

            $html .= '<section style="' . $style . '">'
                . '<h1>MidadPDF - مداد</h1>'
                . '<h2>PAGE-' . $page . '</h2>'
                . '<p>Large document validation.</p>'
                . '<p>اختبار المستندات متعددة الصفحات</p>'
                . '</section>';
        }

        $start = microtime(true);

        $response = PDF::loadHTML($html)
            ->language('ar')
            ->direction('rtl')
            ->format('A4')
            ->preview('large-document.pdf', 'ar');

        $elapsed = microtime(true) - $start;

        $this->assertSame(
            200,
            $response->getStatusCode()
        );

        $content = $response->getContent();

        $this->assertSame(
            1,
            preg_match(
                '/id="pdf-data" hidden>([^<]+)</',
                $content,
                $matches
            )
        );

        $pdf = base64_decode(
            trim($matches[1]),
            true
        );

        $this->assertIsString($pdf);
        $this->assertStringStartsWith('%PDF-', $pdf);

        fwrite(
            STDERR,
            "\nPDF GENERATION SECONDS: "
            . round($elapsed, 3)
            . "\nPDF BYTES: "
            . strlen($pdf)
            . "\n"
        );

        $fixture = getenv(
            'MIDADPDF_LARGE_VIEWER_FIXTURE'
        );

        if ($fixture) {
            $fixtureHtml = str_replace(
                asset('vendor/midadpdf/viewer'),
                '/vendor/midadpdf/viewer',
                $content
            );

            $this->assertNotFalse(
                file_put_contents(
                    $fixture,
                    $fixtureHtml
                )
            );
        }
    }

    public function test_preview_security_headers(): void
    {
        $response = PDF::loadHTML('<p>Document</p>')
            ->preview();

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control')
        );

        $this->assertSame(
            'nosniff',
            $response->headers->get('X-Content-Type-Options')
        );

        $this->assertStringContainsString(
            'object-src',
            $response->headers->get('Content-Security-Policy')
        );
    }

    public function test_invalid_filename(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        PDF::loadHTML('<p>Document</p>')
            ->preview('../invalid.pdf');
    }

    public function test_viewer_assets_are_publishable(): void
    {
        $paths = ServiceProvider::pathsToPublish(
            MidadPDFServiceProvider::class,
            'midadpdf-viewer'
        );

        $this->assertNotEmpty($paths);

        foreach ([
            'viewer.css',
            'viewer.mjs',
            'pdf.min.mjs',
            'pdf.worker.min.mjs',
            'LICENSE'
        ] as $file) {
            $this->assertFileExists(
                dirname(__DIR__)
                . '/resources/viewer/' . $file
            );
        }
    }
}
