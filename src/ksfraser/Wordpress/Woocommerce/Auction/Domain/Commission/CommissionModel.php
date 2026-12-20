<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Commission;

/**
 * Contract for commission calculation models.
 *
 * @requirement FR-104
 * @babok FR-104
 */
interface CommissionModel
{
    public function calculate(float $bid): float;
}
