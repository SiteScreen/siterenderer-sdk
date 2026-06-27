<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * URL render mode supported by the current backend.
 */
enum RenderMode: string
{
    case PAGE = 'page';
    case DOCUMENT = 'document';
}
