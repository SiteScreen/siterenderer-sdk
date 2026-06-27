<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Render job status returned by render wait and polling endpoints.
 */
final class RenderJobInfo
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $jobId,
        public readonly JobStatus $status,
        public readonly ?string $error,
        public readonly ?RenderResult $result,
        public readonly RoutingInfo $routing,
        public readonly array $raw = []
    ) {
        Assert::uuid($this->jobId, 'jobId');
    }
}
