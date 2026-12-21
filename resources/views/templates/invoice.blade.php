@php
    $language = $language ?? 'en';
    $isArabic = strtolower(explode('-', $language)[0]) === 'ar';
    $direction = $direction ?? ($isArabic ? 'rtl' : 'ltr');

    $company = $company ?? [];
    $customer = $customer ?? [];
    $invoice = $invoice ?? [];
    $items = $items ?? [];
    $totals = $totals ?? [];

    $labels = $isArabic ? [
        'invoice' => 'فاتورة',
        'number' => 'رقم الفاتورة',
        'date' => 'تاريخ الفاتورة',
        'due_date' => 'تاريخ الاستحقاق',
        'currency' => 'العملة',
        'customer' => 'بيانات العميل',
        'details' => 'بيانات الفاتورة',
        'name' => 'الاسم',
        'address' => 'العنوان',
        'phone' => 'الهاتف',
        'email' => 'البريد الإلكتروني',
        'tax_number' => 'الرقم الضريبي',
        'company_tax' => 'الرقم الضريبي للشركة',
        'description' => 'البيان',
        'quantity' => 'الكمية',
        'unit_price' => 'سعر الوحدة',
        'amount' => 'المبلغ',
        'subtotal' => 'الإجمالي الفرعي',
        'discount' => 'الخصم',
        'tax' => 'الضريبة',
        'total' => 'الإجمالي النهائي',
        'notes' => 'الملاحظات',
        'terms' => 'الشروط والأحكام',
    ] : [
        'invoice' => 'Invoice',
        'number' => 'Invoice Number',
        'date' => 'Invoice Date',
        'due_date' => 'Due Date',
        'currency' => 'Currency',
        'customer' => 'Bill To',
        'details' => 'Invoice Details',
        'name' => 'Name',
        'address' => 'Address',
        'phone' => 'Phone',
        'email' => 'Email',
        'tax_number' => 'Tax Number',
        'company_tax' => 'Company Tax Number',
        'description' => 'Description',
        'quantity' => 'Quantity',
        'unit_price' => 'Unit Price',
        'amount' => 'Amount',
        'subtotal' => 'Subtotal',
        'discount' => 'Discount',
        'tax' => 'Tax',
        'total' => 'Grand Total',
        'notes' => 'Notes',
        'terms' => 'Terms and Conditions',
    ];

    $title = $title ?? $labels['invoice'];

    $documentMeta = [];

    if (isset($invoice['number'])) {
        $documentMeta[$labels['number']] = $invoice['number'];
    }

    if (isset($company['tax_number'])) {
        $documentMeta[$labels['company_tax']] = $company['tax_number'];
    }

    $customerFields = [];

    foreach (['name', 'address', 'phone', 'email', 'tax_number'] as $key) {
        if (isset($customer[$key])) {
            $customerFields[$labels[$key]] = $customer[$key];
        }
    }

    $invoiceFields = [];

    foreach (['date', 'due_date', 'currency'] as $key) {
        if (isset($invoice[$key])) {
            $invoiceFields[$labels[$key]] = $invoice[$key];
        }
    }

    $columns = [
        ['key' => 'number', 'label' => '#', 'numeric' => true],
        ['key' => 'description', 'label' => $labels['description']],
        ['key' => 'quantity', 'label' => $labels['quantity'], 'numeric' => true],
        ['key' => 'unit_price', 'label' => $labels['unit_price'], 'numeric' => true],
        ['key' => 'total', 'label' => $labels['amount'], 'numeric' => true],
    ];

    $rows = [];

    foreach ($items as $item) {
        $rows[] = [
            'number' => count($rows) + 1,
            'description' => $item['description'] ?? '',
            'quantity' => $item['quantity'] ?? '',
            'unit_price' => $item['unit_price'] ?? '',
            'total' => $item['total'] ?? '',
        ];
    }

    $summaryRows = [];

    foreach (['subtotal', 'discount', 'tax', 'total'] as $key) {
        if (isset($totals[$key])) {
            $value = $totals[$key];

            if ($key === 'total' && !empty($invoice['currency'])) {
                $value .= ' ' . $invoice['currency'];
            }

            $summaryRows[] = [
                'label' => $labels[$key],
                'value' => $value,
                'highlight' => $key === 'total',
            ];
        }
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
            'heading' => $labels['customer'],
            'fields' => $customerFields,
        ])

        @include('midadpdf::components.information', [
            'heading' => $labels['details'],
            'fields' => $invoiceFields,
        ])
    </section>

    @include('midadpdf::components.table', [
        'columns' => $columns,
        'rows' => $rows,
    ])

    @if(!empty($summaryRows))
        @include('midadpdf::components.summary', [
            'totals' => $summaryRows,
        ])
    @endif

    @if(isset($notes) && $notes !== '')
        <section class="md-section">
            <h3>{{ $labels['notes'] }}</h3>
            <p>{{ $notes }}</p>
        </section>
    @endif

    @if(isset($terms) && $terms !== '')
        <section class="md-section">
            <h3>{{ $labels['terms'] }}</h3>
            <p>{{ $terms }}</p>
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
