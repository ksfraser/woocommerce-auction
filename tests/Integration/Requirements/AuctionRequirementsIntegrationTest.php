<?php

declare(strict_types=1);

namespace Tests\Integration\Requirements;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\AuctionOutcomeDeterminer;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidIncrementCalculator;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidderBid;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\DutchAuctionOutcomeDeterminer;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\DutchAuction;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\DutchAuctionEngine;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\DutchBid;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\FixedBidIncrementRule;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultiItemAuction;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\PercentageBidIncrementRule;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\ReservePriceValidator;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\StartingPriceProvider;

final class AuctionRequirementsIntegrationTest extends TestCase
{
    /**
     * @requirement FR-100
     * @requirement FR-102
     * @babok UC-001
     */
    public function testUc001StartingAndReserveAreExplicit(): void
    {
        $provider = new StartingPriceProvider(50.0);
        $reserve = new ReservePriceValidator(75.0);

        $this->assertSame(50.0, $provider->get_starting_price((object) ['price' => 999]));
        $this->assertFalse($reserve->is_reserve_met(74.99));
        $this->assertTrue($reserve->is_reserve_met(75.0));
    }

    /**
     * @requirement FR-101
     * @babok UC-003
     * @babok UC-007
     */
    public function testUc003Uc007BandedFixedAndPercentageIncrements(): void
    {
        $banded = new BidIncrementCalculator([
            ['min' => 0.0, 'max' => 100.0, 'increment' => 1.0],
            ['min' => 100.0, 'max' => 1000.0, 'increment' => 5.0],
            ['min' => 1000.0, 'max' => null, 'increment' => 20.0],
        ]);

        $this->assertSame(51.0, $banded->next_bid(50.0));
        $this->assertSame(105.0, $banded->next_bid(100.0));
        $this->assertSame(1020.0, $banded->next_bid(1000.0));

        $fixed = new FixedBidIncrementRule(100.0, 5.0);
        $this->assertTrue($fixed->isValidNextBid(100.0, 105.0));
        $this->assertFalse($fixed->isValidNextBid(100.0, 106.0));

        $percent = new PercentageBidIncrementRule(10.0);
        $this->assertTrue($percent->isValidNextBid(100.0, 110.0));
        $this->assertFalse($percent->isValidNextBid(100.0, 109.0));
    }

    /**
     * @requirement FR-103
     * @babok UC-004
     */
    public function testUc004EnglishHighestBidWinsOnlyWhenReserveMet(): void
    {
        $determiner = new AuctionOutcomeDeterminer(100.0);

        $noReserve = $determiner->determine([
            ['user_id' => 1, 'bid' => 90.0],
            ['user_id' => 2, 'bid' => 95.0],
        ], true);
        $this->assertFalse($noReserve->has_winner());
        $this->assertFalse($noReserve->is_reserve_met());

        $winner = $determiner->determine([
            ['user_id' => 1, 'bid' => 90.0],
            ['user_id' => 2, 'bid' => 120.0],
            ['user_id' => 3, 'bid' => 110.0],
        ], true);
        $this->assertTrue($winner->has_winner());
        $this->assertSame(2, $winner->winner_user_id());
        $this->assertSame(120.0, $winner->winning_bid());
    }

    /**
     * @requirement FR-104
     * @requirement FR-105
     * @babok UC-008
     */
    public function testUc008DutchDropsToMaxBidAndReserveIsFloor(): void
    {
        $auction = new DutchAuction(1, 100.0, 10.0, 60, 30.0, new \DateTimeImmutable('2026-01-01 10:00:00'));
        $engine = new DutchAuctionEngine();
        $bids = [
            new DutchBid(1, 80.0, new \DateTimeImmutable('2026-01-01 10:00:00')),
            new DutchBid(2, 85.0, new \DateTimeImmutable('2026-01-01 10:00:10')),
        ];

        $won = $engine->determineOutcome($auction, $bids, new \DateTimeImmutable('2026-01-01 10:02:00')); // price 80
        $this->assertTrue($won->isResolved());
        $this->assertSame(2, $won->winnerUserId()); // higher max bid wins at current price
        $this->assertSame(80.0, $won->winningBid());

        $floor = new DutchAuction(2, 100.0, 10.0, 60, 30.0, new \DateTimeImmutable('2026-01-01 10:00:00'));
        $noWinner = $engine->determineOutcome($floor, [new DutchBid(1, 20.0, new \DateTimeImmutable('2026-01-01 10:00:00'))], new \DateTimeImmutable('2026-01-01 11:00:00'));
        $this->assertFalse($noWinner->isResolved());
        $this->assertSame(30.0, $noWinner->currentPrice());
        $this->assertFalse($noWinner->isReserveMet());
    }

    /**
     * @requirement FR-104
     * @babok UC-008
     */
    public function testUc008DutchReserveBasedLowestBidVariant(): void
    {
        $determiner = new DutchAuctionOutcomeDeterminer(100.0);
        $outcome = $determiner->determine([
            ['user_id' => 1, 'bid' => 110.0],
            ['user_id' => 2, 'bid' => 105.0],
        ], true);

        $this->assertTrue($outcome->has_winner());
        $this->assertSame(2, $outcome->winner_user_id());
        $this->assertSame(105.0, $outcome->winning_bid());
    }

    /**
     * @requirement FR-106
     * @babok UC-010
     */
    public function testUc010MultiUnitAllocationBidOnXOfY(): void
    {
        $auction = new MultiItemAuction(4, 5.0);
        $auction->addBidderBid(new BidderBid(1, 10.0, 2));
        $auction->addBidderBid(new BidderBid(2, 11.0, 1));
        $auction->addBidderBid(new BidderBid(3, 12.0, 1));
        $auction->addBidderBid(new BidderBid(4, 9.0, 1));

        $outcome = $auction->determineOutcome();
        $winners = $outcome->winners();

        $this->assertSame(4, $outcome->itemsAllocated());
        $this->assertCount(3, $winners);
        $this->assertSame([1], $winners[0]->itemNumbers());
        $this->assertSame(12.0, $winners[0]->totalPayable());
        $this->assertSame([3, 4], $winners[2]->itemNumbers());
        $this->assertSame(20.0, $winners[2]->totalPayable());
    }
}
