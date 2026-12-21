@php
    $mdResolvedTheme = (new \MidadPDF\Services\TemplateTheme())
        ->resolve($theme ?? []);
@endphp

<style>
    :root {
        --md-primary: {{ $mdResolvedTheme['primary'] }};
        --md-text: {{ $mdResolvedTheme['text'] }};
        --md-muted: {{ $mdResolvedTheme['muted'] }};
        --md-border: {{ $mdResolvedTheme['border'] }};
        --md-surface: {{ $mdResolvedTheme['surface'] }};
        --md-white: {{ $mdResolvedTheme['white'] }};

        --md-font-size: {{ $mdResolvedTheme['font_size'] }}pt;
        --md-line-height: {{ $mdResolvedTheme['line_height'] }};
        --md-spacing: {{ $mdResolvedTheme['spacing'] }}px;
    }

    *,
    *::before,
    *::after {
        box-sizing: border-box;
    }

    html {
        color: var(--md-text);
        background: var(--md-white);
    }

    body {
        margin: 0;
        padding: 0;
        font-family: Arial, sans-serif;
        font-size: var(--md-font-size);
        line-height: var(--md-line-height);
        text-align: start;

        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .md-document {
        width: 100%;
        overflow-wrap: anywhere;
    }

    h1, h2, h3, h4 {
        margin: 0 0 10px;
        color: var(--md-primary);
        line-height: 1.35;
        break-after: avoid;
    }

    h1 {
        font-size: 23pt;
    }

    h2 {
        font-size: 15pt;
    }

    h3 {
        font-size: 12pt;
    }

    p {
        margin: 0 0 10px;
        orphans: 3;
        widows: 3;
    }

    .md-muted {
        color: var(--md-muted);
    }

    .md-section {
        margin-block-end: calc(var(--md-spacing) * 1.5);
    }

    .md-divider {
        border: 0;
        border-block-start: 1px solid var(--md-border);
        margin-block: calc(var(--md-spacing) * 7 / 6);
    }

    .md-panel {
        background: var(--md-surface);
        border: 1px solid var(--md-border);
        padding: var(--md-spacing);
    }

    .md-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: var(--md-spacing);
    }

    .md-table {
        width: 100%;
        border-collapse: collapse;
        margin-block: var(--md-spacing);
    }

    .md-table th,
    .md-table td {
        padding: calc(var(--md-spacing) * 2 / 3) calc(var(--md-spacing) * 5 / 6);
        border: 1px solid var(--md-border);
        text-align: start;
        vertical-align: top;
        overflow-wrap: anywhere;
    }

    .md-table th {
        background: var(--md-primary);
        color: var(--md-white);
        font-weight: 600;
    }

    .md-table tbody tr:nth-child(even) {
        background: var(--md-surface);
    }

    .md-table thead {
        display: table-header-group;
    }

    .md-table tfoot {
        display: table-footer-group;
    }

    .md-table tr {
        break-inside: avoid;
    }

    .md-number,
    .md-table td.md-number,
    .md-table th.md-number {
        direction: ltr;
        unicode-bidi: isolate;
        text-align: end;
        font-variant-numeric: tabular-nums;
    }

    /* Explicit table alignment overrides numeric defaults. */
    .md-table th.md-center,
    .md-table td.md-center {
        text-align: center;
    }

    .md-table th.md-start,
    .md-table td.md-start {
        text-align: start;
    }

    .md-table th.md-end,
    .md-table td.md-end {
        text-align: end;
    }

    .md-center {
        text-align: center;
    }

    .md-start {
        text-align: start;
    }

    .md-end {
        text-align: end;
    }

    .md-keep-together {
        break-inside: avoid;
    }

    .md-page-break {
        break-before: page;
    }

    img {
        max-width: 100%;
        height: auto;
    }

    /* MidadPDF Reusable Components */

    .md-branding {
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
    }

    .md-logo {
        max-width: 110px;
        max-height: 70px;
        object-fit: contain;
    }

    .md-brand-details {
        min-width: 0;
    }

    .md-brand-details h2 {
        margin-block-end: 4px;
    }

    .md-document-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 20px;
        padding-block-end: 14px;
        margin-block-end: 20px;
        border-block-end: 2px solid var(--md-primary);
        break-inside: avoid;
    }

    .md-header-details {
        text-align: end;
        min-width: 0;
    }

    .md-information-row {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        padding-block: 4px;
    }

    .md-information-row strong {
        text-align: end;
        min-width: 0;
    }

    .md-summary {
        width: 48%;
        margin-inline-start: auto;
        margin-block: 16px;
        background: var(--md-surface);
        padding: 10px;
    }

    .md-summary-row {
        display: flex;
        justify-content: space-between;
        gap: var(--md-spacing);
        padding: 6px;
    }

    .md-summary-final {
        border-block-start: 1px solid var(--md-border);
        color: var(--md-primary);
        font-weight: 700;
    }

    .md-signatures {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 24px;
        margin-block: 32px 20px;
    }

    .md-signature {
        flex: 1 1 120px;
        max-width: 240px;
        text-align: center;
    }

    .md-signature-line {
        border-block-start: 1px solid var(--md-muted);
        margin-block: 30px 8px;
    }

    .md-document-footer {
        border-block-start: 1px solid var(--md-border);
        padding-block-start: 10px;
        margin-block-start: 20px;
        text-align: center;
        color: var(--md-muted);
        font-size: 8pt;
        break-inside: avoid;
    }

</style>
