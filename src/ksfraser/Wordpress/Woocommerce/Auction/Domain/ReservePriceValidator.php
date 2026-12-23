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

    /**
     * Check if reserve price is met.
     *
     * @param float $currentBid Current bid amount
     * @return bool True if reserve is met
     * @babok FR-102
     * @requirement FR-102
     */
    public function is_reserve_met(float $currentBid): bool
    {
        return $currentBid >= $this->reservePrice;
    }
}
