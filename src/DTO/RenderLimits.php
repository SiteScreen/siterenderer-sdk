<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\ValidationException;

/**
 * Render limits accepted by the SiteScreen API.
 */
final class RenderLimits
{
    public const MIN_TIMEOUT_MS = 1_000;
    public const MAX_TIMEOUT_MS = 180_000;
    public const MIN_FULL_PAGE_HEIGHT_PX = 768;
    public const MAX_FULL_PAGE_HEIGHT_PX = 20_000;

    public function __construct(
        public readonly int $timeoutMs = 45_000,
        public readonly int $maxFullPageHeightPx = 20_000
    ) {
        if ($this->timeoutMs < self::MIN_TIMEOUT_MS || $this->timeoutMs > self::MAX_TIMEOUT_MS) {
            throw new ValidationException(
                sprintf(
                    'Field "timeoutMs" must be between %d and %d.',
                    self::MIN_TIMEOUT_MS,
                    self::MAX_TIMEOUT_MS
                )
            );
        }
        if (
            $this->maxFullPageHeightPx < self::MIN_FULL_PAGE_HEIGHT_PX
            || $this->maxFullPageHeightPx > self::MAX_FULL_PAGE_HEIGHT_PX
        ) {
            throw new ValidationException(
                sprintf(
                    'Field "maxFullPageHeightPx" must be between %d and %d.',
                    self::MIN_FULL_PAGE_HEIGHT_PX,
                    self::MAX_FULL_PAGE_HEIGHT_PX
                )
            );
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
