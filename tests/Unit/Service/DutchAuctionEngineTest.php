<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Event;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\DutchAuction;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\DutchBid;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\DutchAuctionEngine;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\DutchAuctionOutcome;

final class DutchAuctionEngineTest extends TestCase
{
    /**
     * Dutch auction: price decreases over time.
     * Start $100, decrement $10 every 60 seconds.
     *
     * @requirement FR-406
     * @babok FR-406
     */
    public function testPriceDecreasesOverTime(): void
    {
        $auction = new DutchAuction(
            eventId: 42,
            startPrice: 100.00,
            decrementAmount: 10.00,
            decrementIntervalSeconds: 60,
            floorPrice: 0.00,
            startTime: new \DateTime('2026-01-01 10:00:00')
        );

        $engine = new DutchAuctionEngine();

        // At start time: price = 100
        $result = $engine->determineOutcome($auction, [], new \DateTime('2026-01-01 10:00:00'));
        $this->assertSame(100.00, $result->currentPrice());

        // At 30 seconds: still 100 (less than one interval)
        $result = $engine->determineOutcome($auction, [], new \DateTime('2026-01-01 10:00:30'));
        $this->assertSame(100.00, $result->currentPrice());

        // At 60 seconds: 100 - 10 = 90
        $result = $engine->determineOutcome($auction, [], new \DateTime('2026-01-01 10:01:00'));
        $this->assertSame(90.00, $result->currentPrice());

        // At 150 seconds: 100 - 20 = 80 (2 intervals of 60s)
        $result = $engine->determineOutcome($auction, [], new \DateTime('2026-01-01 10:02:30'));
        $this->assertSame(80.00, $result->currentPrice());
    }

    /**
     * Bidder with max bid wins when price drops to their max.
     *
     * @requirement FR-406
     * @babok FR-406
     */
    public function testBidderWinsAtMaxBidWhenPriceDrops(): void
    {
        $auction = new DutchAuction(
            eventId: 42,
            startPrice: 100.00,
            decrementAmount: 10.00,
            decrementIntervalSeconds: 60,
            floorPrice: 0.00,
            startTime: new \DateTime('2026-01-01 10:00:00')
        );

        // Bidder A max bid $80 at 10:00
        $bidderA = new DutchBid(userId: 1, maxBid: 80.00, placedAt: new \DateTime('2026-01-01 10:00:00'));

        $engine = new DutchAuctionEngine();

        // Price drops to 80 at 120 seconds (2 intervals), A wins at 80
        $result = $engine->determineOutcome($auction, [$bidderA], new \DateTime('2026-01-01 10:02:00'));

        $this->assertTrue($result->isResolved());
        $this->assertSame(1, $result->winnerUserId());
        $this->assertSame(80.00, $result->winningBid());
        $this->assertTrue($result->isReserveMet());
    }

    /**
     * First bidder at same max price wins tie-break.
     *
     * @requirement FR-406
     * @babok FR-406
     */
    public function testFirstBidderAtSameMaxBidWins(): void
    {
        $auction = new DutchAuction(
            eventId: 42,
            startPrice: 100.00,
            decrementAmount: 10.00,
            decrementIntervalSeconds: 60,
            floorPrice: 0.00,
            startTime: new \DateTime('2026-01-01 10:00:00')
        );

        // Bidder A max bid $80 at 10:00
        $bidderA = new DutchBid(userId: 1, maxBid: 80.00, placedAt: new \DateTime('2026-01-01 10:00:00'));
        // Bidder B max bid $80 at 10:05 (later)
        $bidderB = new DutchBid(userId: 2, maxBid: 80.00, placedAt: new \DateTime('2026-01-01 10:05:00'));

        $engine = new DutchAuctionEngine();

        // Price drops to 80 at 10:02, A wins at 80
        $result = $engine->determineOutcome($auction, [$bidderA, $bidderB], new \DateTime('2026-01-01 10:02:00'));

        $this->assertTrue($result->isResolved());
        $this->assertSame(1, $result->winnerUserId());
        $this->assertSame(80.00, $result->winningBid());
    }

    /**
     * Floor price: no bids meet floor, auction ends with no winner.
     *
     * @requirement FR-406
     * @babok FR-406
     */
    public function testFloorPriceNoWinner(): void
    {
        $auction = new DutchAuction(
            eventId: 42,
            startPrice: 100.00,
            decrementAmount: 10.00,
            decrementIntervalSeconds: 60,
            floorPrice: 50.00,
            startTime: new \DateTime('2026-01-01 10:00:00')
        );

        // Bidders max bids below floor
        $bidderA = new DutchBid(userId: 1, maxBid: 40.00, placedAt: new \DateTime('2026-01-01 10:00:00'));
        $bidderB = new DutchBid(userId: 2, maxBid: 30.00, placedAt: new \DateTime('2026-01-01 10:01:00'));

        $engine = new DutchAuctionEngine();

        // Price drops to 50 at 300 seconds (5 intervals), neither bidder can afford it
        $result = $engine->determineOutcome($auction, [$bidderA, $bidderB], new \DateTime('2026-01-01 10:05:00'));

        $this->assertFalse($result->isResolved());
        $this->assertNull($result->winnerUserId());
        $this->assertFalse($result->isReserveMet());
    }

    /**
     * Bid above current price wins immediately at current price.
     *
     * @requirement FR-406
     * @babok FR-406
     */
    public function testBidAboveCurrentPriceWinsAtCurrentPrice(): void
    {
        $auction = new DutchAuction(
            eventId: 42,
            startPrice: 100.00,
            decrementAmount: 10.00,
            decrementIntervalSeconds: 60,
            floorPrice: 0.00,
            startTime: new \DateTime('2026-01-01 10:00:00')
        );

        // Bidder max bid $100, price is 90 at 60 seconds
        $bidderA = new DutchBid(userId: 1, maxBid: 100.00, placedAt: new \DateTime('2026-01-01 10:01:00'));

        $engine = new DutchAuctionEngine();

        $result = $engine->determineOutcome($auction, [$bidderA], new \DateTime('2026-01-01 10:01:00'));

        $this->assertTrue($result->isResolved());
        $this->assertSame(1, $result->winnerUserId());
        $this->assertSame(90.00, $result->winningBid()); // Pays current price, not max
    }

    /**
     * Highest max bid wins when multiple bidders.
     *
     * @requirement FR-406
     * @babok FR-406
     */
    public function testHighestMaxBidWins(): void
    {
        $auction = new DutchAuction(
            eventId: 42,
            startPrice: 100.00,
            decrementAmount: 10.00,
            decrementIntervalSeconds: 60,
            floorPrice: 0.00,
            startTime: new \DateTime('2026-01-01 10:00:00')
        );

        $bidderA = new DutchBid(userId: 1, maxBid: 90.00, placedAt: new \DateTime('2026-01-01 10:00:00'));
        $bidderB = new DutchBid(userId: 2, maxBid: 80.00, placedAt: new \DateTime('2026-01-01 10:00:00'));
        $bidderC = new DutchBid(userId: 3, maxBid: 70.00, placedAt: new \DateTime('2026-01-01 10:00:00'));

        $engine = new DutchAuctionEngine();

        // Price drops: 100 -> 90 at 60 seconds, A wins at 90
        $result = $engine->determineOutcome($auction, [$bidderA, $bidderB, $bidderC], new \DateTime('2026-01-01 10:01:00'));

        $this->assertTrue($result->isResolved());
        $this->assertSame(1, $result->winnerUserId());
        $this->assertSame(90.00, $result->winningBid());
    }

    /**
     * Negative start price rejected.
     *
     * @requirement FR-406
     * @babok FR-406
     */
    public function testNegativeStartPriceRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DutchAuction(
            eventId: 42,
            startPrice: -10.00,
            decrementAmount: 10.00,
            decrementIntervalSeconds: 60,
            floorPrice: 0.00,
            startTime: new \DateTime('2026-01-01 10:00:00')
        );
    }

    /**
     * Negative decrement amount rejected.
     *
     * @requirement FR-406
     * @babok FR-406
     */
    public function testNegativeDecrementRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DutchAuction(
            eventId: 42,
            startPrice: 100.00,
            decrementAmount: -5.00,
            decrementIntervalSeconds: 60,
            floorPrice: 0.00,
            startTime: new \DateTime('2026-01-01 10:00:00')
        );
    }

    /**
     * Negative floor price rejected.
     *
     * @requirement FR-406
     * @babok FR-406
     */
    public function testNegativeFloorPriceRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DutchAuction(
            eventId: 42,
            startPrice: 100.00,
            decrementAmount: 10.00,
            decrementIntervalSeconds: 60,
            floorPrice: -5.00,
            startTime: new \DateTime('2026-01-01 10:00:00')
        );
    }

    /**
     * Negative max bid rejected.
     *
     * @requirement FR-406
     * @babok FR-406
     */
    public function testNegativeMaxBidRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DutchBid(userId: 1, maxBid: -10.00, placedAt: new \DateTime('2026-01-01 10:00:00'));
    }
}
