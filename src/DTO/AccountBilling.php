<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Current point balance for an API key.
 */
final class AccountBilling
{
    public function __construct(
        public readonly bool $enabled,
        public readonly string $accountId,
        public readonly string $planId,
        public readonly string $status,
        public readonly string $currency,
        public readonly int $creditLimitPoints,
        public readonly int $balancePoints,
        public readonly int $remainingPoints,
        public readonly int $spentPoints,
        public readonly int $refundedPoints,
        public readonly ?int $updatedAtMs,
        public readonly AccountPricing $pricing
    ) {
    }
}
