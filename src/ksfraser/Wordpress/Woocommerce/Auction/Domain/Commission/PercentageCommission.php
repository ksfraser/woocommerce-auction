<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Commission;

/**
 * Commission as a percentage of the winning bid.
 *
 * @requirement FR-104
 * @babok FR-104
 */
final class PercentageCommission implements CommissionModel
{
    /** @var float */
    private $rate;

    public function __construct(float $rate)
    {
        $this->rate = $rate;
    }

    public function calculate(float $bid): float
    {
        return $bid * ($this->rate / 100.0);
    }
}
