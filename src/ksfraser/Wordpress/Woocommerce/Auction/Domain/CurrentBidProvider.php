<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Computes the current bid: the greater of the starting price and the highest
 * bid placed so far.
 *
 * Extracted from WC_Product_Auction::get_current_bid(). No WP/WC globals.
 *
 * @requirement BR-003
 * @requirement FR-005
 * @babok BR-003
 * @babok FR-005
 */
final class CurrentBidProvider
{
    /** @var BidReader */
    private $bidReader;

    /** @var float */
    private $startPrice;

    public function __construct(BidReader $bidReader, float $startPrice)
    {
        $this->bidReader = $bidReader;
        $this->startPrice = $startPrice;
    }

    public function get_current_bid(int $productId): float
    {
        $maxBid = $this->bidReader->get_max_bid($productId);

        if ($maxBid === null || $maxBid < $this->startPrice) {
            return $this->startPrice;
        }

        return $maxBid;
    }
}
