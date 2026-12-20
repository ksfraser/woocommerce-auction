<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Determines the outcome of a Dutch (reverse) auction: the lowest valid bid wins.
 *
 * @requirement FR-200
 * @babok FR-200
 */
final class DutchAuctionOutcomeDeterminer
{
    /** @var float */
    private $reservePrice;

    public function __construct(float $reservePrice)
    {
        $this->reservePrice = $reservePrice;
    }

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
            if ($topBid === null || $amount < $topBid) {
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
