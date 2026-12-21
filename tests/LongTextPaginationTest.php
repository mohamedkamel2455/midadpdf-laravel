<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class LongTextPaginationTest extends TestCase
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

    public function test_long_arabic_paragraphs(): void
    {
        $html = '<!DOCTYPE html>'
            . '<html lang="ar" dir="rtl">'
            . '<head><meta charset="UTF-8">'
            . '<style>'
            . 'body{font-family:Cairo,sans-serif;'
            . 'font-size:14px;line-height:1.9;}'
            . 'p{margin:0 0 12px;overflow-wrap:anywhere;}'
            . '</style></head><body>'
            . '<h1>اختبار النصوص العربية الطويلة</h1>';

        for ($i = 1; $i <= 80; $i++) {
            $marker = sprintf('PARA-%04d', $i);

            $text = str_repeat(
                'هذا نص عربي طويل لاختبار توزيع الفقرات '
                . 'عبر صفحات المستند مع الحفاظ على ترتيب '
                . 'الكلمات واتجاه الكتابة. ',
                8
            );

            $html .= '<p>'
                . '<bdi dir="ltr">' . $marker . '</bdi> '
                . $text
                . 'Reference '
                . '<bdi dir="ltr">INV-2026-'
                . sprintf('%04d', $i)
                . '</bdi> '
                . 'المبلغ 1,250.75 SAR'
                . '</p>';
        }

        $html .= '</body></html>';

        $font = dirname(__DIR__, 3)
            . '/assets/fonts/Cairo/Cairo.ttf';

        $pdf = PDF::loadHTML($html)
            ->registerFont('Cairo', $font, '200 1000')
            ->font('Cairo')
            ->language('ar')
            ->direction('rtl')
            ->format('A4')
            ->margin(20, 15, 20, 15)
            ->output();

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));

        $directory = sys_get_temp_dir()
            . '/midadpdf-long-text';

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $path = $directory . '/long-arabic.pdf';

        $this->assertSame(
            strlen($pdf),
            file_put_contents($path, $pdf)
        );

        $info = shell_exec(
            'pdfinfo ' . escapeshellarg($path)
        );

        $this->assertIsString($info);

        preg_match('/^Pages:\s+(\d+)/m', $info, $matches);

        $this->assertGreaterThan(
            1,
            (int) ($matches[1] ?? 0)
        );

        $extracted = shell_exec(
            'pdftotext -raw '
            . escapeshellarg($path)
            . ' -'
        );

        $this->assertIsString($extracted);

        for ($i = 1; $i <= 80; $i++) {
            $marker = sprintf('PARA-%04d', $i);

            $this->assertSame(
                1,
                substr_count($extracted, $marker),
                'Missing or duplicated: ' . $marker
            );
        }
    }
}
