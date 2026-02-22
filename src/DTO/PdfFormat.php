<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Supported PDF paper sizes.
 */
enum PdfFormat: string
{
    case A5 = 'A5';
    case A4 = 'A4';
    case A3 = 'A3';
    case LETTER = 'LETTER';
    case LEGAL = 'LEGAL';
    case TABLOID = 'TABLOID';
}
