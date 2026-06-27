<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Request payload for full website screening.
 */
class ScreenUrlRequest
{
    public function __construct(
        public readonly string $url,
        public readonly string $profile = 'desktop-chromium',
        public readonly bool $browser = true,
        public readonly bool $screenshot = true,
        public readonly bool $ai = true,
        public readonly ?ScreeningLimits $limits = null
    ) {
        Assert::httpUrl($this->url, 'url');
        Assert::nonEmptyString($this->profile, 'profile');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'url' => $this->url,
            'profile' => $this->profile,
            'browser' => $this->browser,
            'screenshot' => $this->screenshot,
            'ai' => $this->ai,
            'limits' => ($this->limits ?? new ScreeningLimits())->toArray(),
        ];
    }
}
