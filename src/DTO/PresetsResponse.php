<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Collection of viewport presets indexed by preset name.
 */
final class PresetsResponse
{
    /**
     * @param array<string, ViewportPreset> $presets
     */
    public function __construct(
        public readonly array $presets,
        public readonly RoutingInfo $routing
    ) {
    }

    /**
     * @return array<string, ViewportPreset>
     */
    public function all(): array
    {
        return $this->presets;
    }

    public function get(string $name): ?ViewportPreset
    {
        return $this->presets[$name] ?? null;
    }
}
