<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * PDF output mode for document rendering.
 */
enum DocumentPdfMode: string
{
    case TEXT = 'text';
    case IMAGE = 'image';
}
