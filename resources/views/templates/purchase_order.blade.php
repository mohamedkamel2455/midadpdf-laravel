@php
    $language = $language ?? 'en';
    $isArabic = strtolower(explode('-', $language)[0]) === 'ar';
    $direction = $direction ?? ($isArabic ? 'rtl' : 'ltr');

    $company = $company ?? [];
    $supplier = $supplier ?? [];
    $purchase_order = $purchase_order ?? [];
    $items = $items ?? [];
    $totals = $totals ?? [];

    $labels = $isArabic ? [
        'purchase_order' => 'أمر شراء',
        'number' => 'رقم أمر الشراء',
        'date' => 'تاريخ أمر الشراء',
        'delivery_date' => 'تاريخ التسليم',
        'currency' => 'العملة',
        'supplier' => 'بيانات المورد',
        'details' => 'بيانات أمر الشراء',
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
        'purchase_order' => 'Purchase Order',
        'number' => 'Purchase Order Number',
        'date' => 'Purchase Order Date',
        'delivery_date' => 'Delivery Date',
        'currency' => 'Currency',
        'supplier' => 'Supplier Details',
        'details' => 'Purchase Order Details',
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

    $title = $title ?? $labels['purchase_order'];

    $documentMeta = [];

    if (isset($purchase_order['number'])) {
        $documentMeta[$labels['number']] = $purchase_order['number'];
    }

    if (isset($company['tax_number'])) {
        $documentMeta[$labels['company_tax']] = $company['tax_number'];
    }

    $supplierFields = [];

    foreach (['name', 'address', 'phone', 'email', 'tax_number'] as $key) {
        if (isset($supplier[$key])) {
            $supplierFields[$labels[$key]] = $supplier[$key];
        }
    }

    $purchase_orderFields = [];

    foreach (['date', 'delivery_date', 'currency'] as $key) {
        if (isset($purchase_order[$key])) {
            $purchase_orderFields[$labels[$key]] = $purchase_order[$key];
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

            if ($key === 'total' && !empty($purchase_order['currency'])) {
                $value .= ' ' . $purchase_order['currency'];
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
            'heading' => $labels['supplier'],
            'fields' => $supplierFields,
        ])

        @include('midadpdf::components.information', [
            'heading' => $labels['details'],
            'fields' => $purchase_orderFields,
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
