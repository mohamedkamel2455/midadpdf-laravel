<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Exceptions\RenderingException;
use MidadPDF\Services\NodeRenderer;
use PHPUnit\Framework\TestCase;

final class NodeRendererFailureTest extends TestCase
{
    private function renderer(
        string $engine,
        string $node = 'node',
        float $timeout = 5
    ): NodeRenderer {
        return new NodeRenderer([
            'engine_path' => $engine,
            'node_binary' => $node,
            'chrome_path' => null,
            'timeout' => $timeout,
        ]);
    }

    public function test_missing_engine_is_rejected(): void
    {
        $renderer = $this->renderer(
            sys_get_temp_dir() . '/midadpdf-no-such-engine.js'
        );

        $this->expectException(RenderingException::class);
        $this->expectExceptionMessage(
            'MidadPDF engine not found'
        );

        $renderer->render('<p>Test</p>');
    }

    public function test_missing_node_binary_is_handled(): void
    {
        $renderer = $this->renderer(
            dirname(__DIR__, 2) . '/core/dist/cli.js',
            'midadpdf-nonexistent-node-binary'
        );

        $this->expectException(RenderingException::class);

        $renderer->render('<p>Test</p>');
    }

    public function test_invalid_engine_output_is_rejected(): void
    {
        $script = tempnam(
            sys_get_temp_dir(),
            'midadpdf-invalid-'
        );

        try {
            file_put_contents(
                $script,
                'process.stdout.write("NOT_A_PDF");'
            );

            $renderer = $this->renderer($script);

            $this->expectException(RenderingException::class);
            $this->expectExceptionMessage(
                'invalid PDF data'
            );

            $renderer->render('<p>Test</p>');
        } finally {
            @unlink($script);
        }
    }

    public function test_engine_timeout_is_handled(): void
    {
        $script = tempnam(
            sys_get_temp_dir(),
            'midadpdf-timeout-'
        );

        try {
            file_put_contents(
                $script,
                'setTimeout(() => {}, 10000);'
            );

            $renderer = $this->renderer(
                $script,
                'node',
                1
            );

            $this->expectException(RenderingException::class);
            $this->expectExceptionMessage(
                'MidadPDF process failed'
            );

            $renderer->render('<p>Test</p>');
        } finally {
            @unlink($script);
        }
    }

    public function test_error_code_with_stderr_warning(): void
    {
        $script = tempnam(
            sys_get_temp_dir(),
            'midadpdf-stderr-'
        );

        try {
            file_put_contents(
                $script,
                <<<'JS'
process.stderr.write("Node warning: test warning\n");
process.stderr.write(JSON.stringify({
    success: false,
    code: "TEST_ENGINE_FAILURE",
    message: "Controlled test failure"
}) + "\n");
process.exitCode = 1;
JS
            );

            $renderer = $this->renderer($script);

            try {
                $renderer->render('<p>Test</p>');

                $this->fail(
                    'Expected RenderingException'
                );
            } catch (RenderingException $exception) {
                $this->assertStringContainsString(
                    'TEST_ENGINE_FAILURE',
                    $exception->getMessage()
                );
            }
        } finally {
            @unlink($script);
        }
    }

}
