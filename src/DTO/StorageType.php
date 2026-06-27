<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Storage backends reported by artifact/job responses.
 */
enum StorageType: string
{
    case LOCAL = 'local';
    case S3 = 's3';
    case R2 = 'r2';
}
