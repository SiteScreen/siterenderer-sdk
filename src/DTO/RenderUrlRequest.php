<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Request payload for URL rendering (async endpoint).
 */
class RenderUrlRequest
{
    public function __construct(
        public readonly string $url,
        public readonly bool $fullPage = true,
        public readonly string $profile = 'desktop-chromium',
        public readonly ContentType $contentType = ContentType::PNG,
        public readonly RenderMode $renderMode = RenderMode::PAGE,
        public readonly ?PdfOptions $pdfOptions = null,
        public readonly ?DocumentOptions $documentOptions = null,
        public readonly ?RenderLimits $limits = null
    ) {
        Assert::httpUrl($this->url, 'url');
        Assert::nonEmptyString($this->profile, 'profile');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'url' => $this->url,
            'profile' => $this->profile,
            'fullPage' => $this->fullPage,
            'contentType' => $this->contentType->value,
            'renderMode' => $this->renderMode->value,
            'limits' => ($this->limits ?? new RenderLimits())->toArray(),
        ];

        if ($this->pdfOptions !== null) {
            $payload['pdfOptions'] = $this->pdfOptions->toArray();
        }
        if ($this->documentOptions !== null) {
            $payload['documentOptions'] = $this->documentOptions->toArray();
        }

        return $payload;
    }
}
