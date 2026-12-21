<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use InvalidArgumentException;

final class CustomPaperSizeTest extends TestCase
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

    public static function dimensions(): array
    {
        return [
            'millimeters' => [80, 200, 'mm'],
            'centimeters' => [18, 24, 'cm'],
            'inches' => [4, 6, 'in'],
            'pixels' => [600, 800, 'px'],
        ];
    }

    private function savePdf(
        string $name,
        string $pdf
    ): void {

        $directory = dirname(__DIR__, 3)
            . '/output/custom-paper';

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $this->assertStringStartsWith('%PDF-', $pdf);

        $this->assertGreaterThan(1000, strlen($pdf));

        $this->assertSame(
            strlen($pdf),
            file_put_contents(
                $directory . '/' . $name . '.pdf',
                $pdf
            )
        );
    }

    #[DataProvider('dimensions')]
    public function test_custom_dimensions(
        float $width,
        float $height,
        string $unit
    ): void {

        $pdf = PDF::loadHTML(
            '<html><body>'
            . '<h2>MidadPDF</h2>'
            . '<p>Custom paper size</p>'
            . '</body></html>'
        )
            ->paperSize($width, $height, $unit)
            ->margin(5)
            ->output();

        $this->savePdf($unit, $pdf);
    }

    public static function invalidDimensions(): array
    {
        return [
            'zero' => [0, 200, 'mm'],
            'negative' => [-80, 200, 'mm'],
            'too large' => [2000, 200, 'mm'],
            'invalid unit' => [80, 200, 'kg'],
            'too small' => [1, 200, 'mm'],
            'infinite' => [INF, 200, 'mm'],
        ];
    }

    #[DataProvider('invalidDimensions')]
    public function test_invalid_dimensions(
        float $width,
        float $height,
        string $unit
    ): void {

        $this->expectException(
            InvalidArgumentException::class
        );

        PDF::loadHTML('<p>Test</p>')
            ->paperSize($width, $height, $unit);
    }

    public function test_standard_format_reset(): void
    {
        $pdf = PDF::loadHTML('<h1>Standard A4</h1>')
            ->paperSize(80, 200)
            ->format('A4')
            ->margin(15)
            ->output();

        $this->savePdf('reset-a4', $pdf);
    }

    public function test_custom_landscape(): void
    {
        $pdf = PDF::loadHTML('<h1>Landscape</h1>')
            ->paperSize(100, 200)
            ->orientation('landscape')
            ->margin(5)
            ->output();

        $this->savePdf('landscape', $pdf);
    }
}
