<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Services\SvgValidator;
use MidadPDF\Services\AssetManager;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class SvgValidatorTest extends TestCase
{
    private static function svg(string $body): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg"'
            . ' width="240" height="80"'
            . ' viewBox="0 0 240 80">'
            . $body
            . '</svg>';
    }

    public function test_valid_svg(): void
    {
        $svg = self::svg(
            '<rect width="240" height="80"'
            . ' fill="#174A7E"/>'
        );

        $this->assertSame(
            [240, 80],
            SvgValidator::validate($svg)
        );
    }

    public function test_viewbox_dimensions(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"'
            . ' viewBox="0 0 200 100">'
            . '<circle cx="50" cy="50" r="20"/>'
            . '</svg>';

        $this->assertSame(
            [200, 100],
            SvgValidator::validate($svg)
        );
    }

    public static function unsafeSvg(): array
    {
        return [
            'script' => [
                self::svg('<script>alert(1)</script>')
            ],
            'event' => [
                self::svg('<rect onload="alert(1)"/>')
            ],
            'external image' => [
                self::svg(
                    '<image href="https://example.com/a.png"/>'
                )
            ],
            'foreign object' => [
                self::svg('<foreignObject/>')
            ],
            'style element' => [
                self::svg('<style>rect{fill:red}</style>')
            ],
            'style attribute' => [
                self::svg('<rect style="fill:red"/>')
            ],
            'external paint' => [
                self::svg(
                    '<rect fill="url(https://example.com/a)"/>'
                )
            ],
            'external use' => [
                self::svg(
                    '<use href="https://example.com/a.svg"/>'
                )
            ],
            'doctype' => [
                '<!DOCTYPE svg>' . self::svg('<rect/>')
            ],
            'entity' => [
                '<!DOCTYPE svg [<!ENTITY x "test">]>'
                . self::svg('<title>&x;</title>')
            ],
            'invalid xml' => [
                '<svg><rect></svg>'
            ],
            'wrong namespace' => [
                '<svg xmlns="https://example.com"/>'
            ],
            'oversized dimensions' => [
                '<svg xmlns="http://www.w3.org/2000/svg"'
                . ' width="9000" height="9000"/>'
            ],
            'animation' => [
                self::svg('<animate/>')
            ],
            'processing instruction' => [
                '<?xml-stylesheet href="external.css"?>'
                . self::svg('<rect/>')
            ],
        ];
    }

    #[DataProvider('unsafeSvg')]
    public function test_reject_unsafe_svg(
        string $svg
    ): void {

        $this->expectException(RuntimeException::class);

        SvgValidator::validate($svg);
    }

    public function test_register_svg_asset(): void
    {
        $manager = new AssetManager();

        $manager->register(
            'vector',
            __DIR__ . '/fixtures/assets/vector.svg'
        );

        $this->assertStringStartsWith(
            'data:image/svg+xml;base64,',
            $manager->uri('vector')
        );

        $this->assertSame(
            'image/svg+xml',
            $manager->metadata('vector')['mime']
        );

        $this->assertSame(
            240,
            $manager->metadata('vector')['width']
        );
    }
}
