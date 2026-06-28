<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\Internal;

use SiteScreen\SiteRenderer\Exception\ValidationException;

/**
 * Internal assertion helpers for strict DTO and client validation.
 */
final class Assert
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    private const SAFE_FILE_NAME_PATTERN = '/^[A-Za-z0-9._-]+\.(png|jpe?g|pdf)$/i';

    private function __construct()
    {
    }

    public static function nonEmptyString(string $value, string $field): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            throw new ValidationException(sprintf('Field "%s" must be a non-empty string.', $field));
        }

        return $trimmed;
    }

    public static function uuid(string $value, string $field): string
    {
        $value = self::nonEmptyString($value, $field);

        if (!preg_match(self::UUID_PATTERN, $value)) {
            throw new ValidationException(sprintf('Field "%s" must be a valid UUID.', $field));
        }

        return strtolower($value);
    }

    public static function httpUrl(string $value, string $field): string
    {
        $value = self::nonEmptyString($value, $field);
        $parts = parse_url($value);

        if (!is_array($parts) || !isset($parts['scheme'])) {
            throw new ValidationException(sprintf('Field "%s" must be a valid URL.', $field));
        }

        $scheme = strtolower((string) $parts['scheme']);
        if ($scheme !== 'http' && $scheme !== 'https') {
            throw new ValidationException(sprintf('Field "%s" must use http or https scheme.', $field));
        }

        if (!isset($parts['host']) || $parts['host'] === '') {
            throw new ValidationException(sprintf('Field "%s" must include a host.', $field));
        }

        if (($parts['user'] ?? '') !== '' || isset($parts['pass'])) {
            throw new ValidationException(sprintf('Field "%s" must not include credentials.', $field));
        }

        return $value;
    }

    public static function positiveInt(?int $value, string $field): ?int
    {
        if ($value === null) {
            return null;
        }

        if ($value <= 0) {
            throw new ValidationException(sprintf('Field "%s" must be a positive integer.', $field));
        }

        return $value;
    }

    public static function nonNegativeInt(?int $value, string $field): ?int
    {
        if ($value === null) {
            return null;
        }

        if ($value < 0) {
            throw new ValidationException(sprintf('Field "%s" must be zero or greater.', $field));
        }

        return $value;
    }

    public static function fileName(string $value, string $field): string
    {
        $value = self::nonEmptyString($value, $field);

        if (str_contains($value, '/') || str_contains($value, '\\')) {
            throw new ValidationException(sprintf('Field "%s" must be a file name, not a path.', $field));
        }

        if (!preg_match(self::SAFE_FILE_NAME_PATTERN, $value)) {
            throw new ValidationException(
                sprintf('Field "%s" must be a safe artifact file name ending with png, jpg, jpeg, or pdf.', $field)
            );
        }

        return $value;
    }
}
