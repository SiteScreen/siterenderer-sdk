<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Printer-like contrast mode used with grayscale output.
 */
enum DocumentHighContrastMode: string
{
    case OFF = 'off';
    case LIGHTEN_BACKGROUND = 'lighten-background';
}
