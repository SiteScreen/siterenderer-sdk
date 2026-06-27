<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\SiteScreenException;
use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Binary artifact downloaded from public artifact storage.
 */
final class DownloadedFile
{
    public function __construct(
        public readonly string $fileName,
        public readonly string $contentType,
        public readonly string $contents,
        public readonly string $sourceUrl,
        public readonly RoutingInfo $routing
    ) {
        Assert::fileName($this->fileName, 'fileName');
        Assert::nonEmptyString($this->contentType, 'contentType');
        Assert::httpUrl($this->sourceUrl, 'sourceUrl');
    }

    public function saveToPath(string $path): void
    {
        $path = trim($path);
        if ($path === '') {
            throw new SiteScreenException('Target path must be a non-empty string.');
        }

        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new SiteScreenException(sprintf('Failed to create target directory "%s".', $dir));
        }

        $bytes = @file_put_contents($path, $this->contents);
        if ($bytes === false) {
            throw new SiteScreenException(sprintf('Failed to write downloaded file to "%s".', $path));
        }
    }
}
