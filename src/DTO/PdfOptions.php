<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\ValidationException;

/**
 * Optional PDF-specific rendering options.
 */
final class PdfOptions
{
    public function __construct(
        public readonly ?PdfMarginPreset $marginPreset = null,
        public readonly ?PdfOrientation $orientation = null,
        public readonly ?PdfFormat $format = null,
        public readonly ?float $scale = null
    ) {
        if ($this->scale !== null && !is_finite($this->scale)) {
            throw new ValidationException('Field "scale" must be a finite float value.');
        }
    }

    /**
     * @return array<string, string|float>
     */
    public function toArray(): array
    {
        $out = [];

        if ($this->marginPreset !== null) {
            $out['marginPreset'] = $this->marginPreset->value;
        }
        if ($this->orientation !== null) {
            $out['orientation'] = $this->orientation->value;
        }
        if ($this->format !== null) {
            $out['format'] = $this->format->value;
        }
        if ($this->scale !== null) {
            $out['scale'] = $this->scale;
        }

        return $out;
    }
}
