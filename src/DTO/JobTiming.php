<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Timing metrics captured during job lifecycle.
 */
final class JobTiming
{
    public function __construct(
        public readonly ?int $queueWaitMs = null,
        public readonly ?int $loadMs = null,
        public readonly ?int $renderMs = null,
        public readonly ?int $uploadMs = null
    ) {
        Assert::nonNegativeInt($this->queueWaitMs, 'queueWaitMs');
        Assert::nonNegativeInt($this->loadMs, 'loadMs');
        Assert::nonNegativeInt($this->renderMs, 'renderMs');
        Assert::nonNegativeInt($this->uploadMs, 'uploadMs');
    }
}
