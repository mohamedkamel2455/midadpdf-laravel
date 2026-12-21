# MidadPDF for Laravel

Modern, multilingual PDF rendering for Laravel, powered by the MidadPDF browser-based rendering engine.

**Your HTML. Your Design. Your Language. Your PDF.**

> Development status: This package is under active development. Public distribution and independent Laravel installation are being prepared.

## Requirements

- PHP 8.2 or newer
- Laravel 10, 11, or 12
- Node.js 22 or newer
- Chromium, managed through Puppeteer
- The `@midadpdf/core` Node.js package

## Installation

Install the Laravel integration:

```bash
composer require midadpdf/laravel
```

Install the PDF rendering engine in your Laravel project:

```bash
npm install @midadpdf/core
```

These commands describe the intended installation process once the packages are published. Until then, use local development packages or configured package repositories.

Laravel automatically discovers `MidadPDF\MidadPDFServiceProvider`.

Publish the configuration if you need to customize it:

```bash
php artisan vendor:publish --tag=midadpdf-config
```

## Configuration

The default engine path is:

```text
node_modules/@midadpdf/core/dist/cli.js
```

Optional environment variables:

```dotenv
MIDADPDF_NODE_BINARY=node
MIDADPDF_ENGINE_PATH=/absolute/path/to/cli.js
MIDADPDF_CHROME_PATH=/absolute/path/to/chrome
```

`MIDADPDF_ENGINE_PATH` can be omitted when the engine is installed in the default project location.

The package uses A4 paper by default, with background printing enabled.

## Generate a PDF from HTML

```php
use MidadPDF\Facades\PDF;

$pdf = PDF::loadHTML('<h1>Hello MidadPDF</h1>')
    ->format('A4')
    ->margin(15)
    ->output();
```

`output()` returns the generated PDF as a binary string.

## Generate an Arabic RTL PDF

```php
use MidadPDF\Facades\PDF;

return PDF::loadHTML(
    '<h1>مرحباً بكم في مداد</h1><p>مستند باللغة العربية</p>'
)
    ->language('ar')
    ->direction('rtl')
    ->format('A4')
    ->margin(15)
    ->download('arabic-document.pdf');
```

## Render a Laravel Blade view

```php
use MidadPDF\Facades\PDF;

return PDF::loadView('invoices.show', [
    'invoice' => $invoice,
])
    ->format('A4')
    ->download('invoice.pdf');
```

The Blade view must exist in your Laravel application.

## Download or display a PDF

```php
PDF::loadHTML('<h1>Document</h1>')
    ->download('document.pdf');
```

Display the PDF inline in the browser:

```php
PDF::loadHTML('<h1>Document</h1>')
    ->stream('document.pdf');
```

## Save a PDF

Save to a local filesystem path:

```php
PDF::loadHTML('<h1>Document</h1>')
    ->save(storage_path('app/document.pdf'));
```

Save privately to a configured Laravel filesystem disk:

```php
PDF::loadHTML('<h1>Document</h1>')
    ->saveToDisk('local', 'documents/document.pdf');
```

The destination disk must be configured and writable.

## Page size and orientation

Supported standard formats:

- A3
- A4
- A5
- Letter
- Legal

```php
PDF::loadHTML('<h1>Landscape document</h1>')
    ->format('A4')
    ->orientation('landscape')
    ->margin(10)
    ->output();
```

Custom dimensions:

```php
PDF::loadHTML('<h1>Custom paper</h1>')
    ->paperSize(100, 150, 'mm')
    ->output();
```

Supported custom units are `mm`, `cm`, `in`, and `px`.

## Headers, footers, and page numbers

```php
PDF::loadHTML('<h1>Report</h1>')
    ->header('<div>Company report</div>')
    ->footer('<div>Confidential</div>')
    ->pageNumbers('{page}/{total}')
    ->margin(20)
    ->output();
```

You can also render headers and footers from Blade views:

```php
PDF::loadHTML('<h1>Report</h1>')
    ->headerView('pdf.header', ['title' => 'Report'])
    ->footerView('pdf.footer')
    ->output();
```

Use `withoutHeader()`, `withoutFooter()`, `withoutPageNumbers()`, or `withoutHeaderFooter()` to disable the corresponding elements.

## Custom fonts

Register a local font and select it:

```php
PDF::loadHTML('<h1>Arabic document</h1>')
    ->registerFont(
        'Cairo',
        resource_path('fonts/Cairo-Regular.ttf')
    )
    ->font('Cairo')
    ->language('ar')
    ->direction('rtl')
    ->output();
```

Ensure the font file exists and is accessible to the PHP process.

## Built-in templates

List available templates:

```php
$templates = PDF::templates();
```

Render a registered template:

```php
$pdf = PDF::template('blank', [
    'title' => 'Example',
    'content' => 'Hello MidadPDF',
    'language' => 'en',
    'direction' => 'ltr',
])->output();
```

Publish the bundled templates for customization:

```bash
php artisan vendor:publish --tag=midadpdf-templates
```

You can also register or override template views using `PDF::registerTemplate()` and `PDF::overrideTemplate()`.

## Resource diagnostics

Inspect rendering diagnostics:

```php
$result = PDF::loadHTML('<h1>Document</h1>')
    ->renderWithDiagnostics();
```

Enable strict resource handling:

```php
$pdf = PDF::loadHTML('<h1>Document</h1>')
    ->strictResources()
    ->output();
```

## PDF preview viewer

Publish the bundled viewer assets:

```bash
php artisan vendor:publish --tag=midadpdf-viewer
```

Generate a preview response:

```php
return PDF::loadHTML('<h1>Preview</h1>')
    ->preview('document.pdf', 'en');
```

## Troubleshooting

**Engine not found**

Install `@midadpdf/core` and verify `MIDADPDF_ENGINE_PATH`.

**Node.js executable not found**

Verify Node.js is installed and set `MIDADPDF_NODE_BINARY` if needed.

**Chromium cannot start**

Verify Puppeteer's browser installation and configure `MIDADPDF_CHROME_PATH` if using a custom browser executable.

**Arabic text does not render as expected**

Use `language('ar')`, `direction('rtl')`, and a suitable Arabic font.

## Arabic text extraction compatibility

Some PDF readers and text extractors may return Arabic presentation-form characters instead of standard Unicode characters. The tested Arabic PDFs rendered correctly, and NFKC normalization restored the tested phrases. Exact-text search and copying may vary by reader.

## License

MIT License.

Copyright (c) 2026 Mohamed Kamel.

See [LICENSE](LICENSE).
