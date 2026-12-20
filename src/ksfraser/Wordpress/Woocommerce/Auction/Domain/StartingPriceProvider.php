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

    public function get_starting_price(object $product): float
    {
        return $this->startingPrice;
    }
}
