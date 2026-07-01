<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\UnexpectedResponseException;

/**
 * Browser-side URL/target guard telemetry.
 */
final class BrowserSecurityPolicy
{
    /**
     * @param list<int> $allowedPorts
     * @param list<BrowserBlockedRequest> $blockedRequests
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly bool $requestGuardEnabled,
        public readonly array $allowedPorts,
        public readonly array $blockedRequests,
        public readonly array $raw = []
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        $enabled = $payload['requestGuardEnabled'] ?? false;
        if (!is_bool($enabled)) {
            throw new UnexpectedResponseException('Field "browser.securityPolicy.requestGuardEnabled" must be a boolean.');
        }

        $allowedPortsRaw = $payload['allowedPorts'] ?? [];
        if (!is_array($allowedPortsRaw)) {
            throw new UnexpectedResponseException('Field "browser.securityPolicy.allowedPorts" must be a list of integers.');
        }
        $allowedPorts = [];
        foreach ($allowedPortsRaw as $port) {
            if (!is_int($port)) {
                throw new UnexpectedResponseException('Field "browser.securityPolicy.allowedPorts" must be a list of integers.');
            }
            $allowedPorts[] = $port;
        }

        $blockedRaw = $payload['blockedRequests'] ?? [];
        if (!is_array($blockedRaw)) {
            throw new UnexpectedResponseException('Field "browser.securityPolicy.blockedRequests" must be a list of objects.');
        }
        $blocked = [];
        foreach ($blockedRaw as $row) {
            if (!is_array($row)) {
                throw new UnexpectedResponseException('Field "browser.securityPolicy.blockedRequests" must be a list of objects.');
            }
            $blocked[] = BrowserBlockedRequest::fromArray($row);
        }

        return new self(
            requestGuardEnabled: $enabled,
            allowedPorts: $allowedPorts,
            blockedRequests: $blocked,
            raw: $payload
        );
    }
}
