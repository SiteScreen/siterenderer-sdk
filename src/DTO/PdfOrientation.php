<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * PDF page orientation.
 */
enum PdfOrientation: string
{
    case PORTRAIT = 'portrait';
    case LANDSCAPE = 'landscape';
}
