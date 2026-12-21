<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Contract for bid increment validation rules.
 *
 * Determines whether a proposed bid amount is a valid next bid given the
 * current bid and configured increment rules.
 *
 * @requirement FR-101
 * @babok FR-101
 */
interface BidIncrementRule
{
    public function isValidNextBid(float $currentBid, float $proposedBid): bool;
}
