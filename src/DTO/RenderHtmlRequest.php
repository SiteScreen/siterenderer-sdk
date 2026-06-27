<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Request payload for HTML rendering (async endpoint).
 */
class RenderHtmlRequest
{
    public function __construct(
        public readonly string $html,
        public readonly bool $fullPage = true,
        public readonly string $preset = 'desktop',
        public readonly ContentType $contentType = ContentType::PNG,
        public readonly ?PdfOptions $pdfOptions = null,
        public readonly ?DocumentOptions $documentOptions = null
    ) {
        Assert::nonEmptyString($this->html, 'html');
        Assert::nonEmptyString($this->preset, 'preset');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'html' => $this->html,
            'fullPage' => $this->fullPage,
            'preset' => $this->preset,
            'contentType' => $this->contentType->value,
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
