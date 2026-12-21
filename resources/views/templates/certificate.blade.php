@php
    $language = $language ?? 'en';
    $isArabic = strtolower(explode('-', $language)[0]) === 'ar';
    $direction = $direction ?? ($isArabic ? 'rtl' : 'ltr');

    $company = $company ?? [];
    $certificate = $certificate ?? [];
    $recipient = $recipient ?? [];

    $labels = $isArabic ? [
        'title' => 'شهادة تقدير',
        'number' => 'رقم الشهادة',
        'date' => 'تاريخ الإصدار',
        'recipient' => 'تُمنح هذه الشهادة إلى',
        'issuer' => 'الجهة المصدرة',
        'achievement' => 'وذلك تقديراً لـ',
        'verification' => 'رمز التحقق',
    ] : [
        'title' => 'Certificate of Appreciation',
        'number' => 'Certificate Number',
        'date' => 'Issue Date',
        'recipient' => 'This certificate is awarded to',
        'issuer' => 'Issued By',
        'achievement' => 'In recognition of',
        'verification' => 'Verification Code',
    ];

    $title = $title
        ?? $certificate['title']
        ?? $labels['title'];

    $recipientName = $recipient['name']
        ?? $certificate['recipient_name']
        ?? '';

    $certificateBody = $certificate['body']
        ?? $certificate['description']
        ?? '';

    $achievement = $certificate['achievement'] ?? '';

    $documentMeta = [];

    foreach (['number', 'date'] as $key) {
        if (
            isset($certificate[$key])
            && is_scalar($certificate[$key])
            && (string) $certificate[$key] !== ''
        ) {
            $documentMeta[$labels[$key]] = $certificate[$key];
        }
    }

    $issuer = $certificate['issuer']
        ?? ($company['name'] ?? '');

    $verificationCode = $certificate['verification_code'] ?? '';
@endphp

@extends('midadpdf::layouts.document')

@push('styles')
<style>
    .md-certificate {
        text-align: center;
        padding: 28px 20px;
        border: 2px solid var(--md-primary, #24364b);
        min-height: 420px;
        box-sizing: border-box;
    }

    .md-certificate-title {
        margin: 28px 0 32px;
        font-size: 28px;
        font-weight: 700;
        color: var(--md-primary, #24364b);
    }

    .md-certificate-intro {
        margin: 20px 0 12px;
        font-size: 15px;
    }

    .md-certificate-recipient {
        font-size: 26px;
        font-weight: 700;
        margin: 18px 0 24px;
        padding-bottom: 12px;
        border-bottom: 1px solid var(--md-primary, #24364b);
        overflow-wrap: anywhere;
    }

    .md-certificate-body {
        font-size: 16px;
        line-height: 2;
        margin: 24px auto;
        max-width: 90%;
        white-space: pre-line;
    }

    .md-certificate-achievement {
        font-size: 15px;
        line-height: 1.9;
        margin: 20px auto;
        max-width: 90%;
    }

    .md-certificate-issuer {
        margin-top: 30px;
        font-weight: 600;
    }

    .md-certificate-verification {
        margin-top: 20px;
        font-size: 11px;
        overflow-wrap: anywhere;
    }

    .md-certificate-seal {
        margin: 24px auto 8px;
        max-width: 110px;
        max-height: 110px;
        object-fit: contain;
    }

    .md-certificate .md-signatures {
        margin-top: 32px;
    }
</style>
@endpush

@section('document')

    <div class="md-certificate">

        @include('midadpdf::components.header', [
            'company' => $company,
            'documentTitle' => '',
            'documentMeta' => $documentMeta,
        ])

        <h1 class="md-certificate-title">{{ $title }}</h1>

        @if(is_scalar($recipientName) && trim((string) $recipientName) !== '')
            <p class="md-certificate-intro">
                {{ $labels['recipient'] }}
            </p>

            <div class="md-certificate-recipient">
                {{ $recipientName }}
            </div>
        @endif

        @if(is_scalar($certificateBody) && trim((string) $certificateBody) !== '')
            <div class="md-certificate-body">
                {{ $certificateBody }}
            </div>
        @endif

        @if(is_scalar($achievement) && trim((string) $achievement) !== '')
            <div class="md-certificate-achievement">
                <strong>{{ $labels['achievement'] }}</strong>
                {{ $achievement }}
            </div>
        @endif

        @if(is_scalar($issuer) && trim((string) $issuer) !== '')
            <div class="md-certificate-issuer">
                {{ $labels['issuer'] }}: {{ $issuer }}
            </div>
        @endif

        @if(!empty($certificate['seal']) && is_string($certificate['seal']))
            <img
                class="md-certificate-seal"
                src="{{ $certificate['seal'] }}"
                alt="{{ $isArabic ? 'ختم الجهة' : 'Organization Seal' }}"
            >
        @endif

        @if(!empty($signatures))
            @include('midadpdf::components.signatures', [
                'signatures' => $signatures,
            ])
        @endif

        @if(is_scalar($verificationCode) && trim((string) $verificationCode) !== '')
            <div class="md-certificate-verification">
                {{ $labels['verification'] }}: {{ $verificationCode }}
            </div>
        @endif

    </div>

    @if(!empty($footerLines))
        @include('midadpdf::components.footer', [
            'footerLines' => $footerLines,
        ])
    @endif

@endsection
