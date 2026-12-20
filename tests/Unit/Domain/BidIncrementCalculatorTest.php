<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use ksfraser\MockWordPress\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidIncrementCalculator;

final class BidIncrementCalculatorTest extends TestCase
{
    /**
     * @requirement FR-101
     */
    public function testCalculatesNextBidUsingConfiguredIncrementRange(): void
    {
        $ranges = [
            ['min' => 0.0, 'max' => 100.0, 'increment' => 5.0],
            ['min' => 100.0, 'max' => null, 'increment' => 10.0],
        ];

        $calculator = new BidIncrementCalculator($ranges);

        $this->assertSame(55.0, $calculator->next_bid(50.0));
    }

    /**
     * @requirement FR-101
     */
    public function testUsesHigherRangeIncrementAboveThreshold(): void
    {
        $ranges = [
            ['min' => 0.0, 'max' => 100.0, 'increment' => 5.0],
            ['min' => 100.0, 'max' => null, 'increment' => 10.0],
        ];

        $calculator = new BidIncrementCalculator($ranges);

        $this->assertSame(110.0, $calculator->next_bid(100.0));
    }

    /**
     * @requirement FR-101
     */
    public function testReturnsSameWhenNoRangeMatches(): void
    {
        $ranges = [
            ['min' => 0.0, 'max' => 100.0, 'increment' => 5.0],
        ];

        $calculator = new BidIncrementCalculator($ranges);

        $this->assertSame(150.0, $calculator->next_bid(150.0));
    }
}
