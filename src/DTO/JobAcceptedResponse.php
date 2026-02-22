<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Minimal response returned when a job is accepted.
 */
final class JobAcceptedResponse
{
    public function __construct(
        public readonly string $jobId,
        public readonly RoutingInfo $routing
    ) {
        Assert::uuid($this->jobId, 'jobId');
    }
}
