<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Job lifecycle statuses.
 */
enum JobStatus: string
{
    case QUEUED = 'queued';
    case RUNNING = 'running';
    case DONE = 'done';
    case ERROR = 'error';
    case UNKNOWN = 'unknown';
}
