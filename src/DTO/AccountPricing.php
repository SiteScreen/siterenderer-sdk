<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Current point prices for public API work.
 */
final class AccountPricing
{
    public function __construct(
        public readonly int $screenPoints,
        public readonly int $renderPoints
    ) {
    }
}
