<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultiBid;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultiItemAuction;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultiItemOutcome;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultiItemWinner;

final class MultiItemAuctionTest extends TestCase
{
    /**
     * Bidder can bid on a quantity of identical items (e.g. 2 of 10).
     * Top N bids win items up to available stock.
     *
     * @requirement FR-300
     * @requirement FR-301
     * @requirement FR-302
     * @babok FR-300
     * @babok FR-301
     * @babok FR-302
     */
    public function testTopBidsWinItemsUpToAvailableStock(): void
    {
        // 10 items available.
        $auction = new MultiItemAuction(10);

        $auction->placeBid(new MultiBid(1, 100.0, 3));
        $auction->placeBid(new MultiBid(2, 90.0, 5));
        $auction->placeBid(new MultiBid(3, 80.0, 2));

        $outcome = $auction->determineOutcome();

        $this->assertTrue($outcome->isResolved());
        $this->assertSame(10, $outcome->itemsAllocated());
        $this->assertSame(0, $outcome->remainingItems());

        $winners = $outcome->winners();
        $this->assertCount(3, $winners);

        // Bidder 1: $100 for 3 items -> wins 3.
        $this->assertSame(1, $winners[0]->userId());
        $this->assertSame(100.0, $winners[0]->amount());
        $this->assertSame(3, $winners[0]->quantityWon());
        $this->assertSame(300.0, $winners[0]->totalPayable());

        // Bidder 2: $90 for 5 items -> wins 5.
        $this->assertSame(2, $winners[1]->userId());
        $this->assertSame(90.0, $winners[1]->amount());
        $this->assertSame(5, $winners[1]->quantityWon());
        $this->assertSame(450.0, $winners[1]->totalPayable());

        // Bidder 3: $80 for 2 items -> wins 2.
        $this->assertSame(3, $winners[2]->userId());
        $this->assertSame(80.0, $winners[2]->amount());
        $this->assertSame(2, $winners[2]->quantityWon());
        $this->assertSame(160.0, $winners[2]->totalPayable());
    }

    /**
     * When demand exceeds stock, lower bids lose out.
     *
     * @requirement FR-300
     * @requirement FR-302
     * @babok FR-300
     * @babok FR-302
     */
    public function testLowerBidsLoseWhenDemandExceedsStock(): void
    {
        // Only 8 items available; demand is 3 + 5 + 2 = 10.
        $auction = new MultiItemAuction(8);

        $auction->placeBid(new MultiBid(1, 100.0, 3));
        $auction->placeBid(new MultiBid(2, 90.0, 5));
        $auction->placeBid(new MultiBid(3, 80.0, 2));

        $outcome = $auction->determineOutcome();

        $this->assertSame(8, $outcome->itemsAllocated());
        $this->assertSame(0, $outcome->remainingItems());

        $winners = $outcome->winners();
        $this->assertCount(2, $winners);

        // Bidder 1 wins 3, bidder 2 wins 5 (8 total). Bidder 3 loses entirely.
        $this->assertSame(1, $winners[0]->userId());
        $this->assertSame(3, $winners[0]->quantityWon());
        $this->assertSame(2, $winners[1]->userId());
        $this->assertSame(5, $winners[1]->quantityWon());
        $this->assertSame([], array_filter($winners, static function ($w) {
            return $w->userId() === 3;
        }));
    }

    /**
     * Bidder can bid on less than the total number of items.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testBidderCanBidOnLessThanTotalItems(): void
    {
        $auction = new MultiItemAuction(10);

        $auction->placeBid(new MultiBid(1, 100.0, 2));

        $outcome = $auction->determineOutcome();

        $this->assertSame(2, $outcome->itemsAllocated());
        $this->assertSame(8, $outcome->remainingItems());

        $winners = $outcome->winners();
        $this->assertCount(1, $winners);
        $this->assertSame(1, $winners[0]->userId());
        $this->assertSame(2, $winners[0]->quantityWon());
        $this->assertSame(200.0, $winners[0]->totalPayable());
    }

    /**
     * A bid quantity larger than remaining stock is capped at stock.
     *
     * @requirement FR-301
     * @requirement FR-302
     * @babok FR-301
     * @babok FR-302
     */
    public function testBidQuantityCappedAtRemainingStock(): void
    {
        $auction = new MultiItemAuction(4);

        // Bidder 1 wants 10 items but only 4 exist.
        $auction->placeBid(new MultiBid(1, 100.0, 10));

        $outcome = $auction->determineOutcome();

        $this->assertSame(4, $outcome->itemsAllocated());
        $this->assertSame(0, $outcome->remainingItems());

        $winners = $outcome->winners();
        $this->assertCount(1, $winners);
        $this->assertSame(4, $winners[0]->quantityWon());
        $this->assertSame(400.0, $winners[0]->totalPayable());
    }

    /**
     * No bids -> no winners, all items remain.
     *
     * @requirement FR-300
     * @babok FR-300
     */
    public function testNoBidsMeansNoWinners(): void
    {
        $auction = new MultiItemAuction(10);

        $outcome = $auction->determineOutcome();

        $this->assertFalse($outcome->isResolved());
        $this->assertSame(0, $outcome->itemsAllocated());
        $this->assertSame(10, $outcome->remainingItems());
        $this->assertSame([], $outcome->winners());
    }

    /**
     * Zero quantity bid is ignored.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testZeroQuantityBidIsIgnored(): void
    {
        $auction = new MultiItemAuction(10);

        $auction->placeBid(new MultiBid(1, 100.0, 0));

        $outcome = $auction->determineOutcome();

        $this->assertFalse($outcome->isResolved());
        $this->assertSame(0, $outcome->itemsAllocated());
        $this->assertSame(10, $outcome->remainingItems());
    }

    /**
     * Negative total items is rejected.
     *
     * @requirement FR-300
     * @babok FR-300
     */
    public function testNegativeTotalItemsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MultiItemAuction(-1);
    }

    /**
     * totalItems() returns the configured stock.
     *
     * @requirement FR-300
     * @babok FR-300
     */
    public function testTotalItemsReturnsConfiguredStock(): void
    {
        $auction = new MultiItemAuction(25);

        $this->assertSame(25, $auction->totalItems());
    }

    /**
     * Negative bid amount is rejected.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testNegativeBidAmountRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MultiBid(1, -10.0, 1);
    }

    /**
     * Negative bid quantity is rejected.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testNegativeBidQuantityRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MultiBid(1, 10.0, -1);
    }

    /**
     * Negative quantity won is rejected.
     *
     * @requirement FR-302
     * @babok FR-302
     */
    public function testNegativeQuantityWonRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MultiItemWinner(1, 10.0, -1);
    }
}
