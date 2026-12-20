<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

final class BidValidator
{
    public function isValid(float $bid, float $currentBid): bool
    {
        return $bid > $currentBid;
    }
}
