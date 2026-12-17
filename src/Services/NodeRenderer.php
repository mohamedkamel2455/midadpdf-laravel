<?php

declare(strict_types=1);

namespace MidadPDF\Services;

use MidadPDF\Exceptions\RenderingException;
use Symfony\Component\Process\Process;

class NodeRenderer
{
    public function __construct(
        private readonly array $config
    ) {
    }

    public function render(
        string $html,
        array $options = []
    ): string {

        $engine = $this->config['engine_path'];

        if (!is_file($engine) || !is_readable($engine)) {
            throw new RenderingException(
                'MidadPDF engine not found. Configure MIDADPDF_ENGINE_PATH.'
            );
        }

        $payload = json_encode([
            'html' => $html,
            'options' => $options,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $environment = [
            'MIDADPDF_CHROME_PATH' =>
                $this->config['chrome_path'] ?: false,
        ];

        $process = new Process(
            [
                $this->config['node_binary'],
                $engine,
                'render',
            ],
            null,
            $environment
        );

        $process->setInput($payload);

        $process->setTimeout(
            (float) $this->config['timeout']
        );

        try {
            $process->run();
        } catch (\Throwable $exception) {

            throw new RenderingException(
                'MidadPDF process failed.',
                0,
                $exception
            );
        }

        if (!$process->isSuccessful()) {

            $error = json_decode(
                $process->getErrorOutput(),
                true
            );

            $code = $error['code'] ?? 'RENDER_FAILED';

            throw new RenderingException(
                'MidadPDF rendering failed: ' . $code
            );
        }

        $pdf = $process->getOutput();

        if (!str_starts_with($pdf, '%PDF-')) {
            throw new RenderingException(
                'MidadPDF returned invalid PDF data.'
            );
        }

        return $pdf;
    }
}
