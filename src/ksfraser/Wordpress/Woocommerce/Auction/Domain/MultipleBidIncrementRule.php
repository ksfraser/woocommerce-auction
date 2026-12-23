<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Multiple bid increment rule: bids must be exact multiples of a given amount.
 *
 * E.g. multiple $100: valid bids are 100, 200, 300, ...
 * Subsequent bids must be a higher multiple than current bid.
 *
 * @requirement FR-101
 * @babok FR-101
 */
final class MultipleBidIncrementRule implements BidIncrementRule
{
    /** @var float */
    private $multiple;

    /** @var float */
    private static $epsilon = 0.001;

    /**
     * @param float $multiple
     * @babok FR-101
     * @requirement FR-101
     */
    public function __construct(float $multiple)
    {
        if ($multiple <= 0) {
            throw new \InvalidArgumentException('Multiple must be positive');
        }

        $this->multiple = $multiple;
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

        $steps = $proposedBid / $this->multiple;
        $nearestStep = round($steps);

        return abs($steps - $nearestStep) < self::$epsilon && $nearestStep > 0;
    }
}
