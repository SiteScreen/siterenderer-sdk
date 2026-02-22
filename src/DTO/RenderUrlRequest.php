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
        public readonly string $preset = 'desktop',
        public readonly ContentType $contentType = ContentType::PNG,
        public readonly ?PdfOptions $pdfOptions = null
    ) {
        Assert::httpUrl($this->url, 'url');
        Assert::nonEmptyString($this->preset, 'preset');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'url' => $this->url,
            'fullPage' => $this->fullPage,
            'preset' => $this->preset,
            'contentType' => $this->contentType->value,
        ];

        if ($this->pdfOptions !== null) {
            $payload['pdfOptions'] = $this->pdfOptions->toArray();
        }

        return $payload;
    }
}
