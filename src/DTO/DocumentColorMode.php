<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Color mode for document PDF rendering.
 */
enum DocumentColorMode: string
{
    case COLOR = 'color';
    case GRAYSCALE = 'grayscale';
}
