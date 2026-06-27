<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\UnexpectedResponseException;
use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Persistent artifact uploaded by a shard, usually to R2/S3-compatible storage.
 */
final class ArtifactRef
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $mediaType,
        public readonly string $extension,
        public readonly string $storage,
        public readonly string $key,
        public readonly ?string $url,
        public readonly int $bytes,
        public readonly string $sha256,
        public readonly array $raw = []
    ) {
        Assert::nonEmptyString($this->kind, 'artifact.kind');
        Assert::nonEmptyString($this->mediaType, 'artifact.mediaType');
        Assert::nonEmptyString($this->extension, 'artifact.extension');
        Assert::nonEmptyString($this->storage, 'artifact.storage');
        Assert::nonEmptyString($this->key, 'artifact.key');
        if ($this->url !== null) {
            Assert::httpUrl($this->url, 'artifact.url');
        }
        if ($this->bytes < 0) {
            throw new UnexpectedResponseException('Field "artifact.bytes" must be non-negative.');
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            kind: self::string($payload, 'kind'),
            mediaType: self::string($payload, 'mediaType'),
            extension: self::string($payload, 'extension'),
            storage: self::string($payload, 'storage'),
            key: self::string($payload, 'key'),
            url: self::nullableString($payload, 'url'),
            bytes: self::int($payload, 'bytes'),
            sha256: self::string($payload, 'sha256'),
            raw: $payload
        );
    }

    /** @param array<string, mixed> $payload */
    private static function string(array $payload, string $key): string
    {
        if (!isset($payload[$key]) || !is_string($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "artifact.%s" must be a string.', $key));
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
            throw new UnexpectedResponseException(sprintf('Field "artifact.%s" must be a string or null.', $key));
        }

        return $payload[$key];
    }

    /** @param array<string, mixed> $payload */
    private static function int(array $payload, string $key): int
    {
        if (!isset($payload[$key]) || !is_int($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "artifact.%s" must be an integer.', $key));
        }

        return $payload[$key];
    }
}
