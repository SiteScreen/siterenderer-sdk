<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\UnexpectedResponseException;

/**
 * A browser request blocked by the SiteScreen browser-side request guard.
 */
final class BrowserBlockedRequest
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $url,
        public readonly string $reason,
        public readonly ?string $resourceType = null,
        public readonly ?bool $isNavigation = null,
        public readonly array $raw = []
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        if (!is_string($payload['url'] ?? null) || trim($payload['url']) === '') {
            throw new UnexpectedResponseException('Field "browser.securityPolicy.blockedRequests[].url" must be a non-empty string.');
        }
        if (!is_string($payload['reason'] ?? null) || trim($payload['reason']) === '') {
            throw new UnexpectedResponseException('Field "browser.securityPolicy.blockedRequests[].reason" must be a non-empty string.');
        }

        $resourceType = $payload['resourceType'] ?? null;
        if ($resourceType !== null && !is_string($resourceType)) {
            throw new UnexpectedResponseException('Field "browser.securityPolicy.blockedRequests[].resourceType" must be a string or null.');
        }

        $isNavigation = $payload['isNavigation'] ?? null;
        if ($isNavigation !== null && !is_bool($isNavigation)) {
            throw new UnexpectedResponseException('Field "browser.securityPolicy.blockedRequests[].isNavigation" must be a boolean or null.');
        }

        return new self(
            url: $payload['url'],
            reason: $payload['reason'],
            resourceType: $resourceType,
            isNavigation: $isNavigation,
            raw: $payload
        );
    }
}
