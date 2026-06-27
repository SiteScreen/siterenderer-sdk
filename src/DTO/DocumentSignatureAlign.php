<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Signature block horizontal alignment.
 */
enum DocumentSignatureAlign: string
{
    case LEFT = 'left';
    case CENTER = 'center';
    case RIGHT = 'right';
}
