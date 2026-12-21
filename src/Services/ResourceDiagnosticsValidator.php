<?php

declare(strict_types=1);

namespace MidadPDF\Services;

use MidadPDF\Exceptions\RenderingException;

final class ResourceDiagnosticsValidator
{
    private const REGIONS = [
        'body',
        'header',
        'footer',
    ];

    private const COUNTERS = [
        'images' => [
            'total',
            'loaded',
            'failed',
        ],
        'fonts' => [
            'total',
            'loaded',
            'failed',
            'unused',
        ],
    ];

    private static function invalid(string $reason): never
    {
        throw new RenderingException(
            'MIDADPDF_DIAGNOSTICS_INVALID: ' . $reason
        );
    }

    public static function validate(array $data): void
    {
        self::validateReport($data);

        // Preserve compatibility with earlier Core versions.
        if (!array_key_exists('regions', $data)) {
            return;
        }

        $regions = $data['regions'];

        if (
            !is_array($regions)
            || !isset($regions['body'])
            || count($regions) > 3
        ) {
            self::invalid('Invalid resource regions.');
        }

        $totals = [
            'images' => [
                'total' => 0,
                'loaded' => 0,
                'failed' => 0,
            ],
            'fonts' => [
                'total' => 0,
                'loaded' => 0,
                'failed' => 0,
                'unused' => 0,
            ],
            'blockedResources' => 0,
            'failedRequests' => 0,
        ];

        $expectedIssues = [];

        foreach (self::REGIONS as $region) {

            if (!array_key_exists($region, $regions)) {
                continue;
            }

            $report = $regions[$region];

            if (
                !is_array($report)
                || array_key_exists('regions', $report)
            ) {
                self::invalid('Invalid regional report.');
            }

            self::validateReport($report, $region);

            foreach (self::COUNTERS as $group => $keys) {

                foreach ($keys as $key) {

                    $totals[$group][$key] +=
                        $report[$group][$key];
                }
            }

            $totals['blockedResources'] +=
                $report['blockedResources'];

            $totals['failedRequests'] +=
                $report['failedRequests'];

            foreach ($report['issues'] as $issue) {

                if (count($expectedIssues) < 100) {
                    $expectedIssues[] = $issue;
                }
            }
        }

        foreach (array_keys($regions) as $region) {

            if (!in_array($region, self::REGIONS, true)) {
                self::invalid('Unknown resource region.');
            }
        }

        foreach (self::COUNTERS as $group => $keys) {

            foreach ($keys as $key) {

                if (
                    $data[$group][$key]
                    !== $totals[$group][$key]
                ) {
                    self::invalid(
                        'Regional counter mismatch.'
                    );
                }
            }
        }

        foreach ([
            'blockedResources',
            'failedRequests',
        ] as $key) {

            if ($data[$key] !== $totals[$key]) {
                self::invalid(
                    'Regional request counter mismatch.'
                );
            }
        }

        if ($data['issues'] !== $expectedIssues) {
            self::invalid('Regional issues mismatch.');
        }
    }

    private static function validateReport(
        array $report,
        ?string $region = null
    ): void {

        foreach (self::COUNTERS as $group => $keys) {

            if (!is_array($report[$group] ?? null)) {
                self::invalid('Invalid resource group.');
            }

            foreach ($keys as $key) {

                $value = $report[$group][$key] ?? null;

                if (
                    !is_int($value)
                    || $value < 0
                    || $value > 10000000
                ) {
                    self::invalid('Invalid resource counter.');
                }
            }
        }

        if (
            $report['images']['total']
                !== $report['images']['loaded']
                + $report['images']['failed']
            || $report['fonts']['total']
                !== $report['fonts']['loaded']
                + $report['fonts']['failed']
                + $report['fonts']['unused']
        ) {
            self::invalid('Inconsistent resource counters.');
        }

        foreach ([
            'blockedResources',
            'failedRequests',
        ] as $key) {

            $value = $report[$key] ?? null;

            if (
                !is_int($value)
                || $value < 0
                || $value > 10000000
            ) {
                self::invalid('Invalid request counter.');
            }
        }

        $issues = $report['issues'] ?? null;

        if (
            !is_array($issues)
            || !array_is_list($issues)
            || count($issues) > 100
        ) {
            self::invalid('Invalid resource issues.');
        }

        $allowedReasons = [
            'image' => [
                'Image missing or could not be decoded',
            ],
            'font' => [
                'Font could not be loaded',
            ],
            'request' => [
                'Resource blocked by network policy',
                'Resource request failed',
            ],
        ];

        foreach ($issues as $issue) {

            if (!is_array($issue)) {
                self::invalid('Invalid resource issue.');
            }

            $type = $issue['type'] ?? null;
            $reason = $issue['reason'] ?? null;

            if (
                !is_string($type)
                || !isset($allowedReasons[$type])
                || !is_string($reason)
                || !in_array(
                    $reason,
                    $allowedReasons[$type],
                    true
                )
            ) {
                self::invalid('Invalid issue description.');
            }

            foreach (array_keys($issue) as $key) {

                if (!in_array(
                    $key,
                    ['type', 'reason', 'region'],
                    true
                )) {
                    self::invalid('Unexpected issue field.');
                }
            }

            if (
                $region !== null
                && ($issue['region'] ?? null) !== $region
            ) {
                self::invalid('Incorrect issue region.');
            }

            if (
                array_key_exists('region', $issue)
                && !in_array(
                    $issue['region'],
                    self::REGIONS,
                    true
                )
            ) {
                self::invalid('Unknown issue region.');
            }
        }
    }
}
