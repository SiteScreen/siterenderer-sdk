<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Request payload for HTML rendering with wait semantics.
 */
final class RenderHtmlWaitRequest extends RenderHtmlRequest
{
    public function __construct(
        string $html,
        bool $fullPage = true,
        string $preset = 'desktop',
        ContentType $contentType = ContentType::PNG,
        ?PdfOptions $pdfOptions = null,
        public readonly ?int $maxWaitMs = null,
        ?DocumentOptions $documentOptions = null
    ) {
        parent::__construct($html, $fullPage, $preset, $contentType, $pdfOptions, $documentOptions);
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
