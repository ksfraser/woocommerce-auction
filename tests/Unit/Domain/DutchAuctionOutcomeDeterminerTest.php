<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use ksfraser\MockWordPress\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\DutchAuctionOutcome;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\DutchAuctionOutcomeDeterminer;

final class DutchAuctionOutcomeDeterminerTest extends TestCase
{
    /**
     * @requirement FR-200
     * @babok FR-200
     */
    public function testLowestBidWinsWhenReserveMet(): void
    {
        $bids = [
            ['user_id' => 1, 'bid' => 110.0],
            ['user_id' => 2, 'bid' => 105.0],
            ['user_id' => 3, 'bid' => 108.0],
        ];

        $determiner = new DutchAuctionOutcomeDeterminer(100.0);

        $outcome = $determiner->determine($bids, true);

        $this->assertTrue($outcome->is_reserve_met());
        $this->assertSame(2, $outcome->winner_user_id());
        $this->assertSame(105.0, $outcome->winning_bid());
        $this->assertTrue($outcome->has_winner());
    }

    /**
     * @requirement FR-200
     * @babok FR-200
     */
    public function testNoWinnerWhenAllBidsBelowReserve(): void
    {
        $bids = [
            ['user_id' => 1, 'bid' => 90.0],
            ['user_id' => 2, 'bid' => 95.0],
        ];

        $determiner = new DutchAuctionOutcomeDeterminer(100.0);

        $outcome = $determiner->determine($bids, true);

        $this->assertFalse($outcome->is_reserve_met());
        $this->assertNull($outcome->winner_user_id());
        $this->assertFalse($outcome->has_winner());
    }

    /**
     * @requirement FR-200
     * @babok FR-200
     */
    public function testNoOutcomeWhenAuctionNotEnded(): void
    {
        $bids = [['user_id' => 1, 'bid' => 105.0]];

        $determiner = new DutchAuctionOutcomeDeterminer(100.0);

        $outcome = $determiner->determine($bids, false);

        $this->assertFalse($outcome->is_auction_ended());
        $this->assertNull($outcome->winner_user_id());
    }

    /**
     * @requirement FR-200
     * @babok FR-200
     */
    public function testNoWinnerWhenNoBids(): void
    {
        $determiner = new DutchAuctionOutcomeDeterminer(100.0);

        $outcome = $determiner->determine([], true);

        $this->assertFalse($outcome->is_reserve_met());
        $this->assertNull($outcome->winner_user_id());
        $this->assertFalse($outcome->has_winner());
    }
}
