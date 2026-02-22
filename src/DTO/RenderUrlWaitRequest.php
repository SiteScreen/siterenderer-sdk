<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Request payload for URL rendering with wait semantics.
 */
final class RenderUrlWaitRequest extends RenderUrlRequest
{
    public function __construct(
        string $url,
        bool $fullPage = true,
        string $preset = 'desktop',
        ContentType $contentType = ContentType::PNG,
        ?PdfOptions $pdfOptions = null,
        public readonly ?int $maxWaitMs = null
    ) {
        parent::__construct($url, $fullPage, $preset, $contentType, $pdfOptions);
        Assert::positiveInt($this->maxWaitMs, 'maxWaitMs');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = parent::toArray();
        if ($this->maxWaitMs !== null) {
            $payload['maxWaitMs'] = $this->maxWaitMs;
        }

        return $payload;
    }
}
