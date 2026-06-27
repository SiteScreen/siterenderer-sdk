<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Rasterization DPI for `pdf:image` mode.
 */
enum DocumentImageDpi: int
{
    case DPI_100 = 100;
    case DPI_150 = 150;
    case DPI_200 = 200;
    case DPI_300 = 300;
}
