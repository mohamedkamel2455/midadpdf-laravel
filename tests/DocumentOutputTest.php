<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use Orchestra\Testbench\TestCase;
use MidadPDF\Facades\PDF;
use MidadPDF\MidadPDFServiceProvider;
use MidadPDF\Exceptions\RenderingException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use InvalidArgumentException;
use RuntimeException;
use FilesystemIterator;
use Mockery;

class DocumentOutputTest extends TestCase
{
    private ?string $directory = null;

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

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir()
            . '/midadpdf-output-'
            . bin2hex(random_bytes(8));

        mkdir($this->directory, 0700);
    }

    protected function tearDown(): void
    {
        if ($this->directory && is_dir($this->directory)) {
            foreach (
                new FilesystemIterator($this->directory)
                as $file
            ) {
                if ($file->isDir() && !$file->isLink()) {
                    rmdir($file->getPathname());
                } else {
                    unlink($file->getPathname());
                }
            }

            rmdir($this->directory);
        }

        parent::tearDown();
    }

    private function document()
    {
        return PDF::loadHTML(
            '<h1>MidadPDF Document Output</h1>'
        )->format('A4');
    }

    private function brokenDocument()
    {
        return PDF::loadHTML(
            '<img src="data:image/png;base64,AAAA">'
        )->strictResources();
    }

    private function assertPdf(string $content): void
    {
        $this->assertStringStartsWith('%PDF-', $content);

        $this->assertGreaterThan(1000, strlen($content));

        $this->assertStringEndsWith(
            '%%EOF',
            rtrim($content)
        );
    }

    public function test_binary_output(): void
    {
        $this->assertPdf($this->document()->output());
    }

    public function test_arabic_download(): void
    {
        $filename = 'عرض سعر.pdf';

        $response = $this->document()
            ->download($filename);

        $this->assertSame(200, $response->getStatusCode());

        $this->assertSame(
            'application/pdf',
            $response->headers->get('Content-Type')
        );

        $disposition = $response->headers->get(
            'Content-Disposition'
        );

        $this->assertStringContainsString(
            'attachment',
            $disposition
        );

        $this->assertStringContainsString(
            rawurlencode($filename),
            $disposition
        );

        $this->assertSame(
            (string) strlen($response->getContent()),
            $response->headers->get('Content-Length')
        );

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control')
        );

        $this->assertSame(
            'nosniff',
            $response->headers->get(
                'X-Content-Type-Options'
            )
        );

        $this->assertPdf($response->getContent());
    }

    public function test_stream_response(): void
    {
        $response = $this->document()
            ->stream('preview.pdf');

        $this->assertSame(200, $response->getStatusCode());

        $this->assertStringStartsWith(
            'inline',
            $response->headers->get('Content-Disposition')
        );

        $this->assertPdf($response->getContent());
    }

    public function test_invalid_download_filename(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->document()->download('../invalid.pdf');
    }

    public function test_atomic_replacement(): void
    {
        $path = $this->directory . '/document.pdf';

        file_put_contents($path, 'ORIGINAL');

        $document = $this->document();

        $this->assertSame(
            $document,
            $document->save($path)
        );

        $this->assertPdf(file_get_contents($path));

        clearstatcache(true, $path);

        if (DIRECTORY_SEPARATOR === '/') {
            $this->assertSame(
                0600,
                fileperms($path) & 0777
            );
        }

        $this->assertSame(
            [],
            glob($this->directory . '/.midadpdf-*.tmp')
        );
    }

    public function test_render_failure_preserves_file(): void
    {
        $path = $this->directory . '/original.pdf';

        file_put_contents($path, 'ORIGINAL');

        try {
            $this->brokenDocument()->save($path);

            $this->fail('Expected rendering failure.');

        } catch (RenderingException $exception) {
            $this->assertSame(
                'ORIGINAL',
                file_get_contents($path)
            );
        }
    }

    public function test_missing_parent_directory(): void
    {
        $this->expectException(RuntimeException::class);

        $this->document()->save(
            $this->directory . '/missing/document.pdf'
        );
    }

    public function test_directory_destination_rejected(): void
    {
        $this->expectException(RuntimeException::class);

        $this->document()->save($this->directory);
    }

    public function test_symlink_destination_rejected(): void
    {
        $original = $this->directory . '/original.pdf';

        $link = $this->directory . '/link.pdf';

        file_put_contents($original, 'ORIGINAL');

        if (!@symlink($original, $link)) {
            $this->markTestSkipped(
                'Symbolic links unavailable.'
            );
        }

        try {
            $this->document()->save($link);

            $this->fail('Symlink should be rejected.');

        } catch (RuntimeException $exception) {
            $this->assertSame(
                'ORIGINAL',
                file_get_contents($original)
            );

            $this->assertTrue(is_link($link));
        }
    }

    public function test_laravel_storage(): void
    {
        Storage::fake('midad-test');

        $document = $this->document();

        $this->assertSame(
            $document,
            $document->saveToDisk(
                'midad-test',
                'invoices/document.pdf'
            )
        );

        $disk = Storage::disk('midad-test');

        $disk->assertExists('invoices/document.pdf');

        $this->assertPdf(
            $disk->get('invoices/document.pdf')
        );

        $this->assertSame(
            'private',
            $disk->getVisibility('invoices/document.pdf')
        );
    }

    public function test_storage_path_validation(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->document()->saveToDisk(
            'local',
            '../outside.pdf'
        );
    }

    public function test_storage_write_failure(): void
    {
        $disk = Mockery::mock(Filesystem::class);

        $disk->shouldReceive('put')
            ->once()
            ->with(
                'document.pdf',
                Mockery::on(
                    fn ($content) =>
                        str_starts_with($content, '%PDF-')
                ),
                ['visibility' => 'private']
            )
            ->andReturn(false);

        Storage::shouldReceive('disk')
            ->once()
            ->with('midad-failure')
            ->andReturn($disk);

        $this->expectException(RuntimeException::class);

        $this->document()->saveToDisk(
            'midad-failure',
            'document.pdf'
        );
    }

    public function test_storage_render_failure(): void
    {
        Storage::fake('midad-original');

        $disk = Storage::disk('midad-original');

        $disk->put('document.pdf', 'ORIGINAL');

        try {
            $this->brokenDocument()->saveToDisk(
                'midad-original',
                'document.pdf'
            );

            $this->fail('Expected rendering failure.');

        } catch (RenderingException $exception) {
            $this->assertSame(
                'ORIGINAL',
                $disk->get('document.pdf')
            );
        }
    }
}
