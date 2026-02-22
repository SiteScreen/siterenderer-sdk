<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Diagnostic routing headers returned by the gateway.
 */
final class RoutingInfo
{
    public function __construct(
        public readonly ?string $routedNode,
        public readonly ?string $nodeId
    ) {
    }
}
