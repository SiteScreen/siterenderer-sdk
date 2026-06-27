<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\DTO;

use SiteScreen\SiteRenderer\Exception\ValidationException;
use SiteScreen\SiteRenderer\Internal\ImageDataUrl;

/**
 * Signature/seal block options rendered on the last page.
 */
final class DocumentSignatureBlockOptions
{
    private const DATA_IMAGE_PATTERN = '/^data:image\/(?:png|jpe?g);base64,[a-z0-9+\/=\s]+$/i';

    public function __construct(
        public readonly string $imageDataUrl,
        public readonly float $widthMm = 45.0,
        public readonly float $heightMm = 20.0,
        public readonly float $marginTopMm = 6.0,
        public readonly DocumentSignatureAlign $align = DocumentSignatureAlign::RIGHT
    ) {
        $this->assertDataImageUrl($this->imageDataUrl);
        $this->assertRange($this->widthMm, 'widthMm', 10.0, 120.0);
        $this->assertRange($this->heightMm, 'heightMm', 10.0, 80.0);
        $this->assertRange($this->marginTopMm, 'marginTopMm', 0.0, 30.0);
    }

    public static function fromImageFile(
        string $path,
        float $widthMm = 45.0,
        float $heightMm = 20.0,
        float $marginTopMm = 6.0,
        DocumentSignatureAlign $align = DocumentSignatureAlign::RIGHT
    ): self {
        return new self(
            imageDataUrl: ImageDataUrl::fromImageFile($path),
            widthMm: $widthMm,
            heightMm: $heightMm,
            marginTopMm: $marginTopMm,
            align: $align
        );
    }

    /**
     * @return array<string, string|float>
     */
    public function toArray(): array
    {
        return [
            'imageDataUrl' => $this->imageDataUrl,
            'widthMm' => $this->widthMm,
            'heightMm' => $this->heightMm,
            'marginTopMm' => $this->marginTopMm,
            'align' => $this->align->value,
        ];
    }

    private function assertDataImageUrl(string $value): void
    {
        $trimmed = trim($value);
        if ($trimmed === '' || !preg_match(self::DATA_IMAGE_PATTERN, $trimmed)) {
            throw new ValidationException('Field "imageDataUrl" must be a PNG/JPEG data:image base64 URL.');
        }
    }

    private function assertRange(float $value, string $field, float $min, float $max): void
    {
        if (!is_finite($value) || $value < $min || $value > $max) {
            throw new ValidationException(
                sprintf('Field "%s" must be between %.2f and %.2f.', $field, $min, $max)
            );
        }
    }
}
