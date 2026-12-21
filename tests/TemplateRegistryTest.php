<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use PHPUnit\Framework\TestCase;
use InvalidArgumentException;
use MidadPDF\Services\TemplateRegistry;
use MidadPDF\Exceptions\TemplateNotFoundException;

class TemplateRegistryTest extends TestCase
{
    public function test_blank_template_registered(): void
    {
        $registry = new TemplateRegistry();

        $this->assertTrue(
            $registry->has('blank')
        );

        $this->assertSame(
            'midadpdf::templates.blank',
            $registry->view('blank')
        );
    }

    public function test_template_metadata(): void
    {
        $registry = new TemplateRegistry();

        $template = $registry->get('blank');

        $this->assertSame('blank', $template['id']);

        $this->assertSame(
            'Blank Document',
            $template['name']
        );

        $this->assertSame(
            'general',
            $template['category']
        );
    }

    public function test_custom_template_registration(): void
    {
        $registry = new TemplateRegistry();

        $registry->register(
            'custom-report',
            'pdf.reports.custom',
            [
                'name' => 'Custom Report',
                'category' => 'reports',
            ]
        );

        $this->assertTrue(
            $registry->has('custom-report')
        );

        $this->assertSame(
            'pdf.reports.custom',
            $registry->view('custom-report')
        );

        $this->assertSame(
            'reports',
            $registry->get('custom-report')['category']
        );
    }

    public function test_list_registered_templates(): void
    {
        $registry = new TemplateRegistry();

        $originalTemplates = $registry->all();

        $originalIds = array_column(
            $originalTemplates,
            'id'
        );

        $customId = 'custom-list-test';

        $this->assertContains(
            'blank',
            $originalIds
        );

        $this->assertFalse(
            $registry->has($customId)
        );

        $registry->register(
            $customId,
            'pdf.report'
        );

        $templates = $registry->all();

        $this->assertCount(
            count($originalTemplates) + 1,
            $templates
        );

        $this->assertSame(
            array_merge(
                $originalIds,
                [$customId]
            ),
            array_column($templates, 'id')
        );

        $this->assertSame(
            $originalTemplates,
            array_slice(
                $templates,
                0,
                count($originalTemplates)
            )
        );

        $this->assertSame(
            'pdf.report',
            $registry->view($customId)
        );
    }

    public function test_unknown_template(): void
    {
        $registry = new TemplateRegistry();

        $this->assertFalse(
            $registry->has('unknown')
        );
    }

    public function test_unknown_template_throws_exception(): void
    {
        $registry = new TemplateRegistry();

        $this->expectException(
            TemplateNotFoundException::class
        );

        $registry->get('unknown');
    }

    public function test_duplicate_registration_rejected(): void
    {
        $registry = new TemplateRegistry();

        $this->expectException(
            InvalidArgumentException::class
        );

        $registry->register(
            'blank',
            'custom.blank'
        );
    }

    public function test_invalid_template_names(): void
    {
        $registry = new TemplateRegistry();

        foreach ([
            '',
            '../invoice',
            'folder/invoice',
            'invoice.php',
            'Invoice',
            'invoice name',
            '<script>',
            str_repeat('a', 65),
        ] as $name) {
            try {
                $registry->register(
                    $name,
                    'pdf.invoice'
                );

                $this->fail(
                    'Invalid template name accepted'
                );
            } catch (InvalidArgumentException $e) {
                $this->assertSame(
                    'Invalid template name.',
                    $e->getMessage()
                );
            }
        }
    }

    public function test_invalid_view_names(): void
    {
        $registry = new TemplateRegistry();

        foreach ([
            '',
            '../invoice',
            '/tmp/invoice',
            'folder/invoice',
            'https://example.com',
            'pdf..invoice',
        ] as $view) {
            try {
                $registry->register(
                    'invoice',
                    $view
                );

                $this->fail(
                    'Invalid template view accepted'
                );
            } catch (InvalidArgumentException $e) {
                $this->assertSame(
                    'Invalid template view.',
                    $e->getMessage()
                );
            }
        }
    }

    public function test_namespaced_custom_view(): void
    {
        $registry = new TemplateRegistry();

        $registry->register(
            'custom',
            'custom-package::documents.invoice'
        );

        $this->assertSame(
            'custom-package::documents.invoice',
            $registry->view('custom')
        );
    }

    public function test_registry_instances_are_independent(): void
    {
        $first = new TemplateRegistry();
        $second = new TemplateRegistry();

        $first->register(
            'custom',
            'pdf.custom'
        );

        $this->assertTrue(
            $first->has('custom')
        );

        $this->assertFalse(
            $second->has('custom')
        );
    }
}
