<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * One named viewport preset.
 */
final class ViewportPreset
{
    public function __construct(
        public readonly int $width,
        public readonly int $height,
        public readonly int $deviceScaleFactor
    ) {
        Assert::positiveInt($this->width, 'width');
        Assert::positiveInt($this->height, 'height');
        Assert::positiveInt($this->deviceScaleFactor, 'deviceScaleFactor');
    }
}
