<?php

declare(strict_types=1);

namespace MidadPDF;

use Illuminate\Contracts\View\Factory;
use MidadPDF\Services\NodeRenderer;
use MidadPDF\Services\TemplateRegistry;
use InvalidArgumentException;

class PdfFactory
{
    private readonly TemplateRegistry $templateRegistry;

    public function __construct(
        private readonly NodeRenderer $renderer,
        private readonly Factory $views,
        private readonly array $defaults = [],
        ?TemplateRegistry $templateRegistry = null,
        private readonly array $branding = []
    ) {
        $this->templateRegistry =
            $templateRegistry ?? new TemplateRegistry();
    }

    public function loadHTML(string $html): PendingPdf
    {
        return new PendingPdf(
            $this->renderer,
            $html,
            $this->defaults
        );
    }

    public function loadView(
        string $view,
        array $data = []
    ): PendingPdf {

        return $this->loadHTML(
            $this->views->make($view, $data)->render()
        );
    }

    public function templates(): array
    {
        return $this->templateRegistry->all();
    }

    public function hasTemplate(string $name): bool
    {
        return $this->templateRegistry->has($name);
    }

    public function templateInfo(string $name): array
    {
        return $this->templateRegistry->get($name);
    }

    public function registerTemplate(
        string $name,
        string $view,
        array $metadata = []
    ): void {
        if (!$this->views->exists($view)) {
            throw new InvalidArgumentException(
                'Template view not found: ' . $view
            );
        }

        $this->templateRegistry->register(
            $name,
            $view,
            $metadata
        );
    }

    public function overrideTemplate(
        string $name,
        string $view
    ): void {
        if (!$this->views->exists($view)) {
            throw new InvalidArgumentException(
                'Template view not found: ' . $view
            );
        }

        $this->templateRegistry->override(
            $name,
            $view
        );
    }

    public function template(
        string $name,
        array $data = []
    ): PendingPdf {
        $company = $this->branding['company'] ?? [];
        $theme = $this->branding['theme'] ?? [];

        if (!is_array($company) || !is_array($theme)) {
            throw new InvalidArgumentException(
                'Invalid branding configuration.'
            );
        }

        foreach (['company' => $company, 'theme' => $theme] as $key => $defaults) {
            $current = $data[$key] ?? [];

            if (!is_array($current)) {
                throw new InvalidArgumentException(
                    'Invalid template ' . $key . ' data.'
                );
            }

            $data[$key] = array_replace($defaults, $current);
        }

        $pdf = $this->loadView(
            $this->templateRegistry->view($name),
            $data
        )->margin(15);

        $font = $this->branding['font'] ?? null;
        $fontPath = $this->branding['font_path'] ?? null;

        if ($font !== null) {
            if (!is_string($font) || trim($font) === '') {
                throw new InvalidArgumentException(
                    'Invalid branding font.'
                );
            }

            if ($fontPath !== null) {
                if (!is_string($fontPath) || trim($fontPath) === '') {
                    throw new InvalidArgumentException(
                        'Invalid branding font path.'
                    );
                }

                $pdf->registerFont($font, $fontPath);
            }

            $pdf->font($font);
        }

        return $pdf;
    }
}
