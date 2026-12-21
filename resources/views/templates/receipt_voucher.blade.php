@php
    $language = $language ?? 'en';
    $isArabic = strtolower(explode('-', $language)[0]) === 'ar';
    $direction = $direction ?? ($isArabic ? 'rtl' : 'ltr');

    $company = $company ?? [];
    $payer = $payer ?? [];
    $receipt_voucher = $receipt_voucher ?? [];
    $payment = $payment ?? [];

    $labels = $isArabic ? [
        'title' => 'سند قبض',
        'number' => 'رقم السند',
        'date' => 'التاريخ',
        'currency' => 'العملة',
        'payer' => 'بيانات الدافع',
        'payment' => 'تفاصيل الدفع',
        'name' => 'الاسم',
        'address' => 'العنوان',
        'phone' => 'الهاتف',
        'email' => 'البريد الإلكتروني',
        'tax_number' => 'الرقم الضريبي',
        'amount' => 'المبلغ المستلم',
        'amount_in_words' => 'المبلغ كتابةً',
        'method' => 'طريقة الدفع',
        'reference' => 'رقم المرجع',
        'bank' => 'البنك',
        'description' => 'البيان',
        'notes' => 'ملاحظات',
    ] : [
        'title' => 'Receipt Voucher',
        'number' => 'Voucher Number',
        'date' => 'Date',
        'currency' => 'Currency',
        'payer' => 'Payer Details',
        'payment' => 'Payment Details',
        'name' => 'Name',
        'address' => 'Address',
        'phone' => 'Phone',
        'email' => 'Email',
        'tax_number' => 'Tax Number',
        'amount' => 'Amount Received',
        'amount_in_words' => 'Amount in Words',
        'method' => 'Payment Method',
        'reference' => 'Reference Number',
        'bank' => 'Bank',
        'description' => 'Description',
        'notes' => 'Notes',
    ];

    $title = $title ?? $labels['title'];

    $documentMeta = [];

    foreach (['number', 'date'] as $key) {
        if (isset($receipt_voucher[$key])) {
            $documentMeta[$labels[$key]] = $receipt_voucher[$key];
        }
    }

    $payerFields = [];

    foreach (['name', 'address', 'phone', 'email', 'tax_number'] as $key) {
        if (isset($payer[$key])) {
            $payerFields[$labels[$key]] = $payer[$key];
        }
    }

    $paymentFields = [];

    foreach (['method', 'reference', 'bank'] as $key) {
        if (isset($payment[$key])) {
            $paymentFields[$labels[$key]] = $payment[$key];
        }
    }

    if (isset($receipt_voucher['currency'])) {
        $paymentFields[$labels['currency']] =
            $receipt_voucher['currency'];
    }

    $summaryRows = [];

    if (isset($payment['amount'])) {
        $amount = $payment['amount'];

        if (!empty($receipt_voucher['currency'])) {
            $amount .= ' ' . $receipt_voucher['currency'];
        }

        $summaryRows[] = [
            'label' => $labels['amount'],
            'value' => $amount,
            'highlight' => true,
        ];
    }
@endphp

@extends('midadpdf::layouts.document')

@section('document')

    @include('midadpdf::components.header', [
        'company' => $company,
        'documentTitle' => $title,
        'documentMeta' => $documentMeta,
    ])

    <section class="md-section md-grid">
        @include('midadpdf::components.information', [
            'heading' => $labels['payer'],
            'fields' => $payerFields,
        ])

        @include('midadpdf::components.information', [
            'heading' => $labels['payment'],
            'fields' => $paymentFields,
        ])
    </section>

    @if(!empty($summaryRows))
        @include('midadpdf::components.summary', [
            'totals' => $summaryRows,
        ])
    @endif

    @if(!empty($payment['amount_in_words']))
        <section class="md-section">
            <h3>{{ $labels['amount_in_words'] }}</h3>
            <p>{{ $payment['amount_in_words'] }}</p>
        </section>
    @endif

    @if(!empty($payment['description']))
        <section class="md-section">
            <h3>{{ $labels['description'] }}</h3>
            <p>{{ $payment['description'] }}</p>
        </section>
    @endif

    @if(isset($notes) && $notes !== '')
        <section class="md-section">
            <h3>{{ $labels['notes'] }}</h3>
            <p>{{ $notes }}</p>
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
