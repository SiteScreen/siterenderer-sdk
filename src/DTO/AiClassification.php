<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\UnexpectedResponseException;

/**
 * Normalized multi-axis AI classification for grouping screened websites.
 */
final class AiClassification
{
    /**
     * @param list<string> $secondaryTopics
     * @param list<string> $sensitiveFlags
     * @param list<string> $normalizedTags
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $schemaVersion,
        public readonly string $accessState,
        public readonly string $siteType,
        public readonly string $primaryTopic,
        public readonly array $secondaryTopics,
        public readonly string $businessModel,
        public readonly string $audience,
        public readonly string $geoScope,
        public readonly ?string $contentLanguage,
        public readonly string $safetyRisk,
        public readonly array $sensitiveFlags,
        public readonly float $confidence,
        public readonly array $normalizedTags,
        public readonly array $raw = []
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            schemaVersion: self::string($payload, 'schemaVersion'),
            accessState: self::string($payload, 'accessState'),
            siteType: self::string($payload, 'siteType'),
            primaryTopic: self::string($payload, 'primaryTopic'),
            secondaryTopics: self::stringList($payload, 'secondaryTopics'),
            businessModel: self::string($payload, 'businessModel'),
            audience: self::string($payload, 'audience'),
            geoScope: self::string($payload, 'geoScope'),
            contentLanguage: self::nullableString($payload, 'contentLanguage'),
            safetyRisk: self::string($payload, 'safetyRisk'),
            sensitiveFlags: self::stringList($payload, 'sensitiveFlags'),
            confidence: self::float($payload, 'confidence'),
            normalizedTags: self::stringList($payload, 'normalizedTags'),
            raw: $payload
        );
    }

    /** @param array<string, mixed> $payload */
    private static function string(array $payload, string $key): string
    {
        if (!isset($payload[$key]) || !is_string($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "ai.classification.%s" must be a string.', $key));
        }

        return $payload[$key];
    }

    /** @param array<string, mixed> $payload */
    private static function nullableString(array $payload, string $key): ?string
    {
        if (!array_key_exists($key, $payload) || $payload[$key] === null) {
            return null;
        }
        if (!is_string($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "ai.classification.%s" must be a string or null.', $key));
        }

        return $payload[$key];
    }

    /**
     * @param array<string, mixed> $payload
     * @return list<string>
     */
    private static function stringList(array $payload, string $key): array
    {
        if (!array_key_exists($key, $payload)) {
            return [];
        }
        if (!is_array($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "ai.classification.%s" must be a list of strings.', $key));
        }

        $items = [];
        foreach ($payload[$key] as $item) {
            if (!is_string($item)) {
                throw new UnexpectedResponseException(sprintf('Field "ai.classification.%s" must be a list of strings.', $key));
            }
            $items[] = $item;
        }

        return $items;
    }

    /** @param array<string, mixed> $payload */
    private static function float(array $payload, string $key): float
    {
        if (!isset($payload[$key]) || (!is_int($payload[$key]) && !is_float($payload[$key]))) {
            throw new UnexpectedResponseException(sprintf('Field "ai.classification.%s" must be a number.', $key));
        }

        return (float) $payload[$key];
    }
}
