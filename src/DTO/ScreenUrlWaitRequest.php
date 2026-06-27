<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Request payload for full website screening with wait semantics.
 */
final class ScreenUrlWaitRequest extends ScreenUrlRequest
{
    public function __construct(
        string $url,
        string $profile = 'desktop-chromium',
        bool $browser = true,
        bool $screenshot = true,
        bool $ai = true,
        ?ScreeningLimits $limits = null,
        public readonly ?int $maxWaitMs = null
    ) {
        parent::__construct($url, $profile, $browser, $screenshot, $ai, $limits);
        Assert::positiveInt($this->maxWaitMs, 'maxWaitMs');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = parent::toArray();
        if ($this->maxWaitMs !== null) {
            $payload['maxWaitMs'] = $this->maxWaitMs;
        }

        return $payload;
    }
}
