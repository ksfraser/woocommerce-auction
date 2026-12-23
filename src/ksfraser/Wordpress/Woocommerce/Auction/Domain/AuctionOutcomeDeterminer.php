<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Determines the outcome of an auction once it has ended.
 *
 * @requirement FR-105
 * @babok FR-105
 */
final class AuctionOutcomeDeterminer
{
    /** @var float */
    private $reservePrice;

    public function __construct(float $reservePrice)
    {
        $this->reservePrice = $reservePrice;
    }

    /**
     * Determine auction outcome from bids.
     *
     * @param array  $bids       Array of bid data
     * @param bool   $auctionEnded Whether auction has ended
     * @return AuctionOutcome The auction outcome
     * @babok FR-105
     * @requirement FR-105
     */
    public function determine(array $bids, bool $auctionEnded): AuctionOutcome
    {
        if (! $auctionEnded) {
            return new AuctionOutcome(null, null, false, false);
        }

        if ($bids === []) {
            return new AuctionOutcome(null, null, false, true);
        }

        $topBid = null;
        $topUser = null;
        foreach ($bids as $bid) {
            $amount = (float) $bid['bid'];
            if ($topBid === null || $amount > $topBid) {
                $topBid = $amount;
                $topUser = (int) $bid['user_id'];
            }
        }

        $reserveMet = $topBid >= $this->reservePrice;

        return new AuctionOutcome(
            $reserveMet ? $topUser : null,
            $reserveMet ? $topBid : null,
            $reserveMet,
            true
        );
    }
}
