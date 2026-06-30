<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * API-key identity returned by /v1/account.
 */
final class AccountApiKey
{
    /**
     * @param list<string> $scopes
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $prefix,
        public readonly array $scopes,
        public readonly bool $admin
    ) {
    }
}
