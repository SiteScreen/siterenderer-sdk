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
        public readonly string $profile = 'desktop-chromium',
        public readonly ContentType $contentType = ContentType::PNG,
        public readonly RenderMode $renderMode = RenderMode::PAGE,
        public readonly ?PdfOptions $pdfOptions = null,
        public readonly ?DocumentOptions $documentOptions = null,
        public readonly ?RenderLimits $limits = null,
        public readonly ?string $baseUrl = null
    ) {
        Assert::nonEmptyString($this->html, 'html');
        Assert::nonEmptyString($this->profile, 'profile');
        if ($this->baseUrl !== null) {
            Assert::httpUrl($this->baseUrl, 'baseUrl');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'html' => $this->html,
            'fullPage' => $this->fullPage,
            'profile' => $this->profile,
            'contentType' => $this->contentType->value,
            'renderMode' => $this->renderMode->value,
            'limits' => ($this->limits ?? new RenderLimits())->toArray(),
        ];

        if ($this->baseUrl !== null) {
            $payload['baseUrl'] = $this->baseUrl;
        }
        if ($this->pdfOptions !== null) {
            $payload['pdfOptions'] = $this->pdfOptions->toArray();
        }
        if ($this->documentOptions !== null) {
            $payload['documentOptions'] = $this->documentOptions->toArray();
        }

        return $payload;
    }
}
