<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Determines whether a bid meets the reserve price.
 *
 * @requirement FR-102
 * @babok FR-102
 */
final class ReservePriceValidator
{
    /** @var float */
    private $reservePrice;

    public function __construct(float $reservePrice)
    {
        $this->reservePrice = $reservePrice;
    }

    public function is_reserve_met(float $currentBid): bool
    {
        return $currentBid >= $this->reservePrice;
    }
}
