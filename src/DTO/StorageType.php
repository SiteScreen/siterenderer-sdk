<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Storage backends reported by job status.
 */
enum StorageType: string
{
    case LOCAL = 'local';
    case S3 = 's3';
}
