<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use Symfony\Component\Process\Process;

class RealInvoicePaginationTest extends TestCase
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

    public function test_real_invoices_generate_without_losing_items(): void
    {
        foreach (['en', 'ar'] as $language) {
            $arabic = $language === 'ar';

            $items = [];

            for ($i = 1; $i <= 120; $i++) {
                $items[] = [
                    'description' => sprintf(
                        'INVOICE-ITEM-%03d',
                        $i
                    ),
                    'quantity' => 1,
                    'unit_price' => '100.00',
                    'total' => '100.00',
                ];
            }

            $data = [
                'language' => $language,
                'direction' => $arabic ? 'rtl' : 'ltr',
                'company' => [
                    'name' => $arabic ? 'شركة مداد' : 'Midad Company',
                    'address' => $arabic ? 'الرياض' : 'Riyadh',
                ],
                'customer' => [
                    'name' => $arabic ? 'شركة العميل' : 'Customer Company',
                ],
                'invoice' => [
                    'number' => 'INV-PAGINATION-120',
                    'date' => '2026-12-21',
                    'currency' => 'SAR',
                ],
                'items' => $items,
                'totals' => [
                    'subtotal' => '12000.00',
                    'tax' => '1800.00',
                    'total' => '13800.00',
                ],
                'signatures' => [
                    [
                        'label' => 'SIGNATURE-ACCOUNTANT',
                        'name' => 'PERSON-ACCOUNTANT',
                    ],
                    [
                        'label' => 'SIGNATURE-MANAGER',
                        'name' => 'PERSON-MANAGER',
                    ],
                ],
            ];

            $bytes = PDF::template('invoice', $data)
                ->format('A4')
                ->output();

            $this->assertStringStartsWith('%PDF-', $bytes);

            $directory = sys_get_temp_dir()
                . '/midadpdf-real-invoice-pagination';

            if (!is_dir($directory)) {
                mkdir($directory, 0775, true);
            }

            $filename = $directory . '/invoice-' . $language . '.pdf';

            file_put_contents($filename, $bytes);

            $process = new Process([
                'pdftotext',
                '-layout',
                $filename,
                '-',
            ]);

            $process->mustRun();

            $text = $process->getOutput();

            for ($i = 1; $i <= 120; $i++) {
                $marker = sprintf('INVOICE-ITEM-%03d', $i);

                $this->assertSame(
                    1,
                    substr_count($text, $marker),
                    "Missing or duplicated: $marker ($language)"
                );
            }

            foreach ([
                'SIGNATURE-ACCOUNTANT',
                'SIGNATURE-MANAGER',
                'PERSON-ACCOUNTANT',
                'PERSON-MANAGER',
            ] as $marker) {
                $this->assertSame(
                    1,
                    substr_count($text, $marker),
                    "Missing or duplicated: $marker ($language)"
                );
            }

            $this->assertStringContainsString(
                '13800.00',
                $text
            );

            echo PHP_EOL
                . strtoupper($language)
                . " REAL INVOICE: PASS"
                . PHP_EOL
                . "PDF: $filename"
                . PHP_EOL;
        }
    }
}
