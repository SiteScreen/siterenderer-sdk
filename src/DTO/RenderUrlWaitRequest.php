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
        string $profile = 'desktop-chromium',
        ContentType $contentType = ContentType::PNG,
        RenderMode $renderMode = RenderMode::PAGE,
        ?PdfOptions $pdfOptions = null,
        ?DocumentOptions $documentOptions = null,
        ?RenderLimits $limits = null,
        public readonly ?int $maxWaitMs = null
    ) {
        parent::__construct($url, $fullPage, $profile, $contentType, $renderMode, $pdfOptions, $documentOptions, $limits);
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
