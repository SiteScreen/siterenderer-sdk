<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * API health response.
 */
final class HealthResponse
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly bool $ok,
        public readonly ?string $service = null,
        public readonly ?string $version = null,
        public readonly array $raw = []
    ) {
    }
}
