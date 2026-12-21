<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Illuminate\Support\Facades\Blade;

class TemplateComponentsTest extends TestCase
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

    private function renderComponent(
        string $name,
        array $data = []
    ): string {
        return $this->app['view']->make(
            'midadpdf::components.' . $name,
            $data
        )->render();
    }

    public function test_all_components_available(): void
    {
        foreach ([
            'branding', 'header', 'information',
            'table', 'summary', 'signatures', 'footer'
        ] as $name) {
            $this->assertTrue(
                $this->app['view']->exists(
                    'midadpdf::components.' . $name
                )
            );
        }
    }

    public function test_company_branding(): void
    {
        $html = $this->renderComponent('branding', [
            'company' => [
                'name' => 'Example Company',
                'email' => 'info@example.com',
            ],
        ]);

        $this->assertStringContainsString(
            'Example Company', $html
        );

        $this->assertStringContainsString(
            'info@example.com', $html
        );
    }

    public function test_optional_logo(): void
    {
        $html = $this->renderComponent('branding', [
            'company' => ['name' => 'Company'],
        ]);

        $this->assertStringNotContainsString(
            '<img', $html
        );

        $html = $this->renderComponent('branding', [
            'company' => [
                'name' => 'Company',
                'logo' => 'midad://asset/logo',
            ],
        ]);

        $this->assertStringContainsString(
            'midad://asset/logo', $html
        );
    }

    public function test_document_header(): void
    {
        $html = $this->renderComponent('header', [
            'company' => ['name' => 'Company'],
            'documentTitle' => 'Invoice',
            'documentMeta' => [
                'Number' => 'INV-001',
            ],
        ]);

        $this->assertStringContainsString(
            'Invoice', $html
        );

        $this->assertStringContainsString(
            'INV-001', $html
        );
    }

    public function test_information_block(): void
    {
        $html = $this->renderComponent('information', [
            'heading' => 'Customer',
            'fields' => [
                'Name' => 'Example Customer',
                'City' => 'Riyadh',
            ],
        ]);

        $this->assertStringContainsString(
            'Example Customer', $html
        );

        $this->assertStringContainsString(
            'Riyadh', $html
        );
    }

    public function test_data_table(): void
    {
        $html = $this->renderComponent('table', [
            'columns' => [
                [
                    'key' => 'name',
                    'label' => 'Description',
                ],
                [
                    'key' => 'total',
                    'label' => 'Total',
                    'numeric' => true,
                ],
            ],
            'rows' => [
                [
                    'name' => 'Consulting',
                    'total' => '1,000.00',
                ],
            ],
        ]);

        foreach ([
            '<thead>',
            'Consulting',
            '1,000.00',
            'md-number'
        ] as $value) {
            $this->assertStringContainsString(
                $value, $html
            );
        }
    }

    public function test_summary_block(): void
    {
        $html = $this->renderComponent('summary', [
            'totals' => [
                [
                    'label' => 'Grand Total',
                    'value' => '1,150.00',
                    'highlight' => true,
                ],
            ],
        ]);

        $this->assertStringContainsString(
            'md-summary-final', $html
        );

        $this->assertStringContainsString(
            '1,150.00', $html
        );
    }

    public function test_signatures(): void
    {
        $html = $this->renderComponent('signatures', [
            'signatures' => [
                ['label' => 'Prepared by'],
                ['label' => 'Approved by'],
            ],
        ]);

        $this->assertStringContainsString(
            'Prepared by', $html
        );

        $this->assertStringContainsString(
            'Approved by', $html
        );
    }

    public function test_document_footer(): void
    {
        $html = $this->renderComponent('footer', [
            'footerLines' => [
                'Company information',
                'Thank you',
            ],
        ]);

        $this->assertStringContainsString(
            'Company information', $html
        );

        $this->assertStringContainsString(
            'Thank you', $html
        );
    }

    public function test_component_data_escaped(): void
    {
        $payload = '<script>alert(1)</script>';

        $html = $this->renderComponent('information', [
            'heading' => $payload,
            'fields' => ['Name' => $payload],
        ]);

        $this->assertStringNotContainsString(
            $payload, $html
        );

        $this->assertStringContainsString(
            '&lt;script&gt;', $html
        );
    }

    public function test_empty_optional_data(): void
    {
        foreach ([
            'branding', 'header', 'information',
            'table', 'summary', 'signatures', 'footer'
        ] as $name) {
            $this->assertIsString(
                $this->renderComponent($name)
            );
        }
    }

    public function test_complete_english_document(): void
    {
        $this->renderDocument('en');
    }

    public function test_complete_arabic_document(): void
    {
        $this->renderDocument('ar');
    }

    private function renderDocument(
        string $language
    ): void {
        $ar = $language === 'ar';

        $blade = <<<'BLADE'
@extends('midadpdf::layouts.document')

@section('document')
    @include('midadpdf::components.header')

    <div class="md-grid md-section">
        @include('midadpdf::components.information', [
            'heading' => $customerTitle,
            'fields' => $customerFields
        ])

        @include('midadpdf::components.information', [
            'heading' => $detailsTitle,
            'fields' => $documentMeta
        ])
    </div>

    @include('midadpdf::components.table')
    @include('midadpdf::components.summary')
    @include('midadpdf::components.signatures')
    @include('midadpdf::components.footer')
@endsection
BLADE;

        $html = Blade::render($blade, [
            'language' => $language,
            'direction' => $ar ? 'rtl' : 'ltr',
            'title' => 'MidadPDF Components',

            'company' => [
                'name' => $ar
                    ? 'شركة مداد التجريبية'
                    : 'Midad Demo Company',

                'email' => 'info@example.com',
            ],

            'documentTitle' => $ar
                ? 'مستند تجريبي'
                : 'Sample Document',

            'documentMeta' => [
                ($ar ? 'الرقم' : 'Number') => '001',
            ],

            'customerTitle' => $ar
                ? 'بيانات العميل'
                : 'Customer Information',

            'detailsTitle' => $ar
                ? 'بيانات المستند'
                : 'Document Details',

            'customerFields' => [
                ($ar ? 'الاسم' : 'Name') =>
                    $ar ? 'عميل تجريبي' : 'Demo Customer',
            ],

            'columns' => [
                [
                    'key' => 'description',
                    'label' => $ar ? 'البيان' : 'Description',
                ],
                [
                    'key' => 'amount',
                    'label' => $ar ? 'المبلغ' : 'Amount',
                    'numeric' => true,
                ],
            ],

            'rows' => [
                [
                    'description' => $ar
                        ? 'خدمات استشارية'
                        : 'Consulting Services',

                    'amount' => '1,000.00',
                ],
            ],

            'totals' => [
                [
                    'label' => $ar ? 'الإجمالي' : 'Total',
                    'value' => '1,000.00',
                    'highlight' => true,
                ],
            ],

            'signatures' => [
                ['label' => $ar ? 'إعداد' : 'Prepared by'],
                ['label' => $ar ? 'اعتماد' : 'Approved by'],
            ],

            'footerLines' => [
                $ar
                    ? 'تم إنشاء المستند بواسطة مداد'
                    : 'Generated using MidadPDF',
            ],
        ]);

        foreach ([
            'md-document-header',
            'md-branding',
            'md-information',
            'md-table',
            'md-summary',
            'md-signatures',
            'md-document-footer',
        ] as $class) {
            $this->assertStringContainsString(
                $class, $html
            );
        }

        $this->assertStringContainsString(
            $ar ? 'dir="rtl"' : 'dir="ltr"',
            $html
        );

        $bytes = PDF::loadHTML($html)
            ->language($language)
            ->direction($ar ? 'rtl' : 'ltr')
            ->format('A4')
            ->output();

        $this->assertStringStartsWith(
            '%PDF-', $bytes
        );

        $this->assertStringEndsWith(
            '%%EOF', rtrim($bytes)
        );

        $this->assertGreaterThan(
            1000, strlen($bytes)
        );

        $directory = getenv(
            'MIDADPDF_COMPONENT_FIXTURES'
        );

        if ($directory !== false) {
            file_put_contents(
                $directory . '/components-' . $language . '.pdf',
                $bytes
            );

            file_put_contents(
                $directory . '/components-' . $language . '.html',
                $html
            );
        }
    }
}
