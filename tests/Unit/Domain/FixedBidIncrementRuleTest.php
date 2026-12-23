<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\FixedBidIncrementRule;

final class FixedBidIncrementRuleTest extends TestCase
{
    /**
     * @requirement FR-101
     */
    public function testAcceptsBidOnStartPriceIncrementGrid(): void
    {
        $rule = new FixedBidIncrementRule(100.0, 5.0);

        $this->assertTrue($rule->isValidNextBid(100.0, 105.0));
        $this->assertTrue($rule->isValidNextBid(105.0, 110.0));
    }

    /**
     * @requirement FR-101
     */
    public function testRejectsOffGridBid(): void
    {
        $rule = new FixedBidIncrementRule(100.0, 5.0);

        $this->assertFalse($rule->isValidNextBid(100.0, 107.0));
    }

    /**
     * @requirement FR-101
     */
    public function testRejectsBidNotGreaterThanCurrent(): void
    {
        $rule = new FixedBidIncrementRule(100.0, 5.0);

        $this->assertFalse($rule->isValidNextBid(100.0, 100.0));
        $this->assertFalse($rule->isValidNextBid(100.0, 95.0));
    }

    /**
     * @requirement FR-101
     */
    public function testRejectsBidBelowStartPrice(): void
    {
        $rule = new FixedBidIncrementRule(100.0, 5.0);

        $this->assertFalse($rule->isValidNextBid(0.0, 5.0));
    }

    public function testRejectsNegativeStartPrice(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new FixedBidIncrementRule(-1.0, 5.0);
    }

    public function testRejectsNonPositiveIncrement(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new FixedBidIncrementRule(100.0, 0.0);
    }
}
