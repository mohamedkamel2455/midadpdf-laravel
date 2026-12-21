<?php

declare(strict_types=1);

namespace MidadPDF;

final class DiagnosticRenderResult
{
    public function __construct(
        public readonly string $pdf,
        public readonly array $diagnostics
    ) {
    }

    public function size(): int
    {
        return strlen($this->pdf);
    }

    public function hasResourceFailures(): bool
    {
        return ($this->diagnostics['images']['failed'] ?? 0) > 0
            || ($this->diagnostics['fonts']['failed'] ?? 0) > 0
            || ($this->diagnostics['blockedResources'] ?? 0) > 0
            || ($this->diagnostics['failedRequests'] ?? 0) > 0;
    }
}
