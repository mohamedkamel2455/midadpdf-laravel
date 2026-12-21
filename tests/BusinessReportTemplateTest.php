<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\PendingPdf;
use MidadPDF\MidadPDFServiceProvider;

class BusinessReportTemplateTest extends TestCase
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
            ],
            'report' => [
                'title' => $ar ? 'تقرير أداء المشاريع' : 'Project Performance Report',
                'number' => 'RPT-2026-001',
                'date' => '2026-12-21',
                'period' => 'Q4-2026',
                'department' => $ar ? 'إدارة المشاريع' : 'Projects Department',
                'prepared_by' => $ar ? 'أحمد محمد' : 'Ahmed Mohamed',
                'executive_summary' => $ar
                    ? 'ملخص أداء المشاريع خلال الفترة.'
                    : 'Summary of project performance.',
                'findings' => $ar
                    ? ['تحسن مستوى الإنجاز.', 'انخفاض التأخير.']
                    : ['Completion improved.', 'Delays decreased.'],
                'recommendations' => $ar
                    ? ['تعزيز المتابعة.', 'تحسين التخطيط.']
                    : ['Improve monitoring.', 'Improve planning.'],
                'conclusion' => $ar
                    ? 'تم تحقيق النتائج المستهدفة.'
                    : 'Target outcomes were achieved.',
            ],
            'sections' => [
                [
                    'title' => $ar ? 'مؤشرات الأداء' : 'Performance Indicators',
                    'paragraphs' => [
                        $ar ? 'تفاصيل المؤشرات.' : 'Indicator details.',
                    ],
                    'columns' => [
                        [
                            'key' => 'metric',
                            'label' => $ar ? 'المؤشر' : 'Metric',
                        ],
                        [
                            'key' => 'value',
                            'label' => $ar ? 'القيمة' : 'Value',
                            'numeric' => true,
                        ],
                    ],
                    'rows' => [
                        [
                            'metric' => $ar ? 'المشاريع المكتملة' : 'Completed Projects',
                            'value' => '12',
                        ],
                    ],
                ],
                [
                    'title' => $ar ? 'المخاطر' : 'Risks',
                    'paragraphs' => [
                        $ar ? 'مراجعة المخاطر الحالية.' : 'Current risk review.',
                    ],
                ],
            ],
            'signatures' => [
                [
                    'label' => $ar ? 'المدير' : 'Manager',
                    'name' => 'Midad',
                ],
            ],
            'footerLines' => ['Generated using MidadPDF'],
        ];
    }

    private function html(array $data): string
    {
        return $this->app['view']->make(
            'midadpdf::templates.business_report',
            $data
        )->render();
    }

    public function test_template_registered(): void
    {
        $this->assertTrue(PDF::hasTemplate('business_report'));

        $registry = $this->app->make(
            \MidadPDF\Services\TemplateRegistry::class
        );

        $template = $registry->get('business_report');

        $this->assertSame(
            'business',
            $template['category']
        );
    }

    public function test_returns_pending_pdf(): void
    {
        $this->assertInstanceOf(
            PendingPdf::class,
            PDF::template('business_report', $this->data())
        );
    }

    public function test_english_content(): void
    {
        $html = $this->html($this->data());

        foreach ([
            'lang="en"',
            'dir="ltr"',
            'Project Performance Report',
            'RPT-2026-001',
            'Projects Department',
            'Summary of project performance.',
            'Performance Indicators',
            'Completed Projects',
            'Improve monitoring.',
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
            'تقرير أداء المشاريع',
            'RPT-2026-001',
            'إدارة المشاريع',
            'ملخص أداء المشاريع',
            'مؤشرات الأداء',
            'المشاريع المكتملة',
            'تعزيز المتابعة',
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

    public function test_multiple_sections(): void
    {
        $html = $this->html($this->data());

        $this->assertStringContainsString('Performance Indicators', $html);
        $this->assertStringContainsString('Risks', $html);
        $this->assertStringContainsString('Current risk review.', $html);
    }

    public function test_table_columns_and_rows(): void
    {
        $html = $this->html($this->data());

        $this->assertStringContainsString('<table class="md-table">', $html);
        $this->assertStringContainsString('Metric', $html);
        $this->assertStringContainsString('Value', $html);
        $this->assertStringContainsString('Completed Projects', $html);
        $this->assertMatchesRegularExpression(
            '/<td\\s+class="md-number">\\s*12\\s*<\\/td>/',
            $html
        );
    }

    public function test_multiple_tables(): void
    {
        $data = $this->data();

        $data['sections'][] = [
            'title' => 'Financial Indicators',
            'columns' => [
                ['key' => 'name', 'label' => 'Name'],
            ],
            'rows' => [
                ['name' => 'Revenue'],
            ],
        ];

        $html = $this->html($data);

        $this->assertSame(
            2,
            substr_count($html, '<table class="md-table">')
        );

        $this->assertStringContainsString('Revenue', $html);
    }

    public function test_string_and_array_paragraphs(): void
    {
        $data = $this->data();

        $data['sections'][0]['paragraphs'] = 'Single paragraph';
        $data['sections'][1]['paragraphs'] = [
            'First paragraph',
            'Second paragraph',
        ];

        $html = $this->html($data);

        foreach ([
            'Single paragraph',
            'First paragraph',
            'Second paragraph',
        ] as $value) {
            $this->assertStringContainsString($value, $html);
        }
    }

    public function test_empty_data_renders(): void
    {
        $html = $this->html([]);

        $this->assertStringContainsString('Business Report', $html);
        $this->assertStringContainsString('<main', $html);
    }

    public function test_optional_fields_can_be_omitted(): void
    {
        $html = $this->html([
            'language' => 'en',
            'report' => ['title' => 'Minimal Report'],
        ]);

        $this->assertStringContainsString('Minimal Report', $html);
        $this->assertStringNotContainsString(
            'Executive Summary',
            $html
        );
    }

    public function test_html_escaping(): void
    {
        $data = $this->data();

        $data['sections'][0]['paragraphs'] = [
            '<script>alert("x")</script>',
        ];

        $html = $this->html($data);

        $this->assertStringNotContainsString(
            '<script>alert("x")</script>',
            $html
        );

        $this->assertStringContainsString(
            '&lt;script&gt;',
            $html
        );
    }

    public function test_signatures_and_footer(): void
    {
        $html = $this->html($this->data());

        $this->assertStringContainsString('md-signatures', $html);
        $this->assertStringContainsString('Generated using MidadPDF', $html);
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

    public function test_numeric_table_column(): void
    {
        $html = $this->html($this->data());

        $this->assertStringContainsString(
            'class="md-number"',
            $html
        );
    }
}
