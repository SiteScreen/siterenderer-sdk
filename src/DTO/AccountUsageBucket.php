<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Compact usage counter bucket.
 */
final class AccountUsageBucket
{
    public function __construct(
        public readonly string $value,
        public readonly int $requests
    ) {
    }
}
