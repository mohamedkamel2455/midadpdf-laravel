@php
    $language = $language ?? 'en';
    $isArabic = strtolower(explode('-', $language)[0]) === 'ar';
    $direction = $direction ?? ($isArabic ? 'rtl' : 'ltr');

    $company = $company ?? [];
    $letter = $letter ?? [];
    $recipient = $recipient ?? [];

    $labels = $isArabic ? [
        'title' => 'خطاب رسمي',
        'number' => 'رقم الخطاب',
        'date' => 'التاريخ',
        'reference' => 'المرجع',
        'recipient' => 'المرسل إليه',
        'organization' => 'الجهة',
        'name' => 'الاسم',
        'position' => 'المسمى الوظيفي',
        'address' => 'العنوان',
        'subject' => 'الموضوع',
    ] : [
        'title' => 'Official Letter',
        'number' => 'Letter Number',
        'date' => 'Date',
        'reference' => 'Reference',
        'recipient' => 'Recipient',
        'organization' => 'Organization',
        'name' => 'Name',
        'position' => 'Position',
        'address' => 'Address',
        'subject' => 'Subject',
    ];

    $title = $title ?? $labels['title'];

    $documentMeta = [];

    foreach (['number', 'date', 'reference'] as $key) {
        if (isset($letter[$key]) && $letter[$key] !== '') {
            $documentMeta[$labels[$key]] = $letter[$key];
        }
    }

    $recipientFields = [];

    foreach (['organization', 'name', 'position', 'address'] as $key) {
        if (isset($recipient[$key]) && $recipient[$key] !== '') {
            $recipientFields[$labels[$key]] = $recipient[$key];
        }
    }

    $paragraphs = $letter['paragraphs'] ?? [];

    if (!is_array($paragraphs)) {
        $paragraphs = [$paragraphs];
    }
@endphp

@extends('midadpdf::layouts.document')

@section('document')

    @include('midadpdf::components.header', [
        'company' => $company,
        'documentTitle' => $title,
        'documentMeta' => $documentMeta,
    ])

    @if(!empty($recipientFields))
        <section class="md-section">
            @include('midadpdf::components.information', [
                'heading' => $labels['recipient'],
                'fields' => $recipientFields,
            ])
        </section>
    @endif

    @if(!empty($letter['subject']))
        <section class="md-section md-keep-together">
            <h3>{{ $labels['subject'] }}</h3>
            <p>{{ $letter['subject'] }}</p>
        </section>
    @endif

    @if(!empty($letter['greeting']))
        <section class="md-section">
            <p>{{ $letter['greeting'] }}</p>
        </section>
    @endif

    @if(!empty($paragraphs))
        <section class="md-section md-letter-body">
            @foreach($paragraphs as $paragraph)
                @if(is_scalar($paragraph) && trim((string) $paragraph) !== '')
                    <p>{{ $paragraph }}</p>
                @endif
            @endforeach
        </section>
    @endif

    @if(!empty($letter['closing']))
        <section class="md-section md-keep-together">
            <p>{{ $letter['closing'] }}</p>
        </section>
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
