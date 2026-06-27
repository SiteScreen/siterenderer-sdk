<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Current API-key identity returned by /v1/me.
 */
final class ApiIdentity
{
    /**
     * @param list<string> $scopes
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $apiKeyId,
        public readonly string $ownerId,
        public readonly string $name,
        public readonly string $keyPrefix,
        public readonly array $scopes,
        public readonly bool $admin,
        public readonly array $raw = []
    ) {
    }
}
