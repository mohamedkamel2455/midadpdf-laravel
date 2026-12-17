<?php

declare(strict_types=1);

namespace MidadPDF;

use InvalidArgumentException;
use RuntimeException;
use MidadPDF\Services\NodeRenderer;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;

class PendingPdf
{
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

    public function pageNumbers(): self
    {
        return $this->footer(
            '<div style="width:100%;text-align:center;font-size:10px">' .
            '<span class="pageNumber"></span> / ' .
            '<span class="totalPages"></span></div>'
        );
    }

    public function output(): string
    {
        return $this->renderer->render(
            $this->html,
            $this->options
        );
    }

    public function save(string $path): self
    {
        $pdf = $this->output();

        $written = file_put_contents($path, $pdf);

        if ($written !== strlen($pdf)) {
            throw new RuntimeException(
                'Unable to save complete PDF file.'
            );
        }

        return $this;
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
