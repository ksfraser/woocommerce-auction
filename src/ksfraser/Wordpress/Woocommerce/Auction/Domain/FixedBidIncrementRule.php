<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Fixed bid increment rule: bids must follow startPrice + n*increment grid.
 *
 * E.g. start price $100, increment $5: valid bids are 100, 105, 110, 115, ...
 * Subsequent bids must increase by at least one increment from current bid.
 *
 * @requirement FR-101
 * @babok FR-101
 */
final class FixedBidIncrementRule implements BidIncrementRule
{
    /** @var float */
    private $startPrice;

    /** @var float */
    private $increment;

    /** @var float */
    private static $epsilon = 0.001;

    /**
     * @param float $startPrice
     * @param float $increment
     * @babok FR-101
     * @requirement FR-101
     */
    public function __construct(float $startPrice, float $increment)
    {
        if ($startPrice < 0) {
            throw new \InvalidArgumentException('Start price cannot be negative');
        }
        if ($increment <= 0) {
            throw new \InvalidArgumentException('Increment must be positive');
        }

        $this->startPrice = $startPrice;
        $this->increment = $increment;
    }

    /**
     * @param float $currentBid
     * @param float $proposedBid
     * @return bool
     * @babok FR-101
     * @requirement FR-101
     */
    public function isValidNextBid(float $currentBid, float $proposedBid): bool
    {
        if ($proposedBid <= $currentBid) {
            return false;
        }

        $diff = $proposedBid - $this->startPrice;
        if ($diff < 0) {
            return false;
        }

        $steps = $diff / $this->increment;
        $nearestStep = round($steps);

        return abs($steps - $nearestStep) < self::$epsilon && $nearestStep > 0;
    }
}
