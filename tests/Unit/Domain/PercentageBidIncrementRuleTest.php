<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\PercentageBidIncrementRule;

final class PercentageBidIncrementRuleTest extends TestCase
{
    /**
     * @requirement FR-101
     */
    public function testAcceptsBidAtOrAboveRequiredPercentage(): void
    {
        $rule = new PercentageBidIncrementRule(10.0);

        $this->assertTrue($rule->isValidNextBid(100.0, 110.0));
        $this->assertTrue($rule->isValidNextBid(100.0, 120.0));
    }

    /**
     * @requirement FR-101
     */
    public function testRejectsBidBelowRequiredPercentage(): void
    {
        $rule = new PercentageBidIncrementRule(10.0);

        $this->assertFalse($rule->isValidNextBid(100.0, 109.0));
    }

    /**
     * @requirement FR-101
     */
    public function testRejectsBidNotGreaterThanCurrent(): void
    {
        $rule = new PercentageBidIncrementRule(10.0);

        $this->assertFalse($rule->isValidNextBid(100.0, 100.0));
    }

    /**
     * @requirement FR-101
     */
    public function testAllowsAnyPositiveBidWhenCurrentIsZero(): void
    {
        $rule = new PercentageBidIncrementRule(10.0);

        $this->assertTrue($rule->isValidNextBid(0.0, 0.01));
        $this->assertFalse($rule->isValidNextBid(0.0, 0.0));
    }

    public function testRejectsNegativePercentage(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PercentageBidIncrementRule(-1.0);
    }
}
