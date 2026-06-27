<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\ValidationException;
use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Union response for screening wait endpoints.
 */
final class WaitForScreeningResult
{
    public function __construct(
        public readonly string $jobId,
        public readonly bool $completed,
        public readonly ?ScreeningJobInfo $job,
        public readonly RoutingInfo $routing
    ) {
        Assert::uuid($this->jobId, 'jobId');

        if ($this->completed && $this->job === null) {
            throw new ValidationException('Completed screening wait result must include job details.');
        }
        if (!$this->completed && $this->job !== null) {
            throw new ValidationException('Queued screening wait result must not include job details.');
        }
        if ($this->job !== null && $this->job->jobId !== $this->jobId) {
            throw new ValidationException('Job ID mismatch between wait result and screening job details.');
        }
    }

    public static function queued(string $jobId, RoutingInfo $routing): self
    {
        return new self($jobId, false, null, $routing);
    }

    public static function completed(ScreeningJobInfo $job, RoutingInfo $routing): self
    {
        return new self($job->jobId, true, $job, $routing);
    }
}
