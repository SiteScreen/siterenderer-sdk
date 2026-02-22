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
     */
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly string $responseBody,
        public readonly array $headers = []
    ) {
        parent::__construct($message, $statusCode);
    }
}
