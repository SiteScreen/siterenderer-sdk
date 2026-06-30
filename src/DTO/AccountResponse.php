<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Authenticated account, usage, and billing snapshot.
 */
final class AccountResponse
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly bool $ok,
        public readonly AccountApiKey $apiKey,
        public readonly string $ownerId,
        public readonly AccountBilling $billing,
        public readonly AccountUsageOverview $usage,
        public readonly AccountCapabilities $capabilities,
        public readonly RoutingInfo $routing,
        public readonly array $raw = []
    ) {
    }
}
