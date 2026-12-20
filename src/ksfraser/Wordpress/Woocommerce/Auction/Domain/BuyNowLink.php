<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Immutable link to the regular product that was cloned to create an auction item.
 *
 * Buy-Now is not a separate price; it links the shopper to the source product.
 *
 * @requirement FR-201
 * @babok FR-201
 */
final class BuyNowLink
{
    /** @var int */
    private $productId;

    /** @var string */
    private $url;

    /** @var string */
    private $label;

    public function __construct(int $productId, string $url, string $label = 'Buy Now')
    {
        $this->productId = $productId;
        $this->url = $url;
        $this->label = $label;
    }

    public function product_id(): int
    {
        return $this->productId;
    }

    public function url(): string
    {
        return $this->url;
    }

    public function label(): string
    {
        return $this->label;
    }
}
