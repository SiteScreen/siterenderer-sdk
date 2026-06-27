<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\ValidationException;

/**
 * Technical render limits enforced by shard browser workers.
 */
final class RenderLimits
{
    public function __construct(
        public readonly int $timeoutMs = 45_000,
        public readonly int $maxFullPageHeightPx = 20_000
    ) {
        if ($this->timeoutMs <= 0) {
            throw new ValidationException('Field "timeoutMs" must be a positive integer.');
        }
        if ($this->maxFullPageHeightPx <= 0 || $this->maxFullPageHeightPx > 50_000) {
            throw new ValidationException('Field "maxFullPageHeightPx" must be between 1 and 50000.');
        }
    }

    /**
     * @return array<string, int>
     */
    public function toArray(): array
    {
        return [
            'timeoutMs' => $this->timeoutMs,
            'maxFullPageHeightPx' => $this->maxFullPageHeightPx,
        ];
    }
}
