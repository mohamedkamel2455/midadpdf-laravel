<?php

declare(strict_types=1);

namespace MidadPDF\Services;

use InvalidArgumentException;
use RuntimeException;

final class AtomicPdfWriter
{
    public static function write(
        string $path,
        string $pdf
    ): void {
        if (
            trim($path) === '' ||
            str_contains($path, '://') ||
            str_ends_with($path, DIRECTORY_SEPARATOR) ||
            preg_match('/[\x00-\x1F\x7F]/', $path)
        ) {
            throw new InvalidArgumentException(
                'Invalid PDF destination.'
            );
        }

        $directory = realpath(dirname($path));

        if (
            $directory === false ||
            !is_dir($directory) ||
            !is_writable($directory)
        ) {
            throw new RuntimeException(
                'PDF destination directory is unavailable.'
            );
        }

        $target = $directory
            . DIRECTORY_SEPARATOR
            . basename($path);

        if (
            is_link($target) ||
            (file_exists($target) && !is_file($target))
        ) {
            throw new RuntimeException(
                'Invalid PDF destination file.'
            );
        }

        if (!str_starts_with($pdf, '%PDF-')) {
            throw new RuntimeException(
                'Invalid PDF content.'
            );
        }

        $temporary = $directory
            . DIRECTORY_SEPARATOR
            . '.midadpdf-'
            . bin2hex(random_bytes(16))
            . '.tmp';

        $handle = @fopen($temporary, 'x+b');

        if ($handle === false) {
            throw new RuntimeException(
                'Unable to create temporary PDF file.'
            );
        }

        try {
            if (!@chmod($temporary, 0600)) {
                throw new RuntimeException(
                    'Unable to protect temporary PDF file.'
                );
            }

            $length = strlen($pdf);
            $offset = 0;

            while ($offset < $length) {
                $written = @fwrite(
                    $handle,
                    substr($pdf, $offset, 1048576)
                );

                if ($written === false || $written === 0) {
                    throw new RuntimeException(
                        'Incomplete PDF write.'
                    );
                }

                $offset += $written;
            }

            if (!fflush($handle)) {
                throw new RuntimeException(
                    'Unable to flush PDF content.'
                );
            }

            if (!fsync($handle)) {
                throw new RuntimeException(
                    'Unable to synchronize PDF file.'
                );
            }

            if (!fclose($handle)) {
                throw new RuntimeException(
                    'Unable to close PDF file.'
                );
            }

            $handle = null;

            if (!@rename($temporary, $target)) {
                throw new RuntimeException(
                    'Unable to replace PDF destination.'
                );
            }

        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }

            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }
}
