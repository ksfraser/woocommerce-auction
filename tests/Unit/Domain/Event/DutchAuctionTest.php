<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Event;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\DutchAuction;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\DutchBid;

final class DutchAuctionTest extends TestCase
{
    /**
     * @requirement FR-104
     * @babok BR-006
     */
    public function testStoresDutchAuctionConfiguration(): void
    {
        $start = new \DateTimeImmutable('2026-01-01 10:00:00');
        $auction = new DutchAuction(42, 100.0, 10.0, 60, 25.0, $start);

        $this->assertSame(42, $auction->eventId());
        $this->assertSame(100.0, $auction->startPrice());
        $this->assertSame(10.0, $auction->decrementAmount());
        $this->assertSame(60, $auction->decrementIntervalSeconds());
        $this->assertSame(25.0, $auction->floorPrice());
        $this->assertSame($start, $auction->startTime());
        $this->assertSame([], $auction->bids());
    }

    /**
     * @requirement FR-104
     */
    public function testAddsBids(): void
    {
        $auction = new DutchAuction(1, 100.0, 10.0, 60, 0.0, new \DateTimeImmutable('2026-01-01 10:00:00'));
        $bid = new DutchBid(7, 80.0, new \DateTimeImmutable('2026-01-01 10:01:00'));

        $auction->addBid($bid);

        $this->assertSame([$bid], $auction->bids());
    }

    public function testRejectsNegativeStartPrice(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DutchAuction(1, -1.0, 10.0, 60, 0.0, new \DateTimeImmutable('2026-01-01 10:00:00'));
    }

    public function testRejectsNonPositiveDecrementAmount(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DutchAuction(1, 100.0, 0.0, 60, 0.0, new \DateTimeImmutable('2026-01-01 10:00:00'));
    }

    public function testRejectsNonPositiveInterval(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DutchAuction(1, 100.0, 10.0, 0, 0.0, new \DateTimeImmutable('2026-01-01 10:00:00'));
    }

    public function testRejectsNegativeFloor(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DutchAuction(1, 100.0, 10.0, 60, -1.0, new \DateTimeImmutable('2026-01-01 10:00:00'));
    }
}
