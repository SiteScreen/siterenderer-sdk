<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\ValidationException;
use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Full job status DTO returned by wait and polling endpoints.
 */
final class JobInfo
{
    public function __construct(
        public readonly string $jobId,
        public readonly JobStatus $status,
        public readonly ?string $file,
        public readonly ?string $fileUrl,
        public readonly ?StorageType $storage,
        public readonly ?string $error,
        public readonly ?ContentType $contentType,
        public readonly ?int $createdAt,
        public readonly ?int $finishedAt,
        public readonly ?JobTiming $timing,
        public readonly RoutingInfo $routing
    ) {
        Assert::uuid($this->jobId, 'jobId');

        if ($this->file !== null) {
            Assert::fileName($this->file, 'file');
        }

        if ($this->fileUrl !== null) {
            $value = trim($this->fileUrl);
            if ($value === '') {
                throw new ValidationException('Field "fileUrl" must not be empty when set.');
            }
        }
    }
}
