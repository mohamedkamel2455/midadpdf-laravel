<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;

final class OptimizedAssetRenderingTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [MidadPDFServiceProvider::class];
    }

    protected function defineEnvironment($app)
    {
        $app['config']->set(
            'midadpdf.engine_path',
            dirname(__DIR__, 2) . '/core/dist/cli.js'
        );
    }

    public function test_optimized_pdf_rendering(): void
    {
        if (!extension_loaded('gd')) {
            $this->markTestSkipped('GD is optional.');
        }

        $path = __DIR__
            . '/fixtures/optimization/large.jpg';

        $html = '<html><body>'
            . '<h1>IMAGE-OPTIMIZATION-TEST</h1>'
            . '<img src="midad://asset/photo"'
            . ' style="width:160mm;height:120mm;">'
            . '</body></html>';

        $document = PDF::loadHTML($html)
            ->registerOptimizedAsset(
                'photo',
                $path,
                800,
                600,
                75
            )
            ->format('A4')
            ->margin(15);

        $metadata = $document->assetMetadata('photo');

        $this->assertSame(
            800,
            $metadata['width']
        );

        $this->assertSame(
            600,
            $metadata['height']
        );

        $this->assertLessThan(
            $metadata['original_size'],
            $metadata['size']
        );

        $optimized = $document->output();

        $this->assertStringStartsWith(
            '%PDF-',
            $optimized
        );

        $directory = dirname(__DIR__, 3)
            . '/output/optimization';

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $this->assertSame(
            strlen($optimized),
            file_put_contents(
                $directory . '/optimized.pdf',
                $optimized
            )
        );

        $original = PDF::loadHTML(
            str_replace(
                'midad://asset/photo',
                'data:image/jpeg;base64,'
                    . base64_encode(
                        file_get_contents($path)
                    ),
                $html
            )
        )
            ->format('A4')
            ->margin(15)
            ->output();

        $this->assertStringStartsWith(
            '%PDF-',
            $original
        );

        $this->assertSame(
            strlen($original),
            file_put_contents(
                $directory . '/original.pdf',
                $original
            )
        );
    }
}
