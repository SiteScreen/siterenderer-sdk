<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Feature flags available to the authenticated API key.
 */
final class AccountCapabilities
{
    public function __construct(
        public readonly bool $screening,
        public readonly bool $renderUrl,
        public readonly bool $renderHtml,
        public readonly bool $artifactCdn
    ) {
    }
}
