<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Screening job status returned by screening wait and polling endpoints.
 */
final class ScreeningJobInfo
{
    /**
     * @param array<string, mixed>|null $report
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $jobId,
        public readonly JobStatus $status,
        public readonly ?string $error,
        public readonly ?array $report,
        public readonly RoutingInfo $routing,
        public readonly array $raw = []
    ) {
        Assert::uuid($this->jobId, 'jobId');
    }
}
