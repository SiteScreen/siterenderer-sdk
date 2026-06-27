<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\Exception;

/**
 * Thrown when the SDK surface exists but the current backend milestone does not implement it yet.
 */
class NotImplementedYetException extends SiteScreenException
{
}
