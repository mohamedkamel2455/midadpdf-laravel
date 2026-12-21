<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MultilingualTest extends TestCase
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

    private function fontPath(string $family): string
    {
        return dirname(__DIR__, 3)
            . '/assets/fonts/'
            . $family . '/'
            . $family . '.ttf';
    }

    public static function languages(): array
    {
        return [
            'Arabic' => [
                'ar', 'rtl', 'Cairo',
                'مرحبا بكم في مكتبة مداد'
            ],
            'English' => [
                'en', 'ltr', 'Roboto',
                'Welcome to MidadPDF'
            ],
            'French' => [
                'fr', 'ltr', 'Roboto',
                'Bienvenue dans la bibliothèque'
            ],
            'German' => [
                'de', 'ltr', 'Roboto',
                'Willkommen – Grüße aus Deutschland'
            ],
            'Spanish' => [
                'es', 'ltr', 'Roboto',
                'Bienvenido a la biblioteca'
            ],
            'Turkish' => [
                'tr', 'ltr', 'Roboto',
                'Türkçe belge oluşturma'
            ],
            'Russian' => [
                'ru', 'ltr', 'Roboto',
                'Создание документов'
            ],
            'Persian' => [
                'fa', 'rtl', 'NotoSansArabic',
                'به کتابخانه مداد خوش آمدید'
            ],
            'Urdu' => [
                'ur', 'rtl', 'NotoSansArabic',
                'مداد میں خوش آمدید'
            ],
        ];
    }

    #[DataProvider('languages')]
    public function test_language_rendering(
        string $language,
        string $direction,
        string $font,
        string $content
    ): void {

        $html = '<!DOCTYPE html>'
            . '<html lang="' . $language . '"'
            . ' dir="' . $direction . '">'
            . '<head><meta charset="UTF-8">'
            . '<style>'
            . 'body{font-size:24px;line-height:2;}'
            . '</style></head><body>'
            . '<h1>' . htmlspecialchars(
                $content,
                ENT_QUOTES,
                'UTF-8'
            ) . '</h1>'
            . '</body></html>';

        $pdf = PDF::loadHTML($html)
            ->registerFont(
                $font,
                $this->fontPath($font)
            )
            ->font($font)
            ->language($language)
            ->direction($direction)
            ->format('A4')
            ->margin(15)
            ->output();

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));

        $directory = dirname(__DIR__, 3)
            . '/output/multilingual';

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

    public function test_mixed_direction_document(): void
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<style>
body {
    font-family: Cairo, Roboto, sans-serif;
    font-size: 16px;
    line-height: 1.8;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    border: 1px solid #999;
    padding: 12px;
}
th {
    background: #eeeeee;
}
.latin {
    font-family: Roboto, sans-serif;
}
</style>
</head>
<body>

<h1>مداد — MidadPDF</h1>

<p>مستند متعدد اللغات والاتجاهات</p>

<p dir="ltr" class="latin">
    International document rendering
</p>

<table>
<thead>
<tr>
    <th>الخدمة</th>
    <th>المرجع</th>
    <th>المبلغ</th>
</tr>
</thead>
<tbody>
<tr>
    <td>الخدمات الهندسية</td>
    <td dir="ltr">INV-2026-001</td>
    <td dir="ltr">15,000.00 SAR</td>
</tr>
<tr>
    <td>الاستشارات المهنية</td>
    <td dir="ltr">REF-2026-002</td>
    <td dir="ltr">8,500.00 SAR</td>
</tr>
</tbody>
</table>

<h2>Mixed Languages</h2>

<p dir="ltr" class="latin">
    English — Français — Deutsch — Español
</p>

<p dir="ltr" class="latin">
    Türkçe — Русский
</p>

<p dir="auto">هذا النص باتجاه تلقائي</p>

<p dir="auto" class="latin">
    Automatic text direction
</p>

<p>
    البريد الإلكتروني:
    <bdi dir="ltr">developer@example.com</bdi>
</p>

<p>
    رقم المستند:
    <bdi dir="ltr">MD-2026-001</bdi>
</p>

</body>
</html>
HTML;

        $pdf = PDF::loadHTML($html)
            ->registerFont(
                'Cairo',
                $this->fontPath('Cairo'),
                '200 1000'
            )
            ->registerFont(
                'Roboto',
                $this->fontPath('Roboto'),
                '100 900'
            )
            ->language('ar')
            ->direction('rtl')
            ->format('A4')
            ->margin(15)
            ->output();

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));

        $directory = dirname(__DIR__, 3)
            . '/output/multilingual';

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $this->assertSame(
            strlen($pdf),
            file_put_contents(
                $directory . '/mixed.pdf',
                $pdf
            )
        );
    }
}
