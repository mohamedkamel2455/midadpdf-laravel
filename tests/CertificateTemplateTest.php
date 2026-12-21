<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\MidadPDFServiceProvider;
use MidadPDF\Services\TemplateRegistry;

class CertificateTemplateTest extends TestCase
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

    private function renderCertificate(array $data = []): string
    {
        return $this->app['view']->make(
            'midadpdf::templates.certificate',
            $data
        )->render();
    }

    public function test_template_is_registered(): void
    {
        $registry = $this->app->make(TemplateRegistry::class);

        $this->assertTrue($registry->has('certificate'));
    }

    public function test_template_view_exists(): void
    {
        $this->assertTrue(
            $this->app['view']->exists(
                'midadpdf::templates.certificate'
            )
        );
    }

    public function test_english_default(): void
    {
        $html = $this->renderCertificate();

        $this->assertStringContainsString('lang="en"', $html);
        $this->assertStringContainsString('dir="ltr"', $html);
        $this->assertStringContainsString(
            'Certificate of Appreciation',
            $html
        );
    }

    public function test_arabic_direction(): void
    {
        $html = $this->renderCertificate([
            'language' => 'ar',
        ]);

        $this->assertStringContainsString('lang="ar"', $html);
        $this->assertStringContainsString('dir="rtl"', $html);
        $this->assertStringContainsString('شهادة تقدير', $html);
    }

    public function test_arabic_locale_variant(): void
    {
        $html = $this->renderCertificate([
            'language' => 'ar-SA',
        ]);

        $this->assertStringContainsString('dir="rtl"', $html);
        $this->assertStringContainsString('شهادة تقدير', $html);
    }

    public function test_custom_certificate_title(): void
    {
        $html = $this->renderCertificate([
            'certificate' => [
                'title' => 'Certificate of Achievement',
            ],
        ]);

        $this->assertStringContainsString(
            'Certificate of Achievement',
            $html
        );
    }

    public function test_explicit_title_override(): void
    {
        $html = $this->renderCertificate([
            'title' => 'Special Recognition Award',
            'certificate' => [
                'title' => 'Certificate of Achievement',
            ],
        ]);

        $this->assertStringContainsString(
            'Special Recognition Award',
            $html
        );
    }

    public function test_recipient_name(): void
    {
        $html = $this->renderCertificate([
            'recipient' => [
                'name' => 'Recipient Alpha',
            ],
        ]);

        $this->assertStringContainsString(
            'Recipient Alpha',
            $html
        );
        $this->assertStringContainsString(
            'This certificate is awarded to',
            $html
        );
    }

    public function test_recipient_name_fallback(): void
    {
        $html = $this->renderCertificate([
            'certificate' => [
                'recipient_name' => 'Recipient Beta',
            ],
        ]);

        $this->assertStringContainsString(
            'Recipient Beta',
            $html
        );
    }

    public function test_certificate_body(): void
    {
        $html = $this->renderCertificate([
            'certificate' => [
                'body' => 'For outstanding professional performance.',
            ],
        ]);

        $this->assertStringContainsString(
            'For outstanding professional performance.',
            $html
        );
    }

    public function test_certificate_description_fallback(): void
    {
        $html = $this->renderCertificate([
            'certificate' => [
                'description' => 'For successful completion.',
            ],
        ]);

        $this->assertStringContainsString(
            'For successful completion.',
            $html
        );
    }

    public function test_achievement(): void
    {
        $html = $this->renderCertificate([
            'certificate' => [
                'achievement' => 'Excellent project delivery',
            ],
        ]);

        $this->assertStringContainsString(
            'In recognition of',
            $html
        );
        $this->assertStringContainsString(
            'Excellent project delivery',
            $html
        );
    }

    public function test_certificate_metadata(): void
    {
        $html = $this->renderCertificate([
            'certificate' => [
                'number' => 'CERT-2026-001',
                'date' => '2026-12-21',
            ],
        ]);

        $this->assertStringContainsString(
            'CERT-2026-001',
            $html
        );
        $this->assertStringContainsString(
            '2026-12-21',
            $html
        );
    }

    public function test_company_and_issuer(): void
    {
        $html = $this->renderCertificate([
            'company' => [
                'name' => 'Midad Company',
            ],
        ]);

        $this->assertStringContainsString(
            'Midad Company',
            $html
        );
        $this->assertStringContainsString(
            'Issued By',
            $html
        );
    }

    public function test_explicit_issuer(): void
    {
        $html = $this->renderCertificate([
            'certificate' => [
                'issuer' => 'Professional Training Center',
            ],
        ]);

        $this->assertStringContainsString(
            'Professional Training Center',
            $html
        );
    }

    public function test_verification_code(): void
    {
        $html = $this->renderCertificate([
            'certificate' => [
                'verification_code' => 'VERIFY-ABC-123',
            ],
        ]);

        $this->assertStringContainsString(
            'Verification Code',
            $html
        );
        $this->assertStringContainsString(
            'VERIFY-ABC-123',
            $html
        );
    }

    public function test_signatures(): void
    {
        $html = $this->renderCertificate([
            'signatures' => [
                [
                    'label' => 'Authorized Signatory',
                    'name' => 'Signer Alpha',
                ],
            ],
        ]);

        $this->assertStringContainsString(
            'Authorized Signatory',
            $html
        );
        $this->assertStringContainsString(
            'Signer Alpha',
            $html
        );
    }

    public function test_optional_seal(): void
    {
        $html = $this->renderCertificate([
            'certificate' => [
                'seal' => 'data:image/png;base64,AAAA',
            ],
        ]);

        $this->assertStringContainsString(
            'md-certificate-seal',
            $html
        );
        $this->assertStringContainsString(
            'data:image/png;base64,AAAA',
            $html
        );
    }

    public function test_footer(): void
    {
        $html = $this->renderCertificate([
            'footerLines' => [
                'Official certificate record',
            ],
        ]);

        $this->assertStringContainsString(
            'Official certificate record',
            $html
        );
    }

    public function test_optional_content_hidden(): void
    {
        $html = $this->renderCertificate();

        $this->assertStringNotContainsString(
            '<div class="md-certificate-recipient">',
            $html
        );

        $this->assertStringNotContainsString(
            '<div class="md-certificate-verification">',
            $html
        );

        $this->assertStringNotContainsString(
            '<img',
            $html
        );
    }

    public function test_html_escaping(): void
    {
        $html = $this->renderCertificate([
            'recipient' => [
                'name' => '<script>alert("unsafe")</script>',
            ],
        ]);

        $this->assertStringNotContainsString(
            '<script>alert("unsafe")</script>',
            $html
        );

        $this->assertStringContainsString(
            '&lt;script&gt;',
            $html
        );
    }

    public function test_theme_primary_color(): void
    {
        $html = $this->renderCertificate([
            'theme' => [
                'primary' => '#166534',
            ],
        ]);

        $this->assertStringContainsString(
            '--md-primary: #166534',
            $html
        );
    }
}
