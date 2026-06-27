<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\Internal;

use SiteScreen\SiteRenderer\Exception\ValidationException;

/**
 * Converts local image files into `data:image/...;base64,...` strings.
 */
final class ImageDataUrl
{
    private const MAX_BYTES = 5_000_000;
    private const MIN_WIDTH = 40;
    private const MIN_HEIGHT = 20;
    private const MAX_WIDTH = 4096;
    private const MAX_HEIGHT = 4096;

    private function __construct()
    {
    }

    public static function fromImageFile(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            throw new ValidationException('Image path must be a non-empty string.');
        }
        if (!is_file($path)) {
            throw new ValidationException(sprintf('Image file "%s" was not found.', $path));
        }
        if (!is_readable($path)) {
            throw new ValidationException(sprintf('Image file "%s" is not readable.', $path));
        }

        $size = filesize($path);
        if (!is_int($size) || $size <= 0) {
            throw new ValidationException(sprintf('Image file "%s" is empty.', $path));
        }
        if ($size > self::MAX_BYTES) {
            throw new ValidationException(
                sprintf('Image file "%s" is too large (max %d bytes).', $path, self::MAX_BYTES)
            );
        }

        $meta = @getimagesize($path);
        if ($meta === false || !is_array($meta) || count($meta) < 3) {
            throw new ValidationException(sprintf('File "%s" is not a valid image.', $path));
        }

        $width = (int) ($meta[0] ?? 0);
        $height = (int) ($meta[1] ?? 0);
        if ($width < self::MIN_WIDTH || $height < self::MIN_HEIGHT) {
            throw new ValidationException(
                sprintf('Image "%s" is too small (%dx%d).', $path, $width, $height)
            );
        }
        if ($width > self::MAX_WIDTH || $height > self::MAX_HEIGHT) {
            throw new ValidationException(
                sprintf('Image "%s" is too large (%dx%d).', $path, $width, $height)
            );
        }

        $mime = strtolower((string) ($meta['mime'] ?? ''));
        if ($mime !== 'image/png' && $mime !== 'image/jpeg') {
            throw new ValidationException(
                sprintf('Image "%s" must be PNG or JPEG.', $path)
            );
        }

        $bytes = file_get_contents($path);
        if ($bytes === false || $bytes === '') {
            throw new ValidationException(sprintf('Failed to read image file "%s".', $path));
        }

        if ($mime === 'image/png' && self::isAnimatedPng($bytes)) {
            throw new ValidationException(sprintf('Animated PNG is not supported ("%s").', $path));
        }

        return sprintf(
            'data:%s;base64,%s',
            $mime,
            base64_encode($bytes)
        );
    }

    private static function isAnimatedPng(string $bytes): bool
    {
        return strpos($bytes, 'acTL') !== false;
    }
}
