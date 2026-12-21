<?php

declare(strict_types=1);

namespace MidadPDF\Tests;

use PHPUnit\Framework\TestCase;
use MidadPDF\Exceptions\RenderingException;
use MidadPDF\Services\ResourceDiagnosticsValidator;

final class ResourceDiagnosticsValidatorTest extends TestCase
{
    private function healthy(): array
    {
        return [
            'images' => [
                'total' => 1,
                'loaded' => 1,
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
            'issues' => [],
        ];
    }

    private function regional(): array
    {
        $report = $this->healthy();

        $report['regions'] = [
            'body' => $this->healthy(),
        ];

        return $report;
    }

    private function reject(array $report): void
    {
        $this->expectException(
            RenderingException::class
        );

        $this->expectExceptionMessage(
            'MIDADPDF_DIAGNOSTICS_INVALID'
        );

        ResourceDiagnosticsValidator::validate($report);
    }

    public function test_legacy_report(): void
    {
        ResourceDiagnosticsValidator::validate(
            $this->healthy()
        );

        $this->addToAssertionCount(1);
    }

    public function test_valid_regional_report(): void
    {
        ResourceDiagnosticsValidator::validate(
            $this->regional()
        );

        $this->addToAssertionCount(1);
    }

    public function test_valid_three_region_report(): void
    {
        $report = $this->regional();

        $report['regions']['header'] = $this->healthy();
        $report['regions']['footer'] = $this->healthy();

        $report['images']['total'] = 3;
        $report['images']['loaded'] = 3;

        ResourceDiagnosticsValidator::validate($report);

        $this->addToAssertionCount(1);
    }

    public function test_missing_body_region(): void
    {
        $report = $this->regional();

        unset($report['regions']['body']);

        $this->reject($report);
    }

    public function test_unknown_region(): void
    {
        $report = $this->regional();

        $report['regions']['unknown'] = $this->healthy();

        $this->reject($report);
    }

    public function test_invalid_region_type(): void
    {
        $report = $this->regional();

        $report['regions']['body'] = 'invalid';

        $this->reject($report);
    }

    public function test_nested_regions_rejected(): void
    {
        $report = $this->regional();

        $report['regions']['body']['regions'] = [];

        $this->reject($report);
    }

    public function test_negative_counter(): void
    {
        $report = $this->regional();

        $report['regions']['body']['images']['failed'] = -1;

        $this->reject($report);
    }

    public function test_string_counter(): void
    {
        $report = $this->regional();

        $report['images']['loaded'] = '1';

        $this->reject($report);
    }

    public function test_aggregate_counter_mismatch(): void
    {
        $report = $this->regional();

        $report['images']['total'] = 2;
        $report['images']['loaded'] = 2;

        $this->reject($report);
    }

    public function test_request_counter_mismatch(): void
    {
        $report = $this->regional();

        $report['blockedResources'] = 1;

        $this->reject($report);
    }

    public function test_invalid_issue_region(): void
    {
        $report = $this->regional();

        $report['regions']['body']['issues'][] = [
            'type' => 'image',
            'reason' => 'Image missing or could not be decoded',
            'region' => 'footer',
        ];

        $this->reject($report);
    }

    public function test_sensitive_issue_description(): void
    {
        $report = $this->healthy();

        $report['issues'][] = [
            'type' => 'request',
            'reason' => 'https://example.invalid/?token=secret',
        ];

        $this->reject($report);
    }

    public function test_unexpected_issue_field(): void
    {
        $report = $this->healthy();

        $report['issues'][] = [
            'type' => 'request',
            'reason' => 'Resource request failed',
            'url' => 'file:///private/secret.png',
        ];

        $this->reject($report);
    }

    public function test_issue_limit(): void
    {
        $report = $this->healthy();

        $report['issues'] = array_fill(0, 101, [
            'type' => 'image',
            'reason' => 'Image missing or could not be decoded',
        ]);

        $this->reject($report);
    }

    public function test_regional_issue_mismatch(): void
    {
        $report = $this->regional();

        $report['regions']['body']['issues'][] = [
            'type' => 'request',
            'reason' => 'Resource request failed',
            'region' => 'body',
        ];

        $this->reject($report);
    }

    public function test_valid_regional_failure(): void
    {
        $report = $this->regional();

        $issue = [
            'type' => 'image',
            'reason' => 'Image missing or could not be decoded',
            'region' => 'body',
        ];

        $report['images']['loaded'] = 0;
        $report['images']['failed'] = 1;
        $report['issues'] = [$issue];

        $report['regions']['body']['images'] =
            $report['images'];

        $report['regions']['body']['issues'] =
            [$issue];

        ResourceDiagnosticsValidator::validate($report);

        $this->addToAssertionCount(1);
    }

    public function test_truncated_aggregate_issues(): void
    {
        $report = $this->regional();

        $bodyIssue = [
            'type' => 'image',
            'reason' => 'Image missing or could not be decoded',
            'region' => 'body',
        ];

        $headerIssue = [
            'type' => 'image',
            'reason' => 'Image missing or could not be decoded',
            'region' => 'header',
        ];

        $report['regions']['body']['issues'] =
            array_fill(0, 100, $bodyIssue);

        $report['regions']['header'] = $this->healthy();

        $report['regions']['header']['issues'] =
            [$headerIssue];

        $report['regions']['body']['images'] = [
            'total' => 100,
            'loaded' => 0,
            'failed' => 100,
        ];

        $report['regions']['header']['images'] = [
            'total' => 1,
            'loaded' => 0,
            'failed' => 1,
        ];

        $report['images'] = [
            'total' => 101,
            'loaded' => 0,
            'failed' => 101,
        ];

        $report['issues'] =
            array_fill(0, 100, $bodyIssue);

        ResourceDiagnosticsValidator::validate($report);

        $this->addToAssertionCount(1);
    }
}
