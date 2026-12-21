<?php

declare(strict_types=1);

namespace MidadPDF\Services;

use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

final class PreviewResponse
{
    public static function validateFilename(
        string $filename
    ): void {
        if (
            trim($filename) === '' ||
            str_contains($filename, '/') ||
            str_contains($filename, '\\') ||
            preg_match('/[\x00-\x1F\x7F]/', $filename)
        ) {
            throw new InvalidArgumentException(
                'Invalid PDF filename.'
            );
        }
    }

    public static function make(
        string $pdf,
        string $filename,
        string $locale
    ): Response {
        self::validateFilename($filename);

        $locale = strtolower(
            str_replace('_', '-', $locale)
        );

        $arabic = explode('-', $locale)[0] === 'ar';

        $labels = $arabic ? [
            'previous' => 'السابق',
            'next' => 'التالي',
            'zoom_in' => 'تكبير',
            'zoom_out' => 'تصغير',
            'fit' => 'ملاءمة العرض',
            'download' => 'تحميل',
            'print' => 'فتح للطباعة',
            'loading' => 'جارٍ تحميل المستند...',
            'error' => 'تعذر عرض المستند. يمكنك تحميل الملف.',
            'page' => 'الصفحة',
        ] : [
            'previous' => 'Previous',
            'next' => 'Next',
            'zoom_in' => 'Zoom in',
            'zoom_out' => 'Zoom out',
            'fit' => 'Fit width',
            'download' => 'Download',
            'print' => 'Open for printing',
            'loading' => 'Loading document...',
            'error' => 'Unable to display PDF. You can download it.',
            'page' => 'Page',
        ];

        $html = view('midadpdf::viewer.preview', [
            'filename' => $filename,
            'encoded' => base64_encode($pdf),
            'locale' => $arabic ? 'ar' : 'en',
            'direction' => $arabic ? 'rtl' : 'ltr',
            'labels' => $labels,
            'assetBase' => asset('vendor/midadpdf/viewer'),
        ])->render();

        return new Response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' =>
                "default-src 'none'; "
                . "script-src 'self' 'wasm-unsafe-eval'; "
                . "style-src 'self'; "
                . "worker-src 'self' blob:; "
                . "connect-src 'self' blob:; "
                . "font-src 'self' data: blob:; "
                . "img-src 'self' data: blob:; "
                . "object-src 'none'; "
                . "base-uri 'none'; "
                . "form-action 'none'; "
                . "frame-ancestors 'self';",
        ]);
    }
}
