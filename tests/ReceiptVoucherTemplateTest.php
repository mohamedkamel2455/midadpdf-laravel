<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\PendingPdf;
use MidadPDF\MidadPDFServiceProvider;

class ReceiptVoucherTemplateTest extends TestCase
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
            ],
            'payer' => [
                'name' => $ar ? 'أحمد محمد' : 'Ahmed Mohamed',
                'address' => $ar ? 'جدة' : 'Jeddah',
                'phone' => '0501234567',
            ],
            'receipt_voucher' => [
                'number' => 'RV-2026-001',
                'date' => '2026-12-21',
                'currency' => 'SAR',
            ],
            'payment' => [
                'amount' => '1500.00',
                'amount_in_words' => $ar
                    ? 'ألف وخمسمائة ريال سعودي'
                    : 'One Thousand Five Hundred Saudi Riyals',
                'method' => $ar ? 'تحويل بنكي' : 'Bank Transfer',
                'reference' => 'TRX-12345',
                'bank' => $ar ? 'البنك الأهلي' : 'National Bank',
                'description' => $ar
                    ? 'دفعة مستلمة'
                    : 'Payment received',
            ],
            'notes' => $ar ? 'ملاحظات السند' : 'Voucher notes',
            'signatures' => [
                [
                    'label' => $ar ? 'المستلم' : 'Received By',
                    'name' => 'Midad',
                ],
            ],
            'footerLines' => ['Generated using MidadPDF'],
        ];
    }

    private function html(array $data = []): string
    {
        return $this->app['view']->make(
            'midadpdf::templates.receipt_voucher',
            $data
        )->render();
    }

    public function test_template_registered(): void
    {
        $this->assertTrue(PDF::hasTemplate('receipt_voucher'));
        $this->assertSame(
            'financial',
            PDF::templateInfo('receipt_voucher')['category']
        );
    }

    public function test_returns_pending_pdf(): void
    {
        $this->assertInstanceOf(
            PendingPdf::class,
            PDF::template('receipt_voucher', $this->data())
        );
    }

    public function test_english_content(): void
    {
        $html = $this->html($this->data());

        foreach ([
            'lang="en"',
            'dir="ltr"',
            'Receipt Voucher',
            'Payer Details',
            'Payment Details',
            'Ahmed Mohamed',
            'RV-2026-001',
            '1500.00 SAR',
            'Bank Transfer',
            'TRX-12345',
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
            'سند قبض',
            'بيانات الدافع',
            'تفاصيل الدفع',
            'أحمد محمد',
            'ألف وخمسمائة ريال سعودي',
            '1500.00 SAR',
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

    public function test_amount_in_words(): void
    {
        $this->assertStringContainsString(
            'One Thousand Five Hundred Saudi Riyals',
            $this->html($this->data())
        );
    }

    public function test_payment_reference_and_bank(): void
    {
        $html = $this->html($this->data());

        $this->assertStringContainsString('TRX-12345', $html);
        $this->assertStringContainsString('National Bank', $html);
    }

    public function test_optional_fields_can_be_omitted(): void
    {
        $data = $this->data();

        unset(
            $data['payment']['reference'],
            $data['payment']['bank'],
            $data['payment']['amount_in_words'],
            $data['notes'],
            $data['signatures'],
            $data['footerLines']
        );

        $html = $this->html($data);

        $this->assertStringContainsString('Receipt Voucher', $html);
        $this->assertStringNotContainsString('TRX-12345', $html);
        $this->assertStringNotContainsString(
            'Amount in Words',
            $html
        );
    }

    public function test_empty_data_renders(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('Receipt Voucher', $html);
    }

    public function test_html_escaping(): void
    {
        $data = $this->data();
        $data['payer']['name'] = '<script>alert(1)</script>';

        $html = $this->html($data);

        $this->assertStringNotContainsString(
            '<script>alert(1)</script>',
            $html
        );

        $this->assertStringContainsString(
            '&lt;script&gt;',
            $html
        );
    }

    public function test_notes_and_description(): void
    {
        $html = $this->html($this->data());

        $this->assertStringContainsString('Voucher notes', $html);
        $this->assertStringContainsString('Payment received', $html);
    }

    public function test_signatures_and_footer(): void
    {
        $html = $this->html($this->data());

        $this->assertStringContainsString('Received By', $html);
        $this->assertStringContainsString(
            'Generated using MidadPDF',
            $html
        );
    }

    public function test_theme_customization(): void
    {
        $data = $this->data();
        $data['theme'] = ['primary' => '#166534'];

        $this->assertStringContainsString(
            '--md-primary: #166534',
            $this->html($data)
        );
    }
}
