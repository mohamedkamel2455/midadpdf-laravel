<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use MidadPDF\Services\ImageOptimizer;
use MidadPDF\Services\AssetManager;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use InvalidArgumentException;
use RuntimeException;

final class ImageOptimizerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!extension_loaded('gd')) {
            $this->markTestSkipped('GD is optional.');
        }
    }

    private function fixture(string $name): string
    {
        return __DIR__
            . '/fixtures/optimization/'
            . $name;
    }

    public function test_jpeg_resize(): void
    {
        $result = ImageOptimizer::optimize(
            $this->fixture('large.jpg'),
            1200,
            900,
            85
        );

        $this->assertSame(1200, $result['width']);
        $this->assertSame(900, $result['height']);

        $this->assertSame(
            'image/jpeg',
            $result['mime']
        );

        $this->assertLessThan(
            $result['original_size'],
            $result['size']
        );
    }

    public function test_no_upscaling(): void
    {
        $result = ImageOptimizer::optimize(
            $this->fixture('small.jpg'),
            1600,
            1200
        );

        $this->assertSame(100, $result['width']);
        $this->assertSame(50, $result['height']);
    }

    public function test_preserve_aspect_ratio(): void
    {
        $result = ImageOptimizer::optimize(
            $this->fixture('large.jpg'),
            1000,
            600
        );

        $this->assertSame(800, $result['width']);
        $this->assertSame(600, $result['height']);
    }

    public function test_jpeg_quality(): void
    {
        $high = ImageOptimizer::optimize(
            $this->fixture('large.jpg'),
            1200,
            900,
            95
        );

        $low = ImageOptimizer::optimize(
            $this->fixture('large.jpg'),
            1200,
            900,
            40
        );

        $this->assertLessThan(
            $high['size'],
            $low['size']
        );
    }

    public function test_png_transparency(): void
    {
        $result = ImageOptimizer::optimize(
            $this->fixture('transparent.png'),
            600,
            400
        );

        $this->assertSame(600, $result['width']);
        $this->assertSame(400, $result['height']);

        $image = imagecreatefromstring(
            $result['content']
        );

        $this->assertInstanceOf(
            \GdImage::class,
            $image
        );

        $corner = imagecolorsforindex(
            $image,
            imagecolorat($image, 0, 0)
        );

        $center = imagecolorsforindex(
            $image,
            imagecolorat($image, 300, 200)
        );

        $this->assertSame(127, $corner['alpha']);
        $this->assertSame(0, $center['alpha']);

        imagedestroy($image);
    }

    public function test_original_file_unchanged(): void
    {
        $path = $this->fixture('large.jpg');

        $before = hash_file('sha256', $path);

        ImageOptimizer::optimize(
            $path, 800, 600, 70
        );

        $this->assertSame(
            $before,
            hash_file('sha256', $path)
        );
    }

    public static function orientations(): array
    {
        return [
            [1, 400, 200, 'red'],
            [2, 400, 200, 'green'],
            [3, 400, 200, 'yellow'],
            [4, 400, 200, 'blue'],
            [5, 200, 400, 'red'],
            [6, 200, 400, 'blue'],
            [7, 200, 400, 'yellow'],
            [8, 200, 400, 'green'],
        ];
    }

    #[DataProvider('orientations')]
    public function test_exif_orientation(
        int $orientation,
        int $width,
        int $height,
        string $expected
    ): void {

        if (!function_exists('exif_read_data')) {
            $this->markTestSkipped('EXIF unavailable.');
        }

        $result = ImageOptimizer::optimize(
            $this->fixture(
                'orientation-' . $orientation . '.jpg'
            ),
            800,
            800,
            100
        );

        $this->assertSame($width, $result['width']);
        $this->assertSame($height, $result['height']);

        $image = imagecreatefromstring(
            $result['content']
        );

        $color = imagecolorsforindex(
            $image,
            imagecolorat($image, 20, 20)
        );

        $colors = [
            'red' => [255, 0, 0],
            'green' => [0, 128, 0],
            'blue' => [0, 0, 255],
            'yellow' => [255, 255, 0],
        ];

        [$r, $g, $b] = $colors[$expected];

        $this->assertEqualsWithDelta(
            $r, $color['red'], 20
        );

        $this->assertEqualsWithDelta(
            $g, $color['green'], 20
        );

        $this->assertEqualsWithDelta(
            $b, $color['blue'], 20
        );

        imagedestroy($image);
    }

    public static function invalidOptions(): array
    {
        return [
            [0, 800, 85, 6],
            [800, 0, 85, 6],
            [9000, 800, 85, 6],
            [800, 800, 0, 6],
            [800, 800, 101, 6],
            [800, 800, 85, 10],
        ];
    }

    #[DataProvider('invalidOptions')]
    public function test_invalid_options(
        int $width,
        int $height,
        int $quality,
        int $compression
    ): void {

        $this->expectException(
            InvalidArgumentException::class
        );

        ImageOptimizer::optimize(
            $this->fixture('small.jpg'),
            $width,
            $height,
            $quality,
            $compression
        );
    }

    public function test_reject_invalid_image(): void
    {
        $this->expectException(RuntimeException::class);

        ImageOptimizer::optimize(
            __DIR__ . '/fixtures/assets/invalid.png'
        );
    }

    public function test_reject_svg_optimization(): void
    {
        $this->expectException(RuntimeException::class);

        ImageOptimizer::optimize(
            __DIR__ . '/fixtures/assets/vector.svg'
        );
    }

    public function test_webp_capability(): void
    {
        $path = __DIR__
            . '/fixtures/assets/stamp.webp';

        if (
            empty(gd_info()['WebP Support'])
            || !function_exists('imagewebp')
        ) {
            $this->expectException(
                RuntimeException::class
            );

            $this->expectExceptionMessage(
                'WebP optimization requires GD WebP support.'
            );

            ImageOptimizer::optimize($path);

            return;
        }

        $result = ImageOptimizer::optimize(
            $path,
            120,
            40
        );

        $this->assertSame(
            'image/webp',
            $result['mime']
        );

        $this->assertSame(120, $result['width']);
        $this->assertSame(40, $result['height']);
    }

    public function test_optimized_asset_registration(): void
    {
        $manager = new AssetManager();

        $manager->registerOptimized(
            'photo',
            $this->fixture('large.jpg'),
            800,
            600,
            75
        );

        $meta = $manager->metadata('photo');

        $this->assertTrue($meta['optimized']);
        $this->assertSame(800, $meta['width']);
        $this->assertSame(600, $meta['height']);

        $this->assertSame(
            $meta['size'],
            $manager->totalBytes()
        );

        $this->assertStringStartsWith(
            'data:image/jpeg;base64,',
            $manager->uri('photo')
        );
    }

    public function test_replace_optimized_asset(): void
    {
        $manager = new AssetManager();

        $manager->registerOptimized(
            'photo',
            $this->fixture('large.jpg'),
            800,
            600
        );

        $manager->registerOptimized(
            'photo',
            $this->fixture('small.jpg')
        );

        $this->assertSame(1, $manager->count());

        $this->assertSame(
            $manager->metadata('photo')['size'],
            $manager->totalBytes()
        );
    }
}
