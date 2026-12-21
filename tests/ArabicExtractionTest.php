<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ArabicExtractionTest extends TestCase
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

    public static function samples(): array
    {
        return [
            'Arabic' => [
                'ar',
                'Cairo',
                'مداد لإنشاء المستندات',
                'الاستشارات المهنية',
                'البريد الإلكتروني',
            ],
            'Persian' => [
                'fa',
                'NotoSansArabic',
                'به کتابخانه مداد خوش آمدید',
                'ساخت اسناد',
                'مدیریت اطلاعات',
            ],
            'Urdu' => [
                'ur',
                'NotoSansArabic',
                'مداد میں خوش آمدید',
                'دستاویزات کی تیاری',
                'معلومات کا انتظام',
            ],
        ];
    }

    #[DataProvider('samples')]
    public function test_static_and_variable_fonts(
        string $language,
        string $family,
        string $first,
        string $second,
        string $third
    ): void {

        $root = dirname(__DIR__, 3);

        $variable = $root
            . '/assets/fonts/'
            . $family . '/'
            . $family . '.ttf';

        $static = $root
            . '/assets/fonts/test-fixtures/static/'
            . $family . '-400.ttf';

        if (!is_file($static)) {
            $this->markTestSkipped(
                'Static font fixture missing.'
            );
        }

        $html = '<!DOCTYPE html>'
            . '<html lang="' . $language . '" dir="rtl">'
            . '<head><meta charset="UTF-8">'
            . '<style>'
            . 'body{font-size:24px;line-height:2;}'
            . 'p{font-weight:400;}'
            . '</style></head><body>';

        foreach ([$first, $second, $third] as $text) {
            $html .= '<p>' . htmlspecialchars(
                $text,
                ENT_QUOTES,
                'UTF-8'
            ) . '</p>';
        }

        $html .= '</body></html>';

        $directory = $root . '/output/extraction';

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        foreach ([
            'variable' => $variable,
            'static' => $static
        ] as $type => $font) {

            $pdf = PDF::loadHTML($html)
                ->registerFont($family, $font, 400)
                ->font($family)
                ->language($language)
                ->direction('rtl')
                ->format('A4')
                ->margin(15)
                ->output();

            $this->assertStringStartsWith(
                '%PDF-',
                $pdf
            );

            $this->assertGreaterThan(
                1000,
                strlen($pdf)
            );

            $this->assertSame(
                strlen($pdf),
                file_put_contents(
                    $directory . '/'
                    . $language . '-'
                    . $type . '.pdf',
                    $pdf
                )
            );
        }
    }
}
