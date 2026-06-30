<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Compact usage counters for the authenticated API key.
 */
final class AccountUsageOverview
{
    /**
     * @param list<AccountUsageBucket> $byRequestKind
     * @param list<AccountUsageBucket> $byResultStatus
     */
    public function __construct(
        public readonly bool $enabled,
        public readonly int $requestsTotal,
        public readonly int $requestsToday,
        public readonly ?int $lastRequestAtMs,
        public readonly int $artifactCount,
        public readonly int $artifactBytes,
        public readonly int $totalDurationMs,
        public readonly int $totalAiRoundtripMs,
        public readonly array $byRequestKind,
        public readonly array $byResultStatus
    ) {
    }
}
