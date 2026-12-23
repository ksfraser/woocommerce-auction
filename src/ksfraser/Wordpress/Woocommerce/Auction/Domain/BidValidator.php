<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Validates bids against current price and optional increment rules.
 *
 * @requirement FR-003
 * @requirement FR-101
 * @babok FR-003
 * @babok FR-101
 */
final class BidValidator
{
    /** @var BidIncrementRule|null */
    private $rule;

    public function __construct(?BidIncrementRule $rule = null)
    {
        $this->rule = $rule;
    }

    /**
     * Validate bid against current price and optional increment rules.
     *
     * @param float $bid        Bid amount
     * @param float $currentBid Current auction bid
     * @return bool True if bid is valid
     * @babok FR-003
     * @babok FR-101
     * @requirement FR-003
     * @requirement FR-101
     */
    public function isValid(float $bid, float $currentBid): bool
    {
        if ($bid <= $currentBid) {
            return false;
        }

        if ($this->rule !== null && !$this->rule->isValidNextBid($currentBid, $bid)) {
            return false;
        }

        return true;
    }
}

