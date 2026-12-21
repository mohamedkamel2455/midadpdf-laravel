<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class AsianLanguageTest extends TestCase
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

    public static function languages(): array
    {
        return [
            'Chinese' => [
                'zh-CN',
                'NotoSansSC',
                '欢迎使用文档生成库'
            ],
            'Japanese' => [
                'ja',
                'NotoSansJP',
                '日本語の文書を作成します'
            ],
            'Korean' => [
                'ko',
                'NotoSansKR',
                '문서 생성 라이브러리입니다'
            ],
            'Hindi' => [
                'hi',
                'NotoSansDevanagari',
                'दस्तावेज़ निर्माण पुस्तकालय में आपका स्वागत है'
            ],
        ];
    }

    #[DataProvider('languages')]
    public function test_asian_language(
        string $language,
        string $family,
        string $sample
    ): void {

        $root = dirname(__DIR__, 3);

        $font = $root
            . '/assets/fonts/test-fixtures/'
            . $family . '/'
            . $family . '.woff2';

        if (!is_file($font)) {
            $this->markTestSkipped(
                'Local Asian font fixture not installed.'
            );
        }

        $html = '<!DOCTYPE html>'
            . '<html lang="' . $language . '" dir="ltr">'
            . '<head><meta charset="UTF-8">'
            . '<style>'
            . 'body{font-size:24px;line-height:2;}'
            . '</style></head><body>'
            . '<h1>MidadPDF</h1>'
            . '<p>' . htmlspecialchars(
                $sample,
                ENT_QUOTES,
                'UTF-8'
            ) . '</p>'
            . '<p>0123456789</p>'
            . '</body></html>';

        $pdf = PDF::loadHTML($html)
            ->registerFont($family, $font)
            ->font($family)
            ->language($language)
            ->direction('ltr')
            ->format('A4')
            ->margin(15)
            ->output();

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));

        $directory = $root . '/output/multilingual';

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $this->assertSame(
            strlen($pdf),
            file_put_contents(
                $directory . '/' . $language . '.pdf',
                $pdf
            )
        );
    }
}
