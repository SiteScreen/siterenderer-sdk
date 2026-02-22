<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\ValidationException;
use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Union response for wait endpoints:
 * - queued (HTTP 202) with jobId only;
 * - completed (HTTP 200) with full JobInfo.
 */
final class WaitForRenderResult
{
    public function __construct(
        public readonly string $jobId,
        public readonly bool $completed,
        public readonly ?JobInfo $job,
        public readonly RoutingInfo $routing
    ) {
        Assert::uuid($this->jobId, 'jobId');

        if ($this->completed && $this->job === null) {
            throw new ValidationException('Completed wait result must include job details.');
        }

        if (!$this->completed && $this->job !== null) {
            throw new ValidationException('Queued wait result must not include completed job details.');
        }

        if ($this->job !== null && $this->job->jobId !== $this->jobId) {
            throw new ValidationException('Job ID mismatch between wait result and job details.');
        }
    }

    public static function queued(string $jobId, RoutingInfo $routing): self
    {
        return new self($jobId, false, null, $routing);
    }

    public static function completed(JobInfo $job, RoutingInfo $routing): self
    {
        return new self($job->jobId, true, $job, $routing);
    }
}
