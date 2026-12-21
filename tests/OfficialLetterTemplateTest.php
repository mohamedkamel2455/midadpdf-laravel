<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\PendingPdf;
use MidadPDF\MidadPDFServiceProvider;

class OfficialLetterTemplateTest extends TestCase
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
            'recipient' => [
                'organization' => $ar ? 'شركة المثال' : 'Example Company',
                'name' => $ar ? 'أحمد محمد' : 'Ahmed Mohamed',
                'position' => $ar ? 'المدير العام' : 'General Manager',
                'address' => $ar ? 'جدة' : 'Jeddah',
            ],
            'letter' => [
                'number' => 'LTR-2026-001',
                'date' => '2026-12-21',
                'reference' => 'REF-12345',
                'subject' => $ar ? 'طلب تعاون' : 'Cooperation Request',
                'greeting' => $ar ? 'السلام عليكم ورحمة الله وبركاته' : 'Dear Sir or Madam,',
                'paragraphs' => $ar
                    ? [
                        'يسعدنا التواصل معكم.',
                        'نتطلع إلى التعاون المشترك.',
                    ]
                    : [
                        'We are pleased to contact you.',
                        'We look forward to future cooperation.',
                    ],
                'closing' => $ar ? 'وتفضلوا بقبول فائق الاحترام' : 'Sincerely,',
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

    private function html(array $data = []): string
    {
        return $this->app['view']->make(
            'midadpdf::templates.official_letter',
            $data
        )->render();
    }

    public function test_template_registered(): void
    {
        $this->assertTrue(PDF::hasTemplate('official_letter'));
        $this->assertSame(
            'business',
            PDF::templateInfo('official_letter')['category']
        );
    }

    public function test_returns_pending_pdf(): void
    {
        $this->assertInstanceOf(
            PendingPdf::class,
            PDF::template('official_letter', $this->data())
        );
    }

    public function test_english_content(): void
    {
        $html = $this->html($this->data());

        foreach ([
            'lang="en"',
            'dir="ltr"',
            'Official Letter',
            'Recipient',
            'Example Company',
            'Ahmed Mohamed',
            'LTR-2026-001',
            'Cooperation Request',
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
            'خطاب رسمي',
            'المرسل إليه',
            'شركة المثال',
            'أحمد محمد',
            'طلب تعاون',
            'السلام عليكم ورحمة الله وبركاته',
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

    public function test_multiple_paragraphs(): void
    {
        $html = $this->html($this->data());

        $this->assertStringContainsString(
            'We are pleased to contact you.',
            $html
        );

        $this->assertStringContainsString(
            'We look forward to future cooperation.',
            $html
        );
    }

    public function test_single_string_paragraph(): void
    {
        $data = $this->data();
        $data['letter']['paragraphs'] = 'Single paragraph content.';

        $this->assertStringContainsString(
            'Single paragraph content.',
            $this->html($data)
        );
    }

    public function test_empty_data_renders(): void
    {
        $this->assertStringContainsString(
            'Official Letter',
            $this->html()
        );
    }

    public function test_optional_fields_can_be_omitted(): void
    {
        $data = $this->data();

        unset(
            $data['recipient'],
            $data['letter']['subject'],
            $data['letter']['greeting'],
            $data['letter']['closing'],
            $data['signatures'],
            $data['footerLines']
        );

        $html = $this->html($data);

        $this->assertStringContainsString('Official Letter', $html);
        $this->assertStringNotContainsString('Cooperation Request', $html);
    }

    public function test_html_escaping(): void
    {
        $data = $this->data();
        $data['letter']['paragraphs'] = [
            '<script>alert(1)</script>',
        ];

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

    public function test_subject_and_reference(): void
    {
        $html = $this->html($this->data());

        $this->assertStringContainsString('Cooperation Request', $html);
        $this->assertStringContainsString('REF-12345', $html);
    }

    public function test_greeting_and_closing(): void
    {
        $html = $this->html($this->data());

        $this->assertStringContainsString('Dear Sir or Madam,', $html);
        $this->assertStringContainsString('Sincerely,', $html);
    }

    public function test_signatures_and_footer(): void
    {
        $html = $this->html($this->data());

        $this->assertStringContainsString('Manager', $html);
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
