<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\Exception;

/**
 * Stable machine-readable API error codes returned by the SiteScreen API.
 */
enum ApiErrorCode: string
{
    case InvalidUrl = 'invalid_url';
    case UnsupportedTarget = 'unsupported_target';
    case TargetNotAllowed = 'target_not_allowed';

    public function isUrlPolicyViolation(): bool
    {
        return match ($this) {
            self::InvalidUrl,
            self::UnsupportedTarget,
            self::TargetNotAllowed => true,
        };
    }
}
