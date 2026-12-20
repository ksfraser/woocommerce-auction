<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Commission;

/**
 * Commission as a fixed flat fee per auction.
 *
 * @requirement FR-104
 * @babok FR-104
 */
final class FlatFeeCommission implements CommissionModel
{
    /** @var float */
    private $fee;

    public function __construct(float $fee)
    {
        $this->fee = $fee;
    }

    public function calculate(float $bid): float
    {
        return $this->fee;
    }
}
