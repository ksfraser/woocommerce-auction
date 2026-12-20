<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Commission;

/**
 * Commission as a percentage of the bid with a configurable minimum.
 *
 * @requirement FR-104
 * @babok FR-104
 */
final class HybridCommission implements CommissionModel
{
    /** @var float */
    private $rate;

    /** @var float */
    private $minimum;

    public function __construct(float $rate, float $minimum)
    {
        $this->rate = $rate;
        $this->minimum = $minimum;
    }

    public function calculate(float $bid): float
    {
        $percentage = $bid * ($this->rate / 100.0);

        return $percentage >= $this->minimum ? $percentage : $this->minimum;
    }
}
