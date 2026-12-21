<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\MidadPDFServiceProvider;
use MidadPDF\Services\PreviewResponse;
use MidadPDF\Facades\PDF;
use InvalidArgumentException;
use DOMDocument;
use DOMXPath;

class ViewerSecurityTest extends TestCase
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

    public function test_complete_security_headers(): void
    {
        $response = PreviewResponse::make(
            '%PDF-TEST',
            'document.pdf',
            'en'
        );

        $headers = $response->headers;

        $this->assertTrue(
            $headers->hasCacheControlDirective('private')
        );

        $this->assertTrue(
            $headers->hasCacheControlDirective('no-store')
        );

        $this->assertSame(
            'nosniff',
            $headers->get('X-Content-Type-Options')
        );

        $this->assertSame(
            'no-referrer',
            $headers->get('Referrer-Policy')
        );

        $this->assertSame(
            'SAMEORIGIN',
            $headers->get('X-Frame-Options')
        );

        $csp = $headers->get(
            'Content-Security-Policy'
        );

        foreach ([
            "default-src 'none'",
            "script-src 'self' 'wasm-unsafe-eval'",
            "style-src 'self'",
            "worker-src 'self' blob:",
            "connect-src 'self' blob:",
            "font-src 'self' data: blob:",
            "img-src 'self' data: blob:",
            "object-src 'none'",
            "base-uri 'none'",
            "form-action 'none'",
            "frame-ancestors 'self'"
        ] as $directive) {
            $this->assertStringContainsString(
                $directive,
                $csp
            );
        }

        $this->assertStringNotContainsString(
            "'unsafe-inline'",
            $csp
        );

        $this->assertStringNotContainsString(
            "'unsafe-eval'",
            $csp
        );
    }

    public function test_unsafe_filenames_rejected(): void
    {
        $filenames = [
            '',
            '   ',
            '../document.pdf',
            'folder/document.pdf',
            'folder\\document.pdf',
            "document\n.pdf",
            "document\r.pdf",
            "document\t.pdf",
            "document\0.pdf",
            "document\x7F.pdf"
        ];

        foreach ($filenames as $filename) {
            try {
                PreviewResponse::validateFilename(
                    $filename
                );

                $this->fail(
                    'Unsafe filename accepted'
                );

            } catch (InvalidArgumentException $e) {
                $this->assertSame(
                    'Invalid PDF filename.',
                    $e->getMessage()
                );
            }
        }
    }

    public function test_valid_multilingual_filenames(): void
    {
        foreach ([
            'document.pdf',
            'عرض سعر.pdf',
            'تقرير مالي 2026.pdf',
            'Report (2026).pdf',
            'مستند - Document.pdf'
        ] as $filename) {
            PreviewResponse::validateFilename(
                $filename
            );

            $this->addToAssertionCount(1);
        }
    }

    public function test_filename_html_injection_is_escaped(): void
    {
        $filename =
            '"><img src=x onerror=alert(1)>.pdf';

        $response = PreviewResponse::make(
            '%PDF-TEST',
            $filename,
            'en'
        );

        $dom = new DOMDocument();

        $dom->loadHTML(
            '<?xml encoding="UTF-8">'
            . $response->getContent(),
            LIBXML_NOERROR | LIBXML_NOWARNING
            | LIBXML_NONET
        );

        $xpath = new DOMXPath($dom);

        $this->assertSame(
            0,
            $xpath->query('//img')->length
        );

        $this->assertSame(
            0,
            $xpath->query('//*[@onerror]')->length
        );

        $this->assertSame(
            $filename,
            $xpath->query(
                '//*[@id="download"]'
            )->item(0)->getAttribute('download')
        );

        $this->assertSame(
            $filename,
            $xpath->query(
                '//span[@class="filename"]'
            )->item(0)->textContent
        );
    }

    public function test_pdf_bytes_are_safely_encoded(): void
    {
        $bytes = "%PDF-TEST\0"
            . '<script>alert(1)</script>'
            . "\xFF";

        $response = PreviewResponse::make(
            $bytes,
            'document.pdf',
            'en'
        );

        $content = $response->getContent();

        $this->assertStringNotContainsString(
            '<script>alert(1)</script>',
            $content
        );

        $this->assertSame(
            1,
            preg_match(
                '/id="pdf-data" hidden>([^<]+)</',
                $content,
                $matches
            )
        );

        $this->assertSame(
            $bytes,
            base64_decode(trim($matches[1]), true)
        );
    }

    public function test_pdfjs_security_configuration(): void
    {
        $source = file_get_contents(
            dirname(__DIR__)
            . '/resources/viewer/viewer.mjs'
        );

        $this->assertStringContainsString(
            'isEvalSupported: false',
            $source
        );

        $this->assertStringContainsString(
            'enableXfa: false',
            $source
        );

        $this->assertStringNotContainsString(
            '.innerHTML',
            $source
        );

        $this->assertStringNotContainsString(
            '.outerHTML',
            $source
        );
    }

    public function test_security_browser_fixtures(): void
    {
        $directory = getenv(
            'MIDADPDF_SECURITY_FIXTURES'
        );

        $filename =
            '"><img src=x onerror=alert(1)>.pdf';

        $response = PDF::loadHTML(
            '<h1>MidadPDF Security Test</h1>'
        )->preview($filename, 'en');

        $this->assertSame(
            200,
            $response->getStatusCode()
        );

        if (!$directory) {
            return;
        }

        $fixtures = [
            'security-valid.html' => $response,
            'security-invalid.html' =>
                PreviewResponse::make(
                    'INVALID PDF CONTENT',
                    'invalid.pdf',
                    'en'
                )
        ];

        foreach ($fixtures as $name => $fixture) {
            $html = str_replace(
                asset('vendor/midadpdf/viewer'),
                '/vendor/midadpdf/viewer',
                $fixture->getContent()
            );

            $this->assertNotFalse(
                file_put_contents(
                    $directory . '/' . $name,
                    $html
                )
            );
        }

        $this->assertNotFalse(
            file_put_contents(
                $directory . '/csp.txt',
                $response->headers->get(
                    'Content-Security-Policy'
                )
            )
        );
    }
}
