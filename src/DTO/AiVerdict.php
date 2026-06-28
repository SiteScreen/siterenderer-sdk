<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\UnexpectedResponseException;

/**
 * Semantic AI verdict returned by website screening jobs.
 */
final class AiVerdict
{
    /**
     * @param list<string> $keywords
     * @param list<string> $evidence
     * @param list<array<string, mixed>> $attempts
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $provider,
        public readonly string $model,
        public readonly string $summary,
        public readonly string $pageType,
        public readonly string $risk,
        public readonly float $confidence,
        public readonly ?string $language,
        public readonly array $keywords,
        public readonly array $evidence,
        public readonly ?string $analysisMode,
        public readonly ?bool $usedImage,
        public readonly array $attempts,
        public readonly ?AiClassification $classification,
        public readonly array $raw = []
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        $classification = null;
        if (isset($payload['classification'])) {
            if (!is_array($payload['classification'])) {
                throw new UnexpectedResponseException('Field "ai.classification" must be an object.');
            }
            $classification = AiClassification::fromArray($payload['classification']);
        }

        return new self(
            provider: self::string($payload, 'provider'),
            model: self::string($payload, 'model'),
            summary: self::string($payload, 'summary'),
            pageType: self::string($payload, 'pageType'),
            risk: self::string($payload, 'risk'),
            confidence: self::float($payload, 'confidence'),
            language: self::nullableString($payload, 'language'),
            keywords: self::stringList($payload, 'keywords'),
            evidence: self::stringList($payload, 'evidence'),
            analysisMode: self::nullableString($payload, 'analysisMode'),
            usedImage: self::nullableBool($payload, 'usedImage'),
            attempts: self::objectList($payload, 'attempts'),
            classification: $classification,
            raw: $payload
        );
    }

    public function displayLanguage(): string
    {
        $classificationLanguage = $this->classification !== null
            ? $this->classification->contentLanguage
            : null;

        return $classificationLanguage ?? $this->language ?? 'unknown';
    }

    /** @param array<string, mixed> $payload */
    private static function string(array $payload, string $key): string
    {
        if (!isset($payload[$key]) || !is_string($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "ai.%s" must be a string.', $key));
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
            throw new UnexpectedResponseException(sprintf('Field "ai.%s" must be a string or null.', $key));
        }

        return $payload[$key];
    }

    /** @param array<string, mixed> $payload */
    private static function nullableBool(array $payload, string $key): ?bool
    {
        if (!array_key_exists($key, $payload) || $payload[$key] === null) {
            return null;
        }
        if (!is_bool($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "ai.%s" must be a boolean or null.', $key));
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
            throw new UnexpectedResponseException(sprintf('Field "ai.%s" must be a list of strings.', $key));
        }

        $items = [];
        foreach ($payload[$key] as $item) {
            if (!is_string($item)) {
                throw new UnexpectedResponseException(sprintf('Field "ai.%s" must be a list of strings.', $key));
            }
            $items[] = $item;
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $payload
     * @return list<array<string, mixed>>
     */
    private static function objectList(array $payload, string $key): array
    {
        if (!array_key_exists($key, $payload)) {
            return [];
        }
        if (!is_array($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "ai.%s" must be a list of objects.', $key));
        }

        $items = [];
        foreach ($payload[$key] as $item) {
            if (is_array($item)) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /** @param array<string, mixed> $payload */
    private static function float(array $payload, string $key): float
    {
        if (!isset($payload[$key]) || (!is_int($payload[$key]) && !is_float($payload[$key]))) {
            throw new UnexpectedResponseException(sprintf('Field "ai.%s" must be a number.', $key));
        }

        return (float) $payload[$key];
    }
}
