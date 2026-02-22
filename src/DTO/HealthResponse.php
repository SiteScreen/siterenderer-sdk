<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Aggregated API health response.
 */
final class HealthResponse
{
    /**
     * @param list<NodeHealth> $nodes
     */
    public function __construct(
        public readonly bool $ok,
        public readonly array $nodes
    ) {
    }
}
