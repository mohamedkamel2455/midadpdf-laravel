<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\PendingPdf;
use MidadPDF\MidadPDFServiceProvider;

class PurchaseOrderTemplateTest extends TestCase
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
            'supplier' => [
                'name' => $ar ? 'شركة المورد' : 'Supplier Company',
                'address' => $ar ? 'جدة' : 'Jeddah',
                'tax_number' => '987654321',
            ],
            'purchase_order' => [
                'number' => 'PO-2026-001',
                'date' => '2026-12-21',
                'delivery_date' => '2027-01-10',
                'currency' => 'SAR',
            ],
            'items' => [
                [
                    'description' => $ar ? 'أجهزة حاسب' : 'Computers',
                    'quantity' => 2,
                    'unit_price' => '2500.00',
                    'total' => '5000.00',
                ],
                [
                    'description' => $ar ? 'شاشات' : 'Monitors',
                    'quantity' => 3,
                    'unit_price' => '500.00',
                    'total' => '1500.00',
                ],
            ],
            'totals' => [
                'subtotal' => '6500.00',
                'discount' => '0.00',
                'tax' => '975.00',
                'total' => '7475.00',
            ],
            'notes' => $ar ? 'ملاحظات أمر الشراء' : 'Purchase order notes',
            'terms' => $ar ? 'شروط التوريد' : 'Delivery terms',
            'signatures' => [
                [
                    'label' => $ar ? 'المعتمد' : 'Approved By',
                    'name' => 'Midad',
                ],
            ],
            'footerLines' => ['Generated using MidadPDF'],
        ];
    }

    private function html(array $data = []): string
    {
        return $this->app['view']->make(
            'midadpdf::templates.purchase_order',
            $data
        )->render();
    }

    public function test_purchase_order_registered(): void
    {
        $this->assertTrue(PDF::hasTemplate('purchase_order'));
        $this->assertSame(
            'financial',
            PDF::templateInfo('purchase_order')['category']
        );
    }

    public function test_returns_pending_pdf(): void
    {
        $this->assertInstanceOf(
            PendingPdf::class,
            PDF::template('purchase_order', $this->data())
        );
    }

    public function test_english_content(): void
    {
        $html = $this->html($this->data());

        foreach ([
            'lang="en"',
            'dir="ltr"',
            'Purchase Order',
            'Supplier Details',
            'Midad Company',
            'Supplier Company',
            'PO-2026-001',
            'Computers',
            'Grand Total',
            '7475.00 SAR',
        ] as $value) {
            $this->assertStringContainsString($value, $html);
        }
    }

    public function test_arabic_content(): void
    {
        $html = $this->html($this->data('ar'));

        foreach ([
            'lang="ar"',
            'dir="rtl"',
            'أمر شراء',
            'بيانات المورد',
            'شركة مداد',
            'شركة المورد',
            'أجهزة حاسب',
            'الإجمالي النهائي',
            '7475.00 SAR',
        ] as $value) {
            $this->assertStringContainsString($value, $html);
        }
    }

    public function test_arabic_direction_inferred(): void
    {
        $data = $this->data('ar');
        unset($data['direction']);

        $this->assertStringContainsString(
            'dir="rtl"',
            $this->html($data)
        );
    }

    public function test_supplier_information(): void
    {
        $html = $this->html($this->data());

        $this->assertStringContainsString('Supplier Company', $html);
        $this->assertStringContainsString('Jeddah', $html);
        $this->assertStringContainsString('987654321', $html);
    }

    public function test_company_tax_number(): void
    {
        $this->assertStringContainsString(
            '123456789',
            $this->html($this->data())
        );
    }

    public function test_purchase_order_dates(): void
    {
        $html = $this->html($this->data());

        foreach ([
            '2026-12-21',
            '2027-01-10',
            'Delivery Date',
            'PO-2026-001',
        ] as $value) {
            $this->assertStringContainsString($value, $html);
        }
    }

    public function test_financial_values_preserved(): void
    {
        $html = $this->html($this->data());

        foreach ([
            '2500.00',
            '5000.00',
            '1500.00',
            '6500.00',
            '975.00',
            '7475.00 SAR',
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
        $this->assertStringNotContainsString('7475.00 SAR', $html);
    }

    public function test_custom_currency(): void
    {
        $data = $this->data();
        $data['purchase_order']['currency'] = 'USD';

        $this->assertStringContainsString(
            '7475.00 USD',
            $this->html($data)
        );
    }

    public function test_zero_values(): void
    {
        $data = $this->data();
        $data['totals']['tax'] = '0.00';
        $data['totals']['total'] = '0.00';

        $html = $this->html($data);

        $this->assertStringContainsString('0.00 SAR', $html);
        $this->assertStringContainsString('Tax', $html);
    }

    public function test_optional_sections(): void
    {
        $html = $this->html($this->data());

        foreach ([
            'Purchase order notes',
            'Delivery terms',
            'Approved By',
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
            'Purchase order notes',
            'Delivery terms',
            'Approved By',
            'Generated using MidadPDF',
        ] as $value) {
            $this->assertStringNotContainsString($value, $html);
        }
    }

    public function test_empty_purchase_order(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('Purchase Order', $html);
        $this->assertStringContainsString('lang="en"', $html);
    }

    public function test_html_escaping(): void
    {
        $data = $this->data();
        $payload = '<script>alert(123)</script>';

        $data['company']['name'] = $payload;
        $data['supplier']['name'] = $payload;
        $data['items'][0]['description'] = $payload;
        $data['notes'] = $payload;

        $html = $this->html($data);

        $this->assertStringNotContainsString($payload, $html);
        $this->assertGreaterThanOrEqual(
            4,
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

        $this->assertStringContainsString(
            '--md-primary: #14532d',
            $html
        );

        $this->assertStringContainsString(
            '--md-surface: #f0fdf4',
            $html
        );
    }

    public function test_data_isolation(): void
    {
        $first = $this->data();
        $second = $this->data();

        $first['supplier']['name'] = 'FIRST-SUPPLIER';
        $second['supplier']['name'] = 'SECOND-SUPPLIER';

        $firstHtml = $this->html($first);
        $secondHtml = $this->html($second);

        $this->assertStringContainsString(
            'FIRST-SUPPLIER',
            $firstHtml
        );

        $this->assertStringContainsString(
            'SECOND-SUPPLIER',
            $secondHtml
        );

        $this->assertStringNotContainsString(
            'FIRST-SUPPLIER',
            $secondHtml
        );
    }
}
