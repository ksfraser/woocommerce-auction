<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidIncrementRule;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\FixedBidIncrementRule;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\PercentageBidIncrementRule;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultipleBidIncrementRule;

final class BidIncrementRuleTest extends TestCase
{
    /**
     * Fixed increment: bids must follow startPrice + n*increment grid.
     * E.g. start $100, increment $5: valid bids 100, 105, 110, ...
     *
     * @requirement FR-101
     * @babok FR-101
     */
    public function testFixedIncrementValidBids(): void
    {
        $rule = new FixedBidIncrementRule(100.0, 5.0);

        $this->assertTrue($rule->isValidNextBid(100.0, 105.0));
        $this->assertTrue($rule->isValidNextBid(105.0, 110.0));
        $this->assertTrue($rule->isValidNextBid(110.0, 115.0));
        $this->assertTrue($rule->isValidNextBid(110.0, 120.0)); // skip one increment
    }

    /**
     * Fixed increment: bids below starting price or not on grid are invalid.
     *
     * @requirement FR-101
     * @babok FR-101
     */
    public function testFixedIncrementInvalidBids(): void
    {
        $rule = new FixedBidIncrementRule(100.0, 5.0);

        $this->assertFalse($rule->isValidNextBid(100.0, 99.0));   // below start
        $this->assertFalse($rule->isValidNextBid(100.0, 100.0));  // equal to start (not an increase)
        $this->assertFalse($rule->isValidNextBid(100.0, 103.0));  // not on grid
        $this->assertFalse($rule->isValidNextBid(105.0, 106.0));  // not on grid from current
        $this->assertFalse($rule->isValidNextBid(105.0, 104.0));  // below current
    }

    /**
     * Percentage increment: bids must increase by percentage of current bid.
     * E.g. current $100, increment 10%: next valid bid >= $110.
     *
     * @requirement FR-101
     * @babok FR-101
     */
    public function testPercentageIncrementValidBids(): void
    {
        $rule = new PercentageBidIncrementRule(10.0); // 10%

        $this->assertTrue($rule->isValidNextBid(100.0, 110.0));
        $this->assertTrue($rule->isValidNextBid(110.0, 121.0)); // 10% of 110 = 11
        $this->assertTrue($rule->isValidNextBid(100.0, 115.0)); // above minimum increment
    }

    /**
     * Percentage increment: bids below minimum increment are invalid.
     *
     * @requirement FR-101
     * @babok FR-101
     */
    public function testPercentageIncrementInvalidBids(): void
    {
        $rule = new PercentageBidIncrementRule(10.0);

        $this->assertFalse($rule->isValidNextBid(100.0, 100.0)); // no increase
        $this->assertFalse($rule->isValidNextBid(100.0, 105.0)); // only 5% increase
        $this->assertFalse($rule->isValidNextBid(100.0, 99.0));  // below current
    }

    /**
     * Multiple increment: bids must be exact multiples of the multiple.
     * E.g. multiple 100: valid bids 100, 200, 300, ...
     *
     * @requirement FR-101
     * @babok FR-101
     */
    public function testMultipleIncrementValidBids(): void
    {
        $rule = new MultipleBidIncrementRule(100.0);

        $this->assertTrue($rule->isValidNextBid(0.0, 100.0));
        $this->assertTrue($rule->isValidNextBid(100.0, 200.0));
        $this->assertTrue($rule->isValidNextBid(200.0, 500.0));
    }

    /**
     * Multiple increment: non-multiples are invalid.
     *
     * @requirement FR-101
     * @babok FR-101
     */
    public function testMultipleIncrementInvalidBids(): void
    {
        $rule = new MultipleBidIncrementRule(100.0);

        $this->assertFalse($rule->isValidNextBid(0.0, 50.0));
        $this->assertFalse($rule->isValidNextBid(100.0, 150.0));
        $this->assertFalse($rule->isValidNextBid(200.0, 250.0));
        $this->assertFalse($rule->isValidNextBid(100.0, 100.0)); // no increase
    }

    /**
     * Percentage increment first bid.
     *
     * @requirement FR-101
     * @babok FR-101
     */
    public function testPercentageIncrementFirstBid(): void
    {
        $rule = new PercentageBidIncrementRule(10.0);

        // First bid from 0: minimum increment is 10% of some base; for 0, any positive bid
        $this->assertTrue($rule->isValidNextBid(0.0, 10.0));
        $this->assertFalse($rule->isValidNextBid(0.0, 0.0));
    }

    /**
     * Fixed increment rule rejects invalid constructor args.
     *
     * @requirement FR-101
     * @babok FR-101
     */
    public function testFixedBidIncrementRuleRejectsInvalidArgs(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new FixedBidIncrementRule(-1.0, 5.0);
    }

    public function testFixedBidIncrementRuleRejectsZeroIncrement(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new FixedBidIncrementRule(100.0, 0.0);
    }

    /**
     * Percentage bid increment rule rejects negative percentage.
     *
     * @requirement FR-101
     * @babok FR-101
     */
    public function testPercentageBidIncrementRuleRejectsNegativePercentage(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PercentageBidIncrementRule(-5.0);
    }

    /**
     * Multiple bid increment rule rejects invalid multiple.
     *
     * @requirement FR-101
     * @babok FR-101
     */
    public function testMultipleBidIncrementRuleRejectsInvalidMultiple(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new MultipleBidIncrementRule(0.0);
    }

    public function testMultipleBidIncrementRuleRejectsNegativeMultiple(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new MultipleBidIncrementRule(-100.0);
    }
}
