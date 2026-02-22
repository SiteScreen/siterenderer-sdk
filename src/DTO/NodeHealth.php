<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Health state of a single rendering node.
 */
final class NodeHealth
{
    public function __construct(
        public readonly string $id,
        public readonly bool $ok,
        public readonly ?int $status,
        public readonly ?string $error
    ) {
        Assert::nonEmptyString($this->id, 'id');
    }
}
