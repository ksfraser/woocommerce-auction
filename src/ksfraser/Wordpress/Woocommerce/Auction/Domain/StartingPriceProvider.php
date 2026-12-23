<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Provides an explicit starting price separate from the product price.
 *
 * @requirement FR-100
 * @babok FR-100
 */
final class StartingPriceProvider
{
    /** @var float */
    private $startingPrice;

    public function __construct(float $startingPrice)
    {
        $this->startingPrice = $startingPrice;
    }

    /**
     * Get the configured starting price.
     *
     * @param object $product Auction product
     * @return float Starting price amount
     * @babok FR-100
     * @requirement FR-100
     */
    public function get_starting_price(object $product): float
    {
        return $this->startingPrice;
    }
}
