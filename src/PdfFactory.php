<?php

declare(strict_types=1);

namespace MidadPDF;

use Illuminate\Contracts\View\Factory;
use MidadPDF\Services\NodeRenderer;

class PdfFactory
{
    public function __construct(
        private readonly NodeRenderer $renderer,
        private readonly Factory $views,
        private readonly array $defaults = []
    ) {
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
}
