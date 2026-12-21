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
        return $this->execute($html, $options)['pdf'];
    }

    public function renderWithDiagnostics(
        string $html,
        array $options = []
    ): \MidadPDF\DiagnosticRenderResult {

        $options['resourceDiagnostics'] = true;

        $result = $this->execute($html, $options);

        return new \MidadPDF\DiagnosticRenderResult(
            $result['pdf'],
            $result['diagnostics']
        );
    }

    private function execute(
        string $html,
        array $options = []
    ): array {

        $engine = $this->config['engine_path'];

        if (!is_file($engine) || !is_readable($engine)) {
            throw new RenderingException(
                'MidadPDF engine not found. Configure MIDADPDF_ENGINE_PATH.'
            );
        }

        $payload = json_encode([
            'html' => $html,
            'options' => (object) $options,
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

            $code = 'RENDER_FAILED';

            $lines = preg_split(
                '/\\r?\\n/',
                $process->getErrorOutput()
            );

            foreach (array_reverse($lines) as $line) {

                $error = json_decode($line, true);

                if (
                    is_array($error)
                    && ($error['success'] ?? null) === false
                    && is_string($error['code'] ?? null)
                    && preg_match(
                        '/^[A-Z][A-Z0-9_]{0,63}$/',
                        $error['code']
                    ) === 1
                ) {
                    $code = $error['code'];
                    break;
                }
            }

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

        $diagnostics = null;

        if (
            ($options['resourceDiagnostics'] ?? false) === true
            || ($options['strictResources'] ?? false) === true
        ) {
            $diagnostics = $this->parseDiagnostics(
                $process->getErrorOutput()
            );

            if ($diagnostics === null) {
                throw new \MidadPDF\Exceptions\RenderingException(
                    'MIDADPDF_DIAGNOSTICS_MISSING: '
                    . 'Engine did not return diagnostics.'
                );
            }
        }

        return [
            'pdf' => $pdf,
            'diagnostics' => $diagnostics,
        ];
    }


    private function parseDiagnostics(
        string $stderr
    ): ?array {

        $prefix = 'MIDADPDF_DIAGNOSTICS_V1 ';
        $diagnostics = null;

        $invalid = static function (
            string $reason
        ): never {
            throw new \MidadPDF\Exceptions\RenderingException(
                'MIDADPDF_DIAGNOSTICS_INVALID: ' . $reason
            );
        };

        foreach (preg_split('/\r?\n/', $stderr) as $line) {

            if (!str_starts_with($line, $prefix)) {
                continue;
            }

            if ($diagnostics !== null) {
                $invalid('Duplicate diagnostic messages.');
            }

            $payload = substr($line, strlen($prefix));

            if (strlen($payload) > 131072) {
                $invalid('Payload exceeds limit.');
            }

            try {
                $data = json_decode(
                    $payload,
                    true,
                    32,
                    JSON_THROW_ON_ERROR
                );
            } catch (\JsonException $exception) {
                $invalid('Invalid JSON.');
            }

            if (!is_array($data)) {
                $invalid('Invalid payload.');
            }

            foreach ([
                'images' => ['total', 'loaded', 'failed'],
                'fonts' => ['total', 'loaded', 'failed', 'unused'],
            ] as $group => $keys) {

                if (!is_array($data[$group] ?? null)) {
                    $invalid('Invalid resource group.');
                }

                foreach ($keys as $key) {

                    $value = $data[$group][$key] ?? null;

                    if (!is_int($value) || $value < 0) {
                        $invalid('Invalid resource counter.');
                    }
                }
            }

            foreach ([
                'blockedResources',
                'failedRequests'
            ] as $key) {

                $value = $data[$key] ?? null;

                if (!is_int($value) || $value < 0) {
                    $invalid('Invalid request counter.');
                }
            }

            if (
                $data['images']['total']
                    !== $data['images']['loaded']
                    + $data['images']['failed']
                || $data['fonts']['total']
                    !== $data['fonts']['loaded']
                    + $data['fonts']['failed']
                    + $data['fonts']['unused']
            ) {
                $invalid('Inconsistent counters.');
            }

            if (
                !is_array($data['issues'] ?? null)
                || !array_is_list($data['issues'])
                || count($data['issues']) > 100
            ) {
                $invalid('Invalid issues.');
            }

            foreach ($data['issues'] as $issue) {

                if (
                    !is_array($issue)
                    || !in_array(
                        $issue['type'] ?? null,
                        ['image', 'font', 'request'],
                        true
                    )
                    || !is_string($issue['reason'] ?? null)
                    || strlen($issue['reason']) > 500
                ) {
                    $invalid('Invalid issue.');
                }
            }

            ResourceDiagnosticsValidator::validate($data);

            $diagnostics = $data;
        }

        return $diagnostics;
    }

}
