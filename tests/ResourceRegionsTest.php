<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\Exceptions\RenderingException;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class ResourceRegionsTest extends TestCase
{
    private const BROKEN =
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

    public function test_header_diagnostics(): void
    {
        $result = PDF::loadHTML('<h1>Body</h1>')
            ->header(self::BROKEN)
            ->margin(35, 15, 35, 15)
            ->renderWithDiagnostics();

        $this->assertSame(
            1,
            $result->diagnostics['regions']['header']['images']['failed']
        );

        $this->assertTrue(
            $result->hasResourceFailures()
        );
    }

    public function test_footer_diagnostics(): void
    {
        $result = PDF::loadHTML('<h1>Body</h1>')
            ->footer(self::BROKEN)
            ->margin(35, 15, 35, 15)
            ->renderWithDiagnostics();

        $this->assertSame(
            1,
            $result->diagnostics['regions']['footer']['images']['failed']
        );
    }

    public function test_strict_header_rejection(): void
    {
        $this->expectException(
            RenderingException::class
        );

        $this->expectExceptionMessage(
            'RESOURCE_VALIDATION_FAILED'
        );

        PDF::loadHTML('<h1>Body</h1>')
            ->header(self::BROKEN)
            ->strictResources()
            ->output();
    }

    public function test_strict_footer_rejection(): void
    {
        $this->expectException(
            RenderingException::class
        );

        $this->expectExceptionMessage(
            'RESOURCE_VALIDATION_FAILED'
        );

        PDF::loadHTML('<h1>Body</h1>')
            ->footer(self::BROKEN)
            ->strictResources()
            ->output();
    }

    public function test_registered_assets_in_all_regions(): void
    {
        $result = PDF::loadHTML(
            '<h1>BODY-REGION</h1>'
            . '<img width="120" src="midad://asset/signature">'
        )
            ->registerAsset(
                'logo',
                __DIR__ . '/fixtures/assets/logo.png'
            )
            ->registerAsset(
                'signature',
                __DIR__ . '/fixtures/assets/signature.jpg'
            )
            ->registerAsset(
                'stamp',
                __DIR__ . '/fixtures/assets/stamp.webp'
            )
            ->header(
                '<div>HEADER-REGION</div>'
                . '<img width="100" src="midad://asset/logo">'
            )
            ->footer(
                '<div>FOOTER-REGION</div>'
                . '<img width="100" src="midad://asset/stamp">'
            )
            ->margin(40, 15, 40, 15)
            ->pageNumbers()
            ->strictResources()
            ->renderWithDiagnostics();

        $this->assertFalse(
            $result->hasResourceFailures()
        );

        $this->assertSame(
            3,
            $result->diagnostics['images']['loaded']
        );

        foreach (['body', 'header', 'footer'] as $region) {

            $this->assertSame(
                1,
                $result->diagnostics['regions'][$region]['images']['loaded']
            );
        }

        $directory = dirname(__DIR__, 3)
            . '/output/resource-regions';

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $this->assertSame(
            $result->size(),
            file_put_contents(
                $directory . '/all-regions.pdf',
                $result->pdf
            )
        );

        file_put_contents(
            $directory . '/all-regions.json',
            json_encode(
                $result->diagnostics,
                JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
            )
        );
    }

    public function test_arabic_fonts_in_all_regions(): void
    {
        $result = PDF::loadHTML(
            '<h1>محتوى التقرير الرئيسي</h1>'
        )
            ->registerFont(
                'Cairo',
                dirname(__DIR__, 3)
                    . '/assets/fonts/Cairo/Cairo.ttf',
                '200 1000'
            )
            ->font('Cairo')
            ->direction('rtl')
            ->language('ar')
            ->header('<div>ترويسة المستند</div>')
            ->footer('<div>تذييل المستند</div>')
            ->margin(35, 15, 35, 15)
            ->pageNumbers()
            ->strictResources()
            ->renderWithDiagnostics();

        foreach (['body', 'header', 'footer'] as $region) {

            $this->assertGreaterThan(
                0,
                $result->diagnostics['regions'][$region]['fonts']['loaded']
            );

            $this->assertSame(
                0,
                $result->diagnostics['regions'][$region]['fonts']['failed']
            );
        }
    }

    public function test_removed_header_is_not_inspected(): void
    {
        $result = PDF::loadHTML('<h1>Body</h1>')
            ->header(self::BROKEN)
            ->withoutHeader()
            ->strictResources()
            ->renderWithDiagnostics();

        $this->assertFalse(
            $result->hasResourceFailures()
        );

        $this->assertArrayNotHasKey(
            'header',
            $result->diagnostics['regions']
        );
    }

    public function test_removed_footer_is_not_inspected(): void
    {
        $result = PDF::loadHTML('<h1>Body</h1>')
            ->footer(self::BROKEN)
            ->withoutFooter()
            ->strictResources()
            ->renderWithDiagnostics();

        $this->assertFalse(
            $result->hasResourceFailures()
        );

        $this->assertArrayNotHasKey(
            'footer',
            $result->diagnostics['regions']
        );
    }

    public function test_page_numbers_remain_compatible(): void
    {
        $result = PDF::loadHTML('<h1>Numbered PDF</h1>')
            ->pageNumbers()
            ->strictResources()
            ->renderWithDiagnostics();

        $this->assertFalse(
            $result->hasResourceFailures()
        );

        $this->assertStringStartsWith(
            '%PDF-',
            $result->pdf
        );
    }

    public function test_region_counters_are_consistent(): void
    {
        $result = PDF::loadHTML(self::BROKEN)
            ->header(self::BROKEN)
            ->footer(self::BROKEN)
            ->renderWithDiagnostics();

        $this->assertSame(
            3,
            $result->diagnostics['images']['failed']
        );

        $this->assertSame(
            3,
            $result->diagnostics['images']['total']
        );

        foreach (['body', 'header', 'footer'] as $region) {

            $this->assertSame(
                1,
                $result->diagnostics['regions'][$region]['images']['failed']
            );
        }
    }
}
