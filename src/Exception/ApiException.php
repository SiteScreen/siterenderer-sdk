<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\Exception;

/**
 * Thrown for HTTP responses outside the expected status codes.
 */
class ApiException extends SiteScreenException
{
    /**
     * @param array<string, list<string>> $headers
     * @param array<string, mixed>|null $responseJson
     */
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly string $responseBody,
        public readonly array $headers = [],
        public readonly ?string $apiCode = null,
        public readonly ?array $responseJson = null
    ) {
        parent::__construct($message, $statusCode);
    }

    public function knownApiCode(): ?ApiErrorCode
    {
        return $this->apiCode !== null ? ApiErrorCode::tryFrom($this->apiCode) : null;
    }

    public function isUrlPolicyViolation(): bool
    {
        return $this->knownApiCode()?->isUrlPolicyViolation() ?? false;
    }

    public function isTargetRejected(): bool
    {
        return $this->knownApiCode() === ApiErrorCode::TargetNotAllowed;
    }

    public function isInvalidUrl(): bool
    {
        return $this->knownApiCode() === ApiErrorCode::InvalidUrl;
    }

    public function isUnsupportedTarget(): bool
    {
        return $this->knownApiCode() === ApiErrorCode::UnsupportedTarget;
    }

    public function isAuthenticationError(): bool
    {
        return $this->statusCode === 401 || ($this->statusCode === 403 && !$this->isUrlPolicyViolation());
    }

    public function isBillingError(): bool
    {
        return $this->statusCode === 402;
    }
}
