<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Preset margin profiles for PDF rendering.
 */
enum PdfMarginPreset: string
{
    case DEFAULT = 'default';
    case OFFICE = 'office';
    case NONE = 'none';
    case WIDE = 'wide';
}
