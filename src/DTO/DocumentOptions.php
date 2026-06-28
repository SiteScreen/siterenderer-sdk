<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\NotImplementedYetException;
use SiteScreen\SiteRenderer\Exception\ValidationException;

/**
 * Document-style URL PDF rendering options.
 */
final class DocumentOptions
{
    public function __construct(
        public readonly ?string $headerTemplate = null,
        public readonly ?string $footerTemplate = null,
        public readonly DocumentColorMode $colorMode = DocumentColorMode::COLOR,
        public readonly DocumentPdfMode $pdfMode = DocumentPdfMode::TEXT,
        public readonly DocumentImageDpi $imageDpi = DocumentImageDpi::DPI_300,
        public readonly ?DocumentPrinterOptions $printer = null,
        public readonly ?DocumentSignatureBlockOptions $signatureBlock = null
    ) {
        $this->assertTemplate($this->headerTemplate, 'headerTemplate');
        $this->assertTemplate($this->footerTemplate, 'footerTemplate');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if ($this->pdfMode === DocumentPdfMode::IMAGE) {
            throw new NotImplementedYetException('Document pdf:image mode is not supported by the current API yet.');
        }

        $out = [
            'colorMode' => $this->colorMode->value,
            'pdfMode' => $this->pdfMode->value,
            'imageDpi' => $this->imageDpi->value,
            'printer' => ($this->printer ?? new DocumentPrinterOptions())->toArray(),
        ];

        if ($this->headerTemplate !== null && trim($this->headerTemplate) !== '') {
            $out['headerTemplate'] = trim($this->headerTemplate);
        }
        if ($this->footerTemplate !== null && trim($this->footerTemplate) !== '') {
            $out['footerTemplate'] = trim($this->footerTemplate);
        }
        if ($this->signatureBlock !== null) {
            throw new NotImplementedYetException('Document signature/seal block is not supported by the current API yet.');
        }

        return $out;
    }

    private function assertTemplate(?string $value, string $field): void
    {
        if ($value === null) {
            return;
        }
        if (trim($value) === '') {
            return;
        }
        if (strlen($value) > 500) {
            throw new ValidationException(
                sprintf('Field "%s" must be 500 characters or less.', $field)
            );
        }
    }
}
