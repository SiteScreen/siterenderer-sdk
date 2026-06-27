<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

/**
 * Printer-oriented settings for document rendering.
 */
final class DocumentPrinterOptions
{
    public function __construct(
        public readonly ?PdfOrientation $orientation = null,
        public readonly DocumentHighContrastMode $highContrastMode = DocumentHighContrastMode::OFF
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        $out = [
            'highContrastMode' => $this->highContrastMode->value,
        ];

        if ($this->orientation !== null) {
            $out['orientation'] = $this->orientation->value;
        }

        return $out;
    }
}
