<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use ksfraser\MockWordPress\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\AuctionOutcome;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\AuctionOutcomeDeterminer;

final class AuctionOutcomeDeterminerTest extends TestCase
{
    /**
     * @requirement FR-105
     */
    public function testReturnsWinnerWhenReserveMetAndBidsExist(): void
    {
        $bids = [
            ['user_id' => 1, 'bid' => 105.0],
            ['user_id' => 2, 'bid' => 110.0],
        ];

        $determiner = new AuctionOutcomeDeterminer(100.0);

        $outcome = $determiner->determine($bids, true);

        $this->assertTrue($outcome->is_reserve_met());
        $this->assertSame(2, $outcome->winner_user_id());
        $this->assertSame(110.0, $outcome->winning_bid());
        $this->assertTrue($outcome->has_winner());
    }

    /**
     * @requirement FR-105
     */
    public function testReportsReserveNotMetWhenTopBidBelowReserve(): void
    {
        $bids = [
            ['user_id' => 1, 'bid' => 90.0],
        ];

        $determiner = new AuctionOutcomeDeterminer(100.0);

        $outcome = $determiner->determine($bids, true);

        $this->assertFalse($outcome->is_reserve_met());
        $this->assertNull($outcome->winner_user_id());
    }

    /**
     * @requirement FR-105
     */
    public function testReportsNoOutcomeWhenAuctionNotEnded(): void
    {
        $bids = [['user_id' => 1, 'bid' => 110.0]];

        $determiner = new AuctionOutcomeDeterminer(100.0);

        $outcome = $determiner->determine($bids, false);

        $this->assertFalse($outcome->is_auction_ended());
        $this->assertNull($outcome->winner_user_id());
    }

    /**
     * @requirement FR-105
     */
    public function testReturnsNoWinnerWhenNoBids(): void
    {
        $determiner = new AuctionOutcomeDeterminer(100.0);

        $outcome = $determiner->determine([], true);

        $this->assertFalse($outcome->is_reserve_met());
        $this->assertNull($outcome->winner_user_id());
    }
}
