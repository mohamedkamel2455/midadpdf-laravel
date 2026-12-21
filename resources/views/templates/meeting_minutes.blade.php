@php
    $language = $language ?? 'en';
    $isArabic = strtolower(explode('-', $language)[0]) === 'ar';
    $direction = $direction ?? ($isArabic ? 'rtl' : 'ltr');

    $company = $company ?? [];
    $meeting = $meeting ?? [];

    $attendees = $attendees ?? [];
    $absentees = $absentees ?? [];
    $agenda = $agenda ?? [];
    $discussions = $discussions ?? [];
    $decisions = $decisions ?? [];
    $action_items = $action_items ?? [];
    $next_meeting = $next_meeting ?? [];

    $labels = $isArabic ? [
        'title' => 'محضر اجتماع',
        'number' => 'رقم الاجتماع',
        'date' => 'التاريخ',
        'time' => 'الوقت',
        'location' => 'الموقع',
        'chairperson' => 'رئيس الاجتماع',
        'prepared_by' => 'محرر المحضر',
        'details' => 'بيانات الاجتماع',
        'attendees' => 'الحاضرون',
        'absentees' => 'الغائبون',
        'agenda' => 'جدول الأعمال',
        'discussions' => 'المناقشات',
        'decisions' => 'القرارات',
        'action_items' => 'المهام التنفيذية',
        'task' => 'المهمة',
        'owner' => 'المسؤول',
        'due_date' => 'تاريخ الاستحقاق',
        'status' => 'الحالة',
        'next_meeting' => 'الاجتماع القادم',
    ] : [
        'title' => 'Meeting Minutes',
        'number' => 'Meeting Number',
        'date' => 'Date',
        'time' => 'Time',
        'location' => 'Location',
        'chairperson' => 'Chairperson',
        'prepared_by' => 'Prepared By',
        'details' => 'Meeting Details',
        'attendees' => 'Attendees',
        'absentees' => 'Absentees',
        'agenda' => 'Agenda',
        'discussions' => 'Discussions',
        'decisions' => 'Decisions',
        'action_items' => 'Action Items',
        'task' => 'Task',
        'owner' => 'Owner',
        'due_date' => 'Due Date',
        'status' => 'Status',
        'next_meeting' => 'Next Meeting',
    ];

    $title = $title ?? $meeting['title'] ?? $labels['title'];

    $documentMeta = [];
    foreach (['number', 'date'] as $key) {
        if (isset($meeting[$key]) && is_scalar($meeting[$key]) && (string) $meeting[$key] !== '') {
            $documentMeta[$labels[$key]] = $meeting[$key];
        }
    }

    $meetingFields = [];
    foreach (['time', 'location', 'chairperson', 'prepared_by'] as $key) {
        if (isset($meeting[$key]) && is_scalar($meeting[$key]) && (string) $meeting[$key] !== '') {
            $meetingFields[$labels[$key]] = $meeting[$key];
        }
    }

    $normalizeItems = static function ($value): array {
        if (is_scalar($value)) {
            return trim((string) $value) !== '' ? [$value] : [];
        }
        return is_array($value) ? $value : [];
    };

    $actionColumns = [
        ['key' => 'task', 'label' => $labels['task']],
        ['key' => 'owner', 'label' => $labels['owner']],
        ['key' => 'due_date', 'label' => $labels['due_date']],
        ['key' => 'status', 'label' => $labels['status']],
    ];
@endphp

@extends('midadpdf::layouts.document')

@section('document')

    @include('midadpdf::components.header', [
        'company' => $company,
        'documentTitle' => $title,
        'documentMeta' => $documentMeta,
    ])

    @if(!empty($meetingFields))
        <section class="md-section">
            @include('midadpdf::components.information', [
                'heading' => $labels['details'],
                'fields' => $meetingFields,
            ])
        </section>
    @endif

    @foreach([
        'attendees' => $attendees,
        'absentees' => $absentees,
        'agenda' => $agenda,
        'discussions' => $discussions,
        'decisions' => $decisions,
    ] as $sectionKey => $items)
        @if(!empty($items))
            <section class="md-section">
                <h2>{{ $labels[$sectionKey] }}</h2>

                @foreach($normalizeItems($items) as $item)
                    @if(is_scalar($item) && trim((string) $item) !== '')
                        <p>{{ $item }}</p>
                    @elseif(is_array($item))
                        @if(!empty($item['title']) && is_scalar($item['title']))
                            <h3>{{ $item['title'] }}</h3>
                        @endif

                        @if(!empty($item['description']) && is_scalar($item['description']))
                            <p>{{ $item['description'] }}</p>
                        @endif
                    @endif
                @endforeach
            </section>
        @endif
    @endforeach

    @if(!empty($action_items))
        <section class="md-section">
            <h2>{{ $labels['action_items'] }}</h2>

            @include('midadpdf::components.table', [
                'columns' => $actionColumns,
                'rows' => $action_items,
            ])
        </section>
    @endif

    @if(!empty($next_meeting) && is_array($next_meeting))
        @php
            $nextMeetingFields = [];
            foreach (['date', 'time', 'location'] as $key) {
                if (isset($next_meeting[$key]) && is_scalar($next_meeting[$key]) && (string) $next_meeting[$key] !== '') {
                    $nextMeetingFields[$labels[$key]] = $next_meeting[$key];
                }
            }
        @endphp

        @if(!empty($nextMeetingFields))
            <section class="md-section">
                @include('midadpdf::components.information', [
                    'heading' => $labels['next_meeting'],
                    'fields' => $nextMeetingFields,
                ])
            </section>
        @endif
    @endif

    @if(!empty($signatures))
        @include('midadpdf::components.signatures', [
            'signatures' => $signatures,
        ])
    @endif

    @if(!empty($footerLines))
        @include('midadpdf::components.footer', [
            'footerLines' => $footerLines,
        ])
    @endif

@endsection
