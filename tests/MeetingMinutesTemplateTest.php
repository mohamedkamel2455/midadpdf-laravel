<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\MidadPDFServiceProvider;
use MidadPDF\Services\TemplateRegistry;

class MeetingMinutesTemplateTest extends TestCase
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

    private function renderMinutes(array $data = []): string
    {
        return $this->app['view']->make(
            'midadpdf::templates.meeting_minutes',
            $data
        )->render();
    }

    public function test_template_is_registered(): void
    {
        $registry = $this->app->make(TemplateRegistry::class);

        $this->assertTrue($registry->has('meeting_minutes'));
    }

    public function test_template_view_exists(): void
    {
        $this->assertTrue(
            $this->app['view']->exists(
                'midadpdf::templates.meeting_minutes'
            )
        );
    }

    public function test_english_default(): void
    {
        $html = $this->renderMinutes();

        $this->assertStringContainsString('lang="en"', $html);
        $this->assertStringContainsString('dir="ltr"', $html);
        $this->assertStringContainsString('Meeting Minutes', $html);
    }

    public function test_arabic_direction(): void
    {
        $html = $this->renderMinutes([
            'language' => 'ar',
        ]);

        $this->assertStringContainsString('lang="ar"', $html);
        $this->assertStringContainsString('dir="rtl"', $html);
        $this->assertStringContainsString('محضر اجتماع', $html);
    }

    public function test_arabic_locale_variant(): void
    {
        $html = $this->renderMinutes([
            'language' => 'ar-SA',
        ]);

        $this->assertStringContainsString('dir="rtl"', $html);
        $this->assertStringContainsString('محضر اجتماع', $html);
    }

    public function test_meeting_header_and_metadata(): void
    {
        $html = $this->renderMinutes([
            'meeting' => [
                'title' => 'Project Steering Meeting',
                'number' => 'MTG-2026-001',
                'date' => '2026-12-21',
            ],
        ]);

        foreach ([
            'Project Steering Meeting',
            'MTG-2026-001',
            '2026-12-21',
        ] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
    }

    public function test_meeting_information(): void
    {
        $html = $this->renderMinutes([
            'meeting' => [
                'time' => '10:30 AM',
                'location' => 'Conference Room A',
                'chairperson' => 'Chairperson Alpha',
                'prepared_by' => 'Secretary Beta',
            ],
        ]);

        foreach ([
            '10:30 AM',
            'Conference Room A',
            'Chairperson Alpha',
            'Secretary Beta',
        ] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
    }

    public function test_attendees_and_absentees(): void
    {
        $html = $this->renderMinutes([
            'attendees' => ['Attendee Alpha', 'Attendee Beta'],
            'absentees' => ['Absentee Gamma'],
        ]);

        foreach ([
            'Attendees',
            'Attendee Alpha',
            'Attendee Beta',
            'Absentees',
            'Absentee Gamma',
        ] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
    }

    public function test_agenda_items(): void
    {
        $html = $this->renderMinutes([
            'agenda' => [
                'Budget review',
                'Schedule review',
            ],
        ]);

        $this->assertStringContainsString('Agenda', $html);
        $this->assertStringContainsString('Budget review', $html);
        $this->assertStringContainsString('Schedule review', $html);
    }

    public function test_structured_discussions(): void
    {
        $html = $this->renderMinutes([
            'discussions' => [
                [
                    'title' => 'Project Progress',
                    'description' => 'Milestones were reviewed.',
                ],
            ],
        ]);

        $this->assertStringContainsString('Discussions', $html);
        $this->assertStringContainsString('Project Progress', $html);
        $this->assertStringContainsString(
            'Milestones were reviewed.',
            $html
        );
    }

    public function test_decisions(): void
    {
        $html = $this->renderMinutes([
            'decisions' => [
                'Decision Alpha approved',
                'Decision Beta deferred',
            ],
        ]);

        $this->assertStringContainsString('Decisions', $html);
        $this->assertStringContainsString(
            'Decision Alpha approved',
            $html
        );
        $this->assertStringContainsString(
            'Decision Beta deferred',
            $html
        );
    }

    public function test_action_items_table(): void
    {
        $html = $this->renderMinutes([
            'action_items' => [
                [
                    'task' => 'Prepare milestone report',
                    'owner' => 'Owner Alpha',
                    'due_date' => '2027-01-05',
                    'status' => 'In Progress',
                ],
            ],
        ]);

        foreach ([
            'Action Items',
            'Prepare milestone report',
            'Owner Alpha',
            '2027-01-05',
            'In Progress',
        ] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }

        $this->assertStringContainsString(
            'class="md-table"',
            $html
        );
    }

    public function test_next_meeting(): void
    {
        $html = $this->renderMinutes([
            'next_meeting' => [
                'date' => '2027-01-10',
                'time' => '09:00 AM',
                'location' => 'Meeting Room B',
            ],
        ]);

        foreach ([
            'Next Meeting',
            '2027-01-10',
            '09:00 AM',
            'Meeting Room B',
        ] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
    }

    public function test_signatures_and_footer(): void
    {
        $html = $this->renderMinutes([
            'signatures' => [
                [
                    'label' => 'Meeting Chair',
                    'name' => 'Signer Alpha',
                ],
            ],
            'footerLines' => [
                'Confidential meeting record',
            ],
        ]);

        $this->assertStringContainsString(
            'Signer Alpha',
            $html
        );
        $this->assertStringContainsString(
            'Confidential meeting record',
            $html
        );
    }

    public function test_optional_sections_are_hidden(): void
    {
        $html = $this->renderMinutes();

        foreach ([
            '<h2>Attendees</h2>',
            '<h2>Absentees</h2>',
            '<h2>Agenda</h2>',
            '<h2>Discussions</h2>',
            '<h2>Decisions</h2>',
            '<h2>Action Items</h2>',
        ] as $unexpected) {
            $this->assertStringNotContainsString(
                $unexpected,
                $html
            );
        }
    }

    public function test_html_escaping(): void
    {
        $html = $this->renderMinutes([
            'agenda' => [
                '<script>alert("unsafe")</script>',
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
}
