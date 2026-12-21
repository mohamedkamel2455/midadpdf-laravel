@php
    $language = $language ?? 'en';
    $isArabic = strtolower(explode('-', $language)[0]) === 'ar';
    $direction = $direction ?? ($isArabic ? 'rtl' : 'ltr');

    $company = $company ?? [];
    $report = $report ?? [];
    $sections = $sections ?? [];

    $labels = $isArabic ? [
        'title' => 'تقرير إداري',
        'number' => 'رقم التقرير',
        'date' => 'التاريخ',
        'period' => 'الفترة',
        'department' => 'الإدارة',
        'prepared_by' => 'إعداد',
        'details' => 'بيانات التقرير',
        'executive_summary' => 'الملخص التنفيذي',
        'findings' => 'النتائج',
        'recommendations' => 'التوصيات',
        'conclusion' => 'الخاتمة',
    ] : [
        'title' => 'Business Report',
        'number' => 'Report Number',
        'date' => 'Date',
        'period' => 'Period',
        'department' => 'Department',
        'prepared_by' => 'Prepared By',
        'details' => 'Report Details',
        'executive_summary' => 'Executive Summary',
        'findings' => 'Findings',
        'recommendations' => 'Recommendations',
        'conclusion' => 'Conclusion',
    ];

    $title = $title ?? $report['title'] ?? $labels['title'];

    $documentMeta = [];
    foreach (['number', 'date'] as $key) {
        if (isset($report[$key]) && $report[$key] !== '') {
            $documentMeta[$labels[$key]] = $report[$key];
        }
    }

    $reportFields = [];
    foreach (['period', 'department', 'prepared_by'] as $key) {
        if (isset($report[$key]) && $report[$key] !== '') {
            $reportFields[$labels[$key]] = $report[$key];
        }
    }

    $normalizeParagraphs = static function ($value): array {
        if (is_scalar($value)) {
            return trim((string) $value) !== '' ? [$value] : [];
        }

        return is_array($value) ? $value : [];
    };
@endphp

@extends('midadpdf::layouts.document')

@section('document')

    @include('midadpdf::components.header', [
        'company' => $company,
        'documentTitle' => $title,
        'documentMeta' => $documentMeta,
    ])

    @if(!empty($reportFields))
        <section class="md-section">
            @include('midadpdf::components.information', [
                'heading' => $labels['details'],
                'fields' => $reportFields,
            ])
        </section>
    @endif

    @if(!empty($report['executive_summary']))
        <section class="md-section">
            <h2>{{ $labels['executive_summary'] }}</h2>
            @foreach($normalizeParagraphs($report['executive_summary']) as $paragraph)
                @if(is_scalar($paragraph) && trim((string) $paragraph) !== '')
                    <p>{{ $paragraph }}</p>
                @endif
            @endforeach
        </section>
    @endif

    @foreach($sections as $section)
        @if(is_array($section))
            <section class="md-section">
                @if(!empty($section['title']))
                    <h2>{{ $section['title'] }}</h2>
                @endif

                @foreach($normalizeParagraphs($section['paragraphs'] ?? []) as $paragraph)
                    @if(is_scalar($paragraph) && trim((string) $paragraph) !== '')
                        <p>{{ $paragraph }}</p>
                    @endif
                @endforeach

                @if(!empty($section['columns']) && !empty($section['rows']))
                    @include('midadpdf::components.table', [
                        'columns' => $section['columns'],
                        'rows' => $section['rows'],
                    ])
                @endif
            </section>
        @endif
    @endforeach

    @foreach(['findings', 'recommendations', 'conclusion'] as $key)
        @if(!empty($report[$key]))
            <section class="md-section">
                <h2>{{ $labels[$key] }}</h2>

                @foreach($normalizeParagraphs($report[$key]) as $paragraph)
                    @if(is_scalar($paragraph) && trim((string) $paragraph) !== '')
                        <p>{{ $paragraph }}</p>
                    @endif
                @endforeach
            </section>
        @endif
    @endforeach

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
