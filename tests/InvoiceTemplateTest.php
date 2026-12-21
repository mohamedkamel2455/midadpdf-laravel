<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\PendingPdf;
use MidadPDF\MidadPDFServiceProvider;

class InvoiceTemplateTest extends TestCase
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

    private function data(string $language = 'en'): array
    {
        $ar = $language === 'ar';

        return [
            'language' => $language,
            'direction' => $ar ? 'rtl' : 'ltr',
            'company' => [
                'name' => $ar ? 'شركة مداد' : 'Midad Company',
                'address' => $ar ? 'الرياض' : 'Riyadh',
                'tax_number' => '123456789',
            ],
            'customer' => [
                'name' => $ar ? 'شركة العميل' : 'Customer Company',
                'tax_number' => '987654321',
            ],
            'invoice' => [
                'number' => 'INV-001',
                'date' => '2026-12-17',
                'due_date' => '2026-12-31',
                'currency' => 'SAR',
            ],
            'items' => [
                [
                    'description' => $ar ? 'خدمات استشارية' : 'Consulting Services',
                    'quantity' => 2,
                    'unit_price' => '500.00',
                    'total' => '1000.00',
                ],
                [
                    'description' => $ar ? 'خدمات تقنية' : 'Technical Services',
                    'quantity' => 1,
                    'unit_price' => '250.00',
                    'total' => '250.00',
                ],
            ],
            'totals' => [
                'subtotal' => '1250.00',
                'discount' => '50.00',
                'tax' => '180.00',
                'total' => '1380.00',
            ],
            'notes' => $ar ? 'شكراً لتعاملكم معنا' : 'Thank you for your business',
            'terms' => $ar ? 'السداد خلال 14 يوماً' : 'Payment within 14 days',
            'signatures' => [
                ['label' => $ar ? 'المحاسب' : 'Accountant', 'name' => 'Midad'],
            ],
            'footerLines' => ['Generated using MidadPDF'],
        ];
    }

    private function html(array $data = []): string
    {
        return $this->app['view']->make(
            'midadpdf::templates.invoice',
            $data
        )->render();
    }

    public function test_invoice_registered(): void
    {
        $this->assertTrue(PDF::hasTemplate('invoice'));
        $this->assertSame('financial', PDF::templateInfo('invoice')['category']);
    }

    public function test_invoice_returns_pending_pdf(): void
    {
        $this->assertInstanceOf(
            PendingPdf::class,
            PDF::template('invoice', $this->data())
        );
    }

    public function test_english_content(): void
    {
        $html = $this->html($this->data());

        foreach ([
            'lang="en"', 'dir="ltr"', 'Invoice', 'Bill To',
            'Midad Company', 'Customer Company', 'INV-001',
            'Consulting Services', 'Grand Total', '1380.00 SAR',
        ] as $value) {
            $this->assertStringContainsString($value, $html);
        }
    }

    public function test_arabic_content(): void
    {
        $html = $this->html($this->data('ar'));

        foreach ([
            'lang="ar"', 'dir="rtl"', 'فاتورة',
            'بيانات العميل', 'شركة مداد', 'شركة العميل',
            'خدمات استشارية', 'الإجمالي النهائي', '1380.00 SAR',
        ] as $value) {
            $this->assertStringContainsString($value, $html);
        }
    }

    public function test_direction_inferred(): void
    {
        $data = $this->data('ar');
        unset($data['direction']);

        $this->assertStringContainsString(
            'dir="rtl"',
            $this->html($data)
        );
    }

    public function test_tax_numbers(): void
    {
        $html = $this->html($this->data());

        $this->assertStringContainsString('123456789', $html);
        $this->assertStringContainsString('987654321', $html);
    }

    public function test_invoice_dates(): void
    {
        $html = $this->html($this->data());

        $this->assertStringContainsString('2026-12-17', $html);
        $this->assertStringContainsString('2026-12-31', $html);
    }

    public function test_financial_values_preserved(): void
    {
        $html = $this->html($this->data());

        foreach ([
            '500.00', '1000.00', '250.00',
            '1250.00', '50.00', '180.00', '1380.00 SAR',
        ] as $value) {
            $this->assertStringContainsString($value, $html);
        }
    }

    public function test_totals_are_not_recalculated(): void
    {
        $data = $this->data();
        $data['totals']['total'] = '9999.99';

        $html = $this->html($data);

        $this->assertStringContainsString('9999.99 SAR', $html);
        $this->assertStringNotContainsString('1380.00 SAR', $html);
    }

    public function test_custom_currency(): void
    {
        $data = $this->data();
        $data['invoice']['currency'] = 'USD';

        $html = $this->html($data);

        $this->assertStringContainsString('1380.00 USD', $html);
    }

    public function test_zero_values(): void
    {
        $data = $this->data();

        $data['totals']['discount'] = '0.00';
        $data['totals']['tax'] = '0.00';
        $data['totals']['total'] = '0.00';

        $html = $this->html($data);

        $this->assertStringContainsString('0.00 SAR', $html);
        $this->assertStringContainsString('Discount', $html);
        $this->assertStringContainsString('Tax', $html);
    }

    public function test_optional_sections(): void
    {
        $html = $this->html($this->data());

        foreach ([
            'Thank you for your business',
            'Payment within 14 days',
            'Accountant',
            'Generated using MidadPDF',
        ] as $value) {
            $this->assertStringContainsString($value, $html);
        }
    }

    public function test_optional_sections_omitted(): void
    {
        $data = $this->data();

        unset(
            $data['notes'],
            $data['terms'],
            $data['signatures'],
            $data['footerLines']
        );

        $html = $this->html($data);

        foreach ([
            'Thank you for your business',
            'Payment within 14 days',
            'Accountant',
            'Generated using MidadPDF',
        ] as $value) {
            $this->assertStringNotContainsString($value, $html);
        }
    }

    public function test_empty_invoice(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('Invoice', $html);
        $this->assertStringContainsString('lang="en"', $html);
    }

    public function test_html_escaping(): void
    {
        $data = $this->data();
        $payload = '<script>alert(123)</script>';

        $data['company']['name'] = $payload;
        $data['items'][0]['description'] = $payload;
        $data['notes'] = $payload;

        $html = $this->html($data);

        $this->assertStringNotContainsString($payload, $html);

        $this->assertGreaterThanOrEqual(
            3,
            substr_count(
                $html,
                '&lt;script&gt;alert(123)&lt;/script&gt;'
            )
        );
    }

    public function test_theme_customization(): void
    {
        $data = $this->data();
        $data['theme'] = [
            'primary' => '#14532d',
            'surface' => '#f0fdf4',
        ];

        $html = $this->html($data);

        $this->assertStringContainsString('--md-primary: #14532d', $html);
        $this->assertStringContainsString('--md-surface: #f0fdf4', $html);
    }

    public function test_data_isolation(): void
    {
        $first = $this->data();
        $second = $this->data();

        $first['company']['name'] = 'FIRST-UNIQUE';
        $second['company']['name'] = 'SECOND-UNIQUE';

        $firstHtml = $this->html($first);
        $secondHtml = $this->html($second);

        $this->assertStringContainsString('FIRST-UNIQUE', $firstHtml);
        $this->assertStringContainsString('SECOND-UNIQUE', $secondHtml);
        $this->assertStringNotContainsString('FIRST-UNIQUE', $secondHtml);
    }
}
