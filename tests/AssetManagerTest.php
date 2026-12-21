<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Services\AssetManager;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use InvalidArgumentException;
use RuntimeException;

final class AssetManagerTest extends TestCase
{
    private function fixture(string $name): string
    {
        return __DIR__ . '/fixtures/assets/' . $name;
    }

    public static function imageFormats(): array
    {
        return [
            ['logo.png', 'image/png'],
            ['signature.jpg', 'image/jpeg'],
            ['stamp.webp', 'image/webp'],
        ];
    }

    #[DataProvider('imageFormats')]
    public function test_register_image(
        string $file,
        string $mime
    ): void {

        $manager = new AssetManager();

        $manager->register(
            'image',
            $this->fixture($file)
        );

        $this->assertTrue($manager->has('image'));

        $this->assertStringStartsWith(
            'data:' . $mime . ';base64,',
            $manager->uri('image')
        );

        $this->assertSame(
            $mime,
            $manager->metadata('image')['mime']
        );

        $this->assertSame(
            240,
            $manager->metadata('image')['width']
        );

        $this->assertSame(
            80,
            $manager->metadata('image')['height']
        );
    }

    public function test_resolve_html_reference(): void
    {
        $manager = new AssetManager();

        $manager->register(
            'logo',
            $this->fixture('logo.png')
        );

        $html = $manager->resolve(
            '<img src="midad://asset/logo">'
        );

        $this->assertStringContainsString(
            $manager->uri('logo'),
            $html
        );

        $this->assertStringNotContainsString(
            'midad://asset/',
            $html
        );
    }

    public function test_resolve_css_reference(): void
    {
        $manager = new AssetManager();

        $manager->register(
            'logo',
            $this->fixture('logo.png')
        );

        $html = $manager->resolve(
            '<div style="background-image:'
            . 'url(midad://asset/logo)"></div>'
        );

        $this->assertStringContainsString(
            $manager->uri('logo'),
            $html
        );
    }

    public function test_multiple_references(): void
    {
        $manager = new AssetManager();

        $manager->register(
            'logo',
            $this->fixture('logo.png')
        );

        $html = $manager->resolve(
            '<img src="midad://asset/logo">'
            . '<img src="midad://asset/logo">'
        );

        $this->assertSame(
            2,
            substr_count(
                $html,
                $manager->uri('logo')
            )
        );
    }

    public function test_reject_missing_asset(): void
    {
        $manager = new AssetManager();

        $this->expectException(RuntimeException::class);

        $manager->resolve(
            '<img src="midad://asset/missing">'
        );
    }

    public function test_reject_missing_file(): void
    {
        $manager = new AssetManager();

        $this->expectException(RuntimeException::class);

        $manager->register(
            'missing',
            $this->fixture('missing.png')
        );
    }

    public function test_reject_invalid_image(): void
    {
        $manager = new AssetManager();

        $this->expectException(RuntimeException::class);

        $manager->register(
            'invalid',
            $this->fixture('invalid.png')
        );
    }

    public function test_reject_invalid_name(): void
    {
        $manager = new AssetManager();

        $this->expectException(
            InvalidArgumentException::class
        );

        $manager->register(
            '../logo',
            $this->fixture('logo.png')
        );
    }

    public function test_reject_invalid_reference(): void
    {
        $manager = new AssetManager();

        $this->expectException(RuntimeException::class);

        $manager->resolve(
            '<img src="midad://asset/../secret">'
        );
    }

    public function test_reject_excessive_dimensions(): void
    {
        $manager = new AssetManager();

        $this->expectException(RuntimeException::class);

        $manager->register(
            'large',
            $this->fixture('oversized-dimensions.png')
        );
    }

    public function test_replace_asset(): void
    {
        $manager = new AssetManager();

        $manager->register(
            'image',
            $this->fixture('logo.png')
        );

        $manager->register(
            'image',
            $this->fixture('signature.jpg')
        );

        $this->assertSame(1, $manager->count());

        $this->assertSame(
            filesize($this->fixture('signature.jpg')),
            $manager->totalBytes()
        );

        $this->assertSame(
            'image/jpeg',
            $manager->metadata('image')['mime']
        );
    }

    public function test_remove_asset(): void
    {
        $manager = new AssetManager();

        $manager->register(
            'logo',
            $this->fixture('logo.png')
        );

        $manager->remove('logo');

        $this->assertFalse($manager->has('logo'));

        $this->assertSame(0, $manager->count());

        $this->assertSame(0, $manager->totalBytes());
    }

    public function test_independent_registries(): void
    {
        $first = new AssetManager();
        $second = new AssetManager();

        $first->register(
            'logo',
            $this->fixture('logo.png')
        );

        $this->assertTrue($first->has('logo'));

        $this->assertFalse($second->has('logo'));
    }

    public function test_preserve_unrelated_html(): void
    {
        $manager = new AssetManager();

        $html = '<h1>MidadPDF</h1>';

        $this->assertSame(
            $html,
            $manager->resolve($html)
        );
    }
}
