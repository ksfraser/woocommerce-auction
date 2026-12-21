<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Service\Barcode;

/**
 * A generated QR code with SVG markup and dimensions.
 *
 * @requirement FR-402
 * @babok FR-402
 */
final class QrCode
{
    /** @var string */
    private $svg;

    /** @var int */
    private $width;

    /** @var int */
    private $height;

    private function __construct(string $svg, int $width, int $height)
    {
        if ($svg === '') {
            throw new \InvalidArgumentException('QR code SVG cannot be empty');
        }
        if ($width <= 0) {
            throw new \InvalidArgumentException('QR code width must be positive');
        }
        if ($height <= 0) {
            throw new \InvalidArgumentException('QR code height must be positive');
        }

        $this->svg = $svg;
        $this->width = $width;
        $this->height = $height;
    }

    public static function create(string $svg, int $width, int $height): self
    {
        return new self($svg, $width, $height);
    }

    public function svg(): string
    {
        return $this->svg;
    }

    public function width(): int
    {
        return $this->width;
    }

    public function height(): int
    {
        return $this->height;
    }

    public function dataUri(): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode($this->svg);
    }
}
