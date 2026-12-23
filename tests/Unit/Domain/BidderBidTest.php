<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidderBid;

final class BidderBidTest extends TestCase
{
    /**
     * @requirement FR-106
     */
    public function testStoresBidderMaxBidAndQuantity(): void
    {
        $bid = new BidderBid(7, 12.5, 3);

        $this->assertSame(7, $bid->userId());
        $this->assertSame(12.5, $bid->maxBid());
        $this->assertSame(3, $bid->maxQuantity());
        $this->assertSame(3, $bid->remainingQuantity());
    }

    /**
     * @requirement FR-106
     */
    public function testAllowsZeroValues(): void
    {
        $bid = new BidderBid(1, 0.0, 0);

        $this->assertSame(0.0, $bid->maxBid());
        $this->assertSame(0, $bid->maxQuantity());
    }

    /**
     * @requirement FR-106
     */
    public function testRejectsNegativeMaxBid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new BidderBid(1, -1.0, 1);
    }

    /**
     * @requirement FR-106
     */
    public function testRejectsNegativeQuantity(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new BidderBid(1, 1.0, -1);
    }
}
