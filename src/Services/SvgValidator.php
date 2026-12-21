<?php

declare(strict_types=1);

namespace MidadPDF\Services;

use DOMDocument;
use DOMElement;
use RuntimeException;

final class SvgValidator
{
    private const ELEMENTS = [
        'svg', 'g', 'path', 'rect', 'circle',
        'ellipse', 'line', 'polyline', 'polygon',
        'title', 'desc',
    ];

    private const ATTRIBUTES = [
        'width', 'height', 'viewBox',
        'x', 'y', 'x1', 'y1', 'x2', 'y2',
        'cx', 'cy', 'r', 'rx', 'ry',
        'd', 'points', 'transform',
        'fill', 'stroke', 'stroke-width',
        'opacity', 'fill-opacity', 'stroke-opacity',
        'fill-rule', 'stroke-linecap',
        'stroke-linejoin', 'stroke-miterlimit',
        'stroke-dasharray', 'stroke-dashoffset',
        'preserveAspectRatio',
    ];

    public static function validate(string $content): array
    {
        if (
            strlen($content) > 512 * 1024
            || preg_match('/<!DOCTYPE|<!ENTITY/i', $content)
        ) {
            throw new RuntimeException(
                'Unsafe or oversized SVG.'
            );
        }

        $document = new DOMDocument();

        $loaded = @$document->loadXML(
            $content,
            LIBXML_NONET
        );

        if (!$loaded || $document->doctype !== null) {
            throw new RuntimeException('Invalid SVG XML.');
        }

        $root = $document->documentElement;

        if (
            !$root instanceof DOMElement
            || $root->localName !== 'svg'
            || $root->namespaceURI !==
                'http://www.w3.org/2000/svg'
        ) {
            throw new RuntimeException(
                'Invalid SVG root element.'
            );
        }

        $xpath = new \DOMXPath($document);

        if ($xpath->query('//processing-instruction()')->length) {
            throw new RuntimeException(
                'SVG processing instructions are forbidden.'
            );
        }

        $elements = $document->getElementsByTagName('*');

        if ($elements->length > 5000) {
            throw new RuntimeException(
                'SVG element limit exceeded.'
            );
        }

        foreach ($elements as $element) {

            if (
                $element->namespaceURI !==
                    'http://www.w3.org/2000/svg'
                || !in_array(
                    $element->localName,
                    self::ELEMENTS,
                    true
                )
            ) {
                throw new RuntimeException(
                    'Unsupported SVG element: '
                    . $element->localName
                );
            }

            foreach ($element->attributes as $attribute) {

                if (
                    $attribute->namespaceURI !== null
                    || !in_array(
                        $attribute->name,
                        self::ATTRIBUTES,
                        true
                    )
                ) {
                    throw new RuntimeException(
                        'Unsupported SVG attribute: '
                        . $attribute->name
                    );
                }

                $value = $attribute->value;

                if (
                    strlen($value) > 100000
                    || preg_match(
                        '/url\s*\(|javascript\s*:|'
                        . 'data\s*:|https?\s*:|'
                        . 'file\s*:|\\\\/i',
                        $value
                    )
                ) {
                    throw new RuntimeException(
                        'Unsafe SVG attribute value.'
                    );
                }
            }
        }

        $width = self::dimension(
            $root->getAttribute('width')
        );

        $height = self::dimension(
            $root->getAttribute('height')
        );

        if ($width === null || $height === null) {

            $viewBox = preg_split(
                '/[\s,]+/',
                trim($root->getAttribute('viewBox'))
            );

            if (
                count($viewBox) !== 4
                || count(array_filter(
                    $viewBox,
                    'is_numeric'
                )) !== 4
            ) {
                throw new RuntimeException(
                    'SVG requires dimensions or viewBox.'
                );
            }

            $width ??= (float) $viewBox[2];
            $height ??= (float) $viewBox[3];
        }

        if (
            !is_finite($width)
            || !is_finite($height)
            || $width < 1
            || $height < 1
            || $width > 8000
            || $height > 8000
            || $width * $height > 16000000
        ) {
            throw new RuntimeException(
                'SVG dimensions exceed limits.'
            );
        }

        return [
            (int) ceil($width),
            (int) ceil($height),
        ];
    }

    private static function dimension(
        string $value
    ): ?float {

        if (!preg_match(
            '/^(\d+(?:\.\d+)?)(?:px)?$/D',
            trim($value),
            $matches
        )) {
            return null;
        }

        return (float) $matches[1];
    }
}
