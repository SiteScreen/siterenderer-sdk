<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Rendered content types supported by the API.
 */
enum ContentType: string
{
    case PNG = 'png';
    case JPG = 'jpg';
    case PDF = 'pdf';

    public static function fromApiValue(string $value): ?self
    {
        $normalized = strtolower($value);
        if ($normalized === 'jpeg') {
            $normalized = 'jpg';
        }

        return self::tryFrom($normalized);
    }
}
