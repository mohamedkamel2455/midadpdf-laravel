<?php

declare(strict_types=1);

namespace MidadPDF;

use InvalidArgumentException;
use RuntimeException;
use MidadPDF\Services\NodeRenderer;
use MidadPDF\Services\FontManager;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;

class PendingPdf
{
    private ?FontManager $fontManager = null;

    private ?string $defaultFont = null;

    public function __construct(
        private readonly NodeRenderer $renderer,
        private readonly string $html,
        private array $options = []
    ) {
    }

    public function format(string $format): self
    {
        if (!in_array($format, [
            'A3', 'A4', 'A5', 'Letter', 'Legal'
        ], true)) {
            throw new InvalidArgumentException(
                'Unsupported page format.'
            );
        }

        unset(
            $this->options['width'],
            $this->options['height']
        );

        $this->options['format'] = $format;

        return $this;
    }

    public function orientation(string $orientation): self
    {
        if (!in_array($orientation, [
            'portrait', 'landscape'
        ], true)) {
            throw new InvalidArgumentException(
                'Invalid orientation.'
            );
        }

        $this->options['landscape'] =
            $orientation === 'landscape';

        return $this;
    }

    public function language(string $language): self
    {
        if (!preg_match(
            '/^[a-zA-Z]{2,8}(?:-[a-zA-Z0-9]{1,8})*$/D',
            $language
        )) {
            throw new InvalidArgumentException(
                'Invalid language identifier.'
            );
        }

        $this->options['language'] = $language;

        return $this;
    }

    public function direction(string $direction): self
    {
        if (!in_array($direction, [
            'rtl', 'ltr', 'auto'
        ], true)) {
            throw new InvalidArgumentException(
                'Invalid document direction.'
            );
        }

        $this->options['direction'] = $direction;

        return $this;
    }

    public function margin(
        float $top,
        ?float $right = null,
        ?float $bottom = null,
        ?float $left = null
    ): self {

        $values = [
            'top' => $top,
            'right' => $right ?? $top,
            'bottom' => $bottom ?? $top,
            'left' => $left ?? $right ?? $top,
        ];

        foreach ($values as $key => $value) {

            if (!is_finite($value) ||
                $value < 0 || $value > 200) {

                throw new InvalidArgumentException(
                    'Invalid page margin.'
                );
            }

            $this->options['margin'][$key] =
                $value . 'mm';
        }

        return $this;
    }

    public function printBackground(
        bool $enabled = true
    ): self {

        $this->options['printBackground'] = $enabled;

        return $this;
    }

    public function preferCSSPageSize(
        bool $enabled = true
    ): self {

        $this->options['preferCSSPageSize'] = $enabled;

        return $this;
    }

    public function header(string $html): self
    {
        $this->options['headerTemplate'] = $html;

        $this->options['displayHeaderFooter'] = true;

        return $this;
    }

    public function footer(string $html): self
    {
        $this->options['footerTemplate'] = $html;

        $this->options['displayHeaderFooter'] = true;

        return $this;
    }



    public function registerFont(
        string $family,
        string $path,
        int|string $weight = 400,
        string $style = 'normal'
    ): self {

        $this->fontManager ??= new FontManager();

        $this->fontManager->register(
            $family,
            $path,
            $weight,
            $style
        );

        return $this;
    }

    public function font(string $family): self
    {
        FontManager::validateFamily($family);

        $this->defaultFont = $family;

        return $this;
    }


    private function prepareArabicFont(): void
    {
        $language = strtolower(
            (string) ($this->options['language'] ?? '')
        );

        if (
            $language !== 'ar' &&
            !str_starts_with($language, 'ar-')
        ) {
            return;
        }

        if ($this->defaultFont !== null) {
            return;
        }

        $fontPath = dirname(__DIR__)
            . '/resources/fonts/Cairo/Cairo.woff2';

        $this->fontManager ??= new FontManager();

        $this->fontManager->register(
            'MidadPDF Cairo',
            $fontPath,
            '200 1000'
        );
    }

    private function prepareHtml(): string
    {
        $this->prepareArabicFont();

        $css = $this->fontManager?->css() ?? '';

        if (
            $this->defaultFont === null &&
            preg_match(
                '/^ar(?:-|$)/i',
                (string) ($this->options['language'] ?? '')
            )
        ) {
            $css .= 'html{font-family:"MidadPDF Cairo",sans-serif;}';
        }

        if ($this->defaultFont !== null) {

            $css .= sprintf(
                'body{font-family:"%s",sans-serif;}',
                $this->defaultFont
            );
        }

        if ($css === '' || trim($this->html) === '') {
            return $this->html;
        }

        $style = '<style>' . $css . '</style>';

        if (preg_match(
            '/<\/head\s*>/i',
            $this->html,
            $matches,
            PREG_OFFSET_CAPTURE
        )) {
            return substr_replace(
                $this->html,
                $style,
                $matches[0][1],
                0
            );
        }

        return $this->html . $style;
    }


    public function paperSize(
        float $width,
        float $height,
        string $unit = 'mm'
    ): self {

        $factors = [
            'mm' => 1,
            'cm' => 10,
            'in' => 25.4,
            'px' => 25.4 / 96,
        ];

        if (!isset($factors[$unit])) {
            throw new \InvalidArgumentException(
                'Invalid paper size unit.'
            );
        }

        foreach ([$width, $height] as $value) {

            $mm = $value * $factors[$unit];

            if (!is_finite($mm)
                || $mm < 10
                || $mm > 1000) {

                throw new \InvalidArgumentException(
                    'Paper dimensions must be between 10 and 1000 mm.'
                );
            }
        }

        unset($this->options['format']);

        $this->options['width'] =
            rtrim(rtrim(sprintf('%.8F', $width), '0'), '.')
            . $unit;

        $this->options['height'] =
            rtrim(rtrim(sprintf('%.8F', $height), '0'), '.')
            . $unit;

        $this->options['landscape'] = false;
        $this->options['preferCSSPageSize'] = false;

        return $this;
    }


    private ?string $pageNumberFormat = null;

    public function headerView(
        string $view,
        array $data = []
    ): self {
        return $this->header(
            app(\Illuminate\Contracts\View\Factory::class)
                ->make($view, $data)
                ->render()
        );
    }

    public function footerView(
        string $view,
        array $data = []
    ): self {
        return $this->footer(
            app(\Illuminate\Contracts\View\Factory::class)
                ->make($view, $data)
                ->render()
        );
    }

    public function pageNumbers(
        string $format = '{page}/{total}'
    ): self {

        if (
            strlen($format) > 500
            || !str_contains($format, '{page}')
        ) {
            throw new \InvalidArgumentException(
                'Invalid page number format.'
            );
        }

        $this->pageNumberFormat = $format;

        $this->options['displayHeaderFooter'] = true;

        return $this;
    }

    public function withoutPageNumbers(): self
    {
        $this->pageNumberFormat = null;

        $this->syncHeaderFooterVisibility();

        return $this;
    }

    public function withoutHeader(): self
    {
        unset($this->options['headerTemplate']);

        $this->syncHeaderFooterVisibility();

        return $this;
    }

    public function withoutFooter(): self
    {
        unset($this->options['footerTemplate']);

        $this->syncHeaderFooterVisibility();

        return $this;
    }

    public function withoutHeaderFooter(): self
    {
        unset(
            $this->options['headerTemplate'],
            $this->options['footerTemplate']
        );

        $this->pageNumberFormat = null;

        $this->options['displayHeaderFooter'] = false;

        return $this;
    }

    private function syncHeaderFooterVisibility(): void
    {
        $this->options['displayHeaderFooter'] =
            !empty($this->options['headerTemplate'])
            || !empty($this->options['footerTemplate'])
            || $this->pageNumberFormat !== null;
    }



    private ?\MidadPDF\Services\AssetManager
        $assetManager = null;

    private function assets():
        \MidadPDF\Services\AssetManager
    {
        return $this->assetManager ??=
            new \MidadPDF\Services\AssetManager();
    }

    public function registerAsset(
        string $name,
        string $path
    ): self {

        $this->assets()->register($name, $path);

        return $this;
    }


    public function registerOptimizedAsset(
        string $name,
        string $path,
        int $maxWidth = 1600,
        int $maxHeight = 1600,
        int $quality = 85,
        int $pngCompression = 6
    ): self {

        $this->assets()->registerOptimized(
            $name,
            $path,
            $maxWidth,
            $maxHeight,
            $quality,
            $pngCompression
        );

        return $this;
    }

    public function assetMetadata(
        string $name
    ): array {

        return $this->assets()->metadata($name);
    }

    public function removeAsset(
        string $name
    ): self {

        $this->assets()->remove($name);

        return $this;
    }

    public function assetUri(
        string $name
    ): string {

        return $this->assets()->uri($name);
    }

    private function resolveAssets(
        string $html
    ): string {

        if (!str_contains($html, 'midad://asset/')) {
            return $html;
        }

        return $this->assets()->resolve($html);
    }

    private function preparePageTemplate(
        string $html,
        array $options
    ): string {

        if (trim($html) === '') {
            return '<div></div>';
        }

        $direction = $options['direction'] ?? 'ltr';

        if (!in_array(
            $direction,
            ['rtl', 'ltr', 'auto'],
            true
        )) {
            $direction = 'ltr';
        }

        $language = htmlspecialchars(
            $options['language'] ?? 'en',
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $this->prepareArabicFont();

        $css = $this->fontManager?->css() ?? '';

        $fontStyle = '';

        if (
            $this->defaultFont === null &&
            preg_match(
                '/^ar(?:-|$)/i',
                (string) ($options['language'] ?? '')
            )
        ) {
            $fontStyle = 'font-family:"MidadPDF Cairo",sans-serif;';
        }

        if ($this->defaultFont !== null) {

            $fontStyle = htmlspecialchars(
                'font-family:"'
                . $this->defaultFont
                . '",sans-serif;',
                ENT_QUOTES,
                'UTF-8'
            );
        }

        return '<div'
            . ' lang="' . $language . '"'
            . ' dir="' . $direction . '"'
            . ' style="display:block;'
            . 'width:100%;'
            . 'box-sizing:border-box;'
            . 'margin:0;padding:0;'
            . 'font-size:10px;'
            . $fontStyle . '">'
            . ($css !== ''
                ? '<style>' . $css . '</style>'
                : '')
            . $html
            . '</div>';
    }

    private function prepareRenderOptions(): array
    {
        $options = $this->options;

        if ($this->pageNumberFormat !== null) {

            $format = htmlspecialchars(
                $this->pageNumberFormat,
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            );

            $number = strtr($format, [
                '{page}' =>
                    '<span class="pageNumber"></span>',
                '{total}' =>
                    '<span class="totalPages"></span>',
            ]);

            $direction =
                ($options['direction'] ?? 'ltr') === 'rtl'
                ? 'rtl'
                : 'ltr';

            $customFooter =
                $options['footerTemplate'] ?? '';

            $numberBlock =
                '<div dir="' . $direction . '"'
                . ' style="display:block;'
                . 'width:100%;'
                . 'box-sizing:border-box;'
                . 'text-align:center;'
                . 'font-size:10px;'
                . 'line-height:1.4;'
                . 'padding-top:4px;">'
                . $number
                . '</div>';

            $options['footerTemplate'] =
                '<div style="display:block;'
                . 'width:100%;'
                . 'box-sizing:border-box;'
                . 'margin:0;padding:0;">'
                . '<div style="display:block;'
                . 'width:100%;'
                . 'box-sizing:border-box;">'
                . $customFooter
                . '</div>'
                . $numberBlock
                . '</div>';

            $options['displayHeaderFooter'] = true;
        }

        if (!empty($options['displayHeaderFooter'])) {

            foreach ([
                'headerTemplate',
                'footerTemplate'
            ] as $key) {

                if (isset($options[$key])) {

                    $options[$key] =
                        $this->preparePageTemplate(
                            $this->resolveAssets(
                                $options[$key]
                            ),
                            $options
                        );
                }
            }
        }

        return $options;
    }

    public function strictResources(
        bool $enabled = true
    ): self {
        $this->options['strictResources'] = $enabled;

        return $this;
    }

    public function renderWithDiagnostics(): DiagnosticRenderResult
    {
        $options = $this->prepareRenderOptions();

        $options['resourceDiagnostics'] = true;

        return $this->renderer->renderWithDiagnostics(
            $this->resolveAssets($this->prepareHtml()),
            $options
        );
    }

    public function output(): string
    {
        return $this->renderer->render(
            $this->resolveAssets($this->prepareHtml()),
            $this->prepareRenderOptions()
        );
    }

    public function save(string $path): self
    {
        \MidadPDF\Services\AtomicPdfWriter::write(
            $path,
            $this->output()
        );

        return $this;
    }

    public function saveToDisk(
        string $disk,
        string $path
    ): self {
        if (
            trim($disk) === '' ||
            trim($path) === '' ||
            str_contains($path, '\\') ||
            str_contains($path, ':') ||
            preg_match('/[\x00-\x1F\x7F]/', $path)
        ) {
            throw new InvalidArgumentException(
                'Invalid storage destination.'
            );
        }

        foreach (explode('/', $path) as $segment) {
            if (in_array($segment, ['', '.', '..'], true)) {
                throw new InvalidArgumentException(
                    'Invalid storage path.'
                );
            }
        }

        $pdf = $this->output();

        try {
            $saved = \Illuminate\Support\Facades\Storage
                ::disk($disk)
                ->put($path, $pdf, [
                    'visibility' => 'private',
                ]);
        } catch (\Throwable $exception) {
            throw new RuntimeException(
                'Unable to save PDF to storage disk.',
                0,
                $exception
            );
        }

        if ($saved !== true) {
            throw new RuntimeException(
                'Unable to save complete PDF to storage disk.'
            );
        }

        return $this;
    }


    public function preview(
        string $filename = 'document.pdf',
        ?string $locale = null
    ): Response {
        \MidadPDF\Services\PreviewResponse
            ::validateFilename($filename);

        return \MidadPDF\Services\PreviewResponse::make(
            $this->output(),
            $filename,
            $locale ?? app()->getLocale()
        );
    }

    public function download(
        string $filename = 'document.pdf'
    ): Response {

        return $this->response(
            $filename,
            'attachment'
        );
    }

    public function stream(
        string $filename = 'document.pdf'
    ): Response {

        return $this->response(
            $filename,
            'inline'
        );
    }

    private function response(
        string $filename,
        string $disposition
    ): Response {

        if (
            $filename === '' ||
            preg_match('/[\/\\\\\x00-\x1F\x7F]/', $filename)
        ) {
            throw new InvalidArgumentException(
                'Invalid PDF filename.'
            );
        }

        $pdf = $this->output();

        return new Response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Length' => (string) strlen($pdf),
            'Content-Disposition' =>
                HeaderUtils::makeDisposition(
                    $disposition,
                    $filename,
                    'document.pdf'
                ),
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
