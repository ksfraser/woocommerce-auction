<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use ksfraser\MockWordPress\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Commission\CommissionCalculator;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Commission\FlatFeeCommission;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Commission\HybridCommission;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Commission\PercentageCommission;

final class CommissionCalculatorTest extends TestCase
{
    /**
     * @requirement FR-104
     */
    public function testCalculatesPercentageCommissionOnWinningBid(): void
    {
        $model = new PercentageCommission(5.0); // 5%
        $calculator = new CommissionCalculator($model);

        $this->assertSame(5.0, $calculator->commission(100.0));
    }

    /**
     * @requirement FR-104
     */
    public function testCalculatesFlatFeeCommission(): void
    {
        $model = new FlatFeeCommission(2.50);
        $calculator = new CommissionCalculator($model);

        $this->assertSame(2.50, $calculator->commission(100.0));
    }

    /**
     * @requirement FR-104
     */
    public function testCalculatesHybridCommissionPercentagePlusMinimum(): void
    {
        $model = new HybridCommission(5.0, 1.0); // 5% with $1.00 minimum floor
        $calculator = new CommissionCalculator($model);

        $this->assertSame(5.0, $calculator->commission(100.0));
    }

    /**
     * @requirement FR-104
     */
    public function testHybridUsesMinimumWhenPercentageBelowMinimum(): void
    {
        $model = new HybridCommission(5.0, 10.0); // 5% + $10.00 minimum
        $calculator = new CommissionCalculator($model);

        $this->assertSame(10.0, $calculator->commission(100.0));
    }
}
