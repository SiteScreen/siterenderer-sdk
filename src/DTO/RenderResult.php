<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Completed render payload.
 */
final class RenderResult
{
    /**
     * @param list<string> $artifactErrors
     * @param array<string, mixed>|null $metadata
     * @param array<string, mixed> $telemetry
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $schemaVersion,
        public readonly string $jobId,
        public readonly string $url,
        public readonly string $inputKind,
        public readonly string $profile,
        public readonly ContentType $contentType,
        public readonly RenderMode $renderMode,
        public readonly ?ArtifactRef $artifact,
        public readonly ?string $artifactBase64,
        public readonly array $artifactErrors,
        public readonly ?array $metadata,
        public readonly array $telemetry,
        public readonly array $raw = []
    ) {
    }

    public function artifactUrl(): ?string
    {
        return $this->artifact?->url;
    }
}
