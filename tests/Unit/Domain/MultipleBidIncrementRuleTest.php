<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultipleBidIncrementRule;

final class MultipleBidIncrementRuleTest extends TestCase
{
    /**
     * @requirement FR-101
     */
    public function testAcceptsExactPositiveMultipleAboveCurrent(): void
    {
        $rule = new MultipleBidIncrementRule(100.0);

        $this->assertTrue($rule->isValidNextBid(100.0, 200.0));
        $this->assertTrue($rule->isValidNextBid(0.0, 100.0));
    }

    /**
     * @requirement FR-101
     */
    public function testRejectsNonMultiple(): void
    {
        $rule = new MultipleBidIncrementRule(100.0);

        $this->assertFalse($rule->isValidNextBid(100.0, 250.0));
    }

    /**
     * @requirement FR-101
     */
    public function testRejectsBidNotGreaterThanCurrent(): void
    {
        $rule = new MultipleBidIncrementRule(100.0);

        $this->assertFalse($rule->isValidNextBid(200.0, 200.0));
        $this->assertFalse($rule->isValidNextBid(200.0, 100.0));
    }

    public function testRejectsNonPositiveMultiple(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new MultipleBidIncrementRule(0.0);
    }
}
