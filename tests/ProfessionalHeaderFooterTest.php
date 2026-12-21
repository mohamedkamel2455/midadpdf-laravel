<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class ProfessionalHeaderFooterTest extends TestCase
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

    private function document(): string
    {
        return '<!DOCTYPE html>'
            . '<html><head><meta charset="UTF-8">'
            . '<style>'
            . 'body{margin:0;}'
            . 'section{break-after:page;}'
            . 'section:last-child{break-after:auto;}'
            . '</style></head><body>'
            . '<section><h1>BODY-PAGE-1</h1></section>'
            . '<section><h1>BODY-PAGE-2</h1></section>'
            . '<section><h1>BODY-PAGE-3</h1></section>'
            . '</body></html>';
    }

    private function pdf()
    {
        return PDF::loadHTML($this->document())
            ->format('A4')
            ->margin(40, 15, 35, 15);
    }

    private function fontPath(
        string $family
    ): string {

        return dirname(__DIR__, 3)
            . '/assets/fonts/'
            . $family . '/'
            . $family . '.ttf';
    }

    private function savePdf(
        string $name,
        string $pdf
    ): void {

        $directory = dirname(__DIR__, 3)
            . '/output/professional-header';

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $this->assertStringStartsWith('%PDF-', $pdf);

        $this->assertGreaterThan(1000, strlen($pdf));

        $this->assertSame(
            strlen($pdf),
            file_put_contents(
                $directory . '/' . $name . '.pdf',
                $pdf
            )
        );
    }

    public function test_default_arabic_font_header_footer(): void
    {
        $pdf = PDF::loadHTML(
            '<!DOCTYPE html><html lang="ar" dir="rtl">'
            . '<head><meta charset="UTF-8"></head>'
            . '<body><h1>محتوى المستند العربي</h1></body>'
            . '</html>'
        )
            ->language('ar')
            ->direction('rtl')
            ->format('A4')
            ->margin(40, 15, 35, 15)
            ->header(
                '<div style="text-align:right;">'
                . 'ترويسة عربية افتراضية'
                . '</div>'
            )
            ->footer(
                '<div style="text-align:center;">'
                . 'تذييل عربي افتراضي'
                . '</div>'
            )
            ->pageNumbers('صفحة {page} من {total}')
            ->output();

        $this->savePdf('arabic-default-font', $pdf);
    }

    public function test_arabic_header_footer(): void
    {
        $pdf = $this->pdf()
            ->registerFont(
                'Cairo',
                $this->fontPath('Cairo'),
                '200 1000'
            )
            ->font('Cairo')
            ->language('ar')
            ->direction('rtl')
            ->header(
                '<div style="font-size:16px;'
                . 'text-align:right;font-weight:700;">'
                . 'شركة مداد'
                . '</div>'
            )
            ->footer(
                '<div style="font-size:12px;'
                . 'text-align:center;">'
                . 'مستند رسمي'
                . '</div>'
            )
            ->pageNumbers('صفحة {page} من {total}')
            ->output();

        $this->savePdf('arabic', $pdf);
    }

    public function test_english_header_footer(): void
    {
        $pdf = $this->pdf()
            ->registerFont(
                'Roboto',
                $this->fontPath('Roboto'),
                '100 900'
            )
            ->font('Roboto')
            ->language('en')
            ->direction('ltr')
            ->header(
                '<div style="font-size:16px;'
                . 'font-weight:700;">'
                . 'MIDAD COMPANY'
                . '</div>'
            )
            ->footer(
                '<div style="font-size:12px;">'
                . 'OFFICIAL DOCUMENT'
                . '</div>'
            )
            ->pageNumbers('Page {page} of {total}')
            ->output();

        $this->savePdf('english', $pdf);
    }

    public function test_mixed_language_header(): void
    {
        $pdf = $this->pdf()
            ->registerFont(
                'Cairo',
                $this->fontPath('Cairo')
            )
            ->font('Cairo')
            ->language('ar')
            ->direction('rtl')
            ->header(
                '<div style="font-size:14px;">'
                . 'شركة مداد'
                . ' | '
                . '<span dir="ltr">MidadPDF</span>'
                . '</div>'
            )
            ->footer(
                '<div dir="ltr">'
                . 'REF-2026-001'
                . '</div>'
            )
            ->pageNumbers()
            ->output();

        $this->savePdf('mixed', $pdf);
    }

    public function test_embedded_logo(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"'
            . ' width="120" height="40"'
            . ' viewBox="0 0 120 40">'
            . '<rect width="120" height="40"'
            . ' fill="#174A7E"/>'
            . '<rect x="10" y="10" width="20"'
            . ' height="20" fill="#FFFFFF"/>'
            . '</svg>';

        $logo = 'data:image/svg+xml;base64,'
            . base64_encode($svg);

        $pdf = $this->pdf()
            ->header(
                '<div style="width:100%;'
                . 'text-align:center;">'
                . '<img src="' . $logo . '"'
                . ' style="width:120px;height:40px;">'
                . '<div style="font-size:12px;">'
                . 'MIDAD-LOGO-HEADER'
                . '</div></div>'
            )
            ->footer(
                '<div style="font-size:10px;">'
                . 'MIDAD-LOGO-FOOTER'
                . '</div>'
            )
            ->pageNumbers()
            ->output();

        $this->savePdf('logo', $pdf);
    }

    public function test_independent_direction(): void
    {
        $pdf = $this->pdf()
            ->language('ar')
            ->direction('rtl')
            ->header(
                '<div dir="ltr"'
                . ' style="font-size:12px;">'
                . 'ENGLISH-HEADER'
                . '</div>'
            )
            ->footer(
                '<div dir="ltr">'
                . 'ENGLISH-FOOTER'
                . '</div>'
            )
            ->output();

        $this->savePdf('independent-direction', $pdf);
    }
}
