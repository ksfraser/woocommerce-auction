<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Percentage bid increment rule: bids must increase by at least a percentage
 * of the current bid.
 *
 * E.g. current bid $100, increment 10%: next valid bid must be >= $110.
 * From a $0 starting bid, any positive bid is accepted.
 *
 * @requirement FR-101
 * @babok FR-101
 */
final class PercentageBidIncrementRule implements BidIncrementRule
{
    /** @var float */
    private $percentage;

    /** @var float */
    private static $epsilon = 0.001;

    /**
     * @param float $percentage
     * @babok FR-101
     * @requirement FR-101
     */
    public function __construct(float $percentage)
    {
        if ($percentage < 0) {
            throw new \InvalidArgumentException('Percentage cannot be negative');
        }

        $this->percentage = $percentage;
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

        if ($currentBid <= 0) {
            return $proposedBid > 0;
        }

        $minimumBid = $currentBid * (1.0 + $this->percentage / 100.0);

        return $proposedBid >= $minimumBid - self::$epsilon;
    }
}
