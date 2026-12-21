<?php

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\MidadPDFServiceProvider;

class TableComponentV2Test extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [MidadPDFServiceProvider::class];
    }

    private function renderTable(array $data): string
    {
        return view('midadpdf::components.table', $data)->render();
    }

    public function test_legacy_table_compatibility(): void
    {
        $html = $this->renderTable([
            'columns' => [
                ['key' => 'name', 'label' => 'Name'],
                ['key' => 'price', 'label' => 'Price', 'numeric' => true],
            ],
            'rows' => [
                ['name' => 'Service', 'price' => 150],
            ],
        ]);

        $this->assertStringContainsString('Service', $html);
        $this->assertStringContainsString('150', $html);
        $this->assertStringContainsString('md-number', $html);
    }

    public function test_custom_alignment(): void
    {
        $html = $this->renderTable([
            'columns' => [
                ['key' => 'name', 'label' => 'Name', 'align' => 'center'],
                ['key' => 'price', 'label' => 'Price', 'numeric' => true, 'align' => 'end'],
            ],
            'rows' => [
                ['name' => 'Item', 'price' => 250],
            ],
        ]);

        $this->assertStringContainsString('md-center', $html);
        $this->assertStringContainsString('md-end', $html);
        $this->assertStringContainsString('md-number', $html);
    }

    public function test_empty_message(): void
    {
        $html = $this->renderTable([
            'columns' => [
                ['key' => 'a', 'label' => 'A'],
                ['key' => 'b', 'label' => 'B'],
                ['key' => 'c', 'label' => 'C'],
            ],
            'rows' => [],
            'emptyMessage' => 'No records',
        ]);

        $this->assertStringContainsString('No records', $html);
        $this->assertStringContainsString('colspan="3"', $html);
        $this->assertStringContainsString('md-table-empty', $html);
    }

    public function test_empty_table_without_message(): void
    {
        $html = $this->renderTable([
            'columns' => [
                ['key' => 'name', 'label' => 'Name'],
            ],
            'rows' => [],
        ]);

        $this->assertStringNotContainsString('md-table-empty', $html);
    }

    public function test_html_escaping(): void
    {
        $html = $this->renderTable([
            'columns' => [
                ['key' => 'name', 'label' => '<script>alert(1)</script>'],
            ],
            'rows' => [
                ['name' => '<img src=x onerror=alert(1)>'],
            ],
        ]);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_arabic_empty_message(): void
    {
        $html = $this->renderTable([
            'columns' => [
                ['key' => 'description', 'label' => 'الوصف'],
            ],
            'rows' => [],
            'emptyMessage' => 'لا توجد بيانات',
        ]);

        $this->assertStringContainsString('لا توجد بيانات', $html);
    }
}
