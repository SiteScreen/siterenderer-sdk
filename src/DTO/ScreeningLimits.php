<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\ValidationException;

/**
 * Technical limits for full website screening.
 */
final class ScreeningLimits
{
    public function __construct(
        public readonly int $timeoutMs = 45_000,
        public readonly int $maxRedirects = 10,
        public readonly int $maxTextChars = 20_000
    ) {
        if ($this->timeoutMs <= 0) {
            throw new ValidationException('Field "timeoutMs" must be a positive integer.');
        }
        if ($this->maxRedirects < 0 || $this->maxRedirects > 50) {
            throw new ValidationException('Field "maxRedirects" must be between 0 and 50.');
        }
        if ($this->maxTextChars <= 0 || $this->maxTextChars > 200_000) {
            throw new ValidationException('Field "maxTextChars" must be between 1 and 200000.');
        }
    }

    /**
     * @return array<string, int>
     */
    public function toArray(): array
    {
        return [
            'timeoutMs' => $this->timeoutMs,
            'maxRedirects' => $this->maxRedirects,
            'maxTextChars' => $this->maxTextChars,
        ];
    }
}
