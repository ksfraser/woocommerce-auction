<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultiBid;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultiItemAuction;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultiItemOutcome;

final class MultiItemAuctionTest extends TestCase
{
    /**
     * 3 items available. A bids $10 for 2 items (order 1), B bids $11 for 1 item
     * (order 2), C bids $12 for 1 item (order 3).
     * Sorted: C($12) → B($11) → A($10). C takes item 1, B takes item 2, A takes item 3.
     * All three have winning bids; A only gets 1 of the 2 requested.
     *
     * @requirement FR-300
     * @requirement FR-302
     * @babok FR-300
     * @babok FR-302
     */
    public function testTopBidsWinItemsUpToAvailableStockWithPerItemTracking(): void
    {
        $auction = new MultiItemAuction(3);

        $auction->placeBid(new MultiBid(1, 10.0, 2)); // A, order 1
        $auction->placeBid(new MultiBid(2, 11.0, 1)); // B, order 2
        $auction->placeBid(new MultiBid(3, 12.0, 1)); // C, order 3

        $outcome = $auction->determineOutcome();

        $this->assertTrue($outcome->isResolved());
        $this->assertSame(3, $outcome->itemsAllocated());
        $this->assertSame(0, $outcome->remainingItems());

        $winners = $outcome->winners();
        $this->assertCount(3, $winners);

        // C: highest, wins item 1
        $this->assertSame(3, $winners[0]->userId());
        $this->assertSame(12.0, $winners[0]->amount());
        $this->assertSame(1, $winners[0]->quantityWon());
        $this->assertSame([1], $winners[0]->itemNumbers());
        $this->assertSame(12.0, $winners[0]->totalPayable());

        // B: second highest, wins item 2
        $this->assertSame(2, $winners[1]->userId());
        $this->assertSame(11.0, $winners[1]->amount());
        $this->assertSame(1, $winners[1]->quantityWon());
        $this->assertSame([2], $winners[1]->itemNumbers());
        $this->assertSame(11.0, $winners[1]->totalPayable());

        // A: third, only 1 item remains, wins item 3
        $this->assertSame(1, $winners[2]->userId());
        $this->assertSame(10.0, $winners[2]->amount());
        $this->assertSame(1, $winners[2]->quantityWon());
        $this->assertSame([3], $winners[2]->itemNumbers());
        $this->assertSame(10.0, $winners[2]->totalPayable());
    }

    /**
     * 3 items available. A bids $8 for 2 items (order 1), B bids $10 for 1 item
     * (order 2), C bids $9 for 1 item (order 3).
     * Sorted: B($10) → C($9) → A($8). B takes item 1, C takes item 2, A takes item 3.
     *
     * @requirement FR-300
     * @requirement FR-302
     * @babok FR-300
     * @babok FR-302
     */
    public function testLowerBidsLoseWhenDemandExceedsStock(): void
    {
        $auction = new MultiItemAuction(3);

        $auction->placeBid(new MultiBid(1, 8.0, 2));   // A, order 1
        $auction->placeBid(new MultiBid(2, 10.0, 1));  // B, order 2
        $auction->placeBid(new MultiBid(3, 9.0, 1));   // C, order 3

        $outcome = $auction->determineOutcome();

        $this->assertSame(3, $outcome->itemsAllocated());
        $this->assertSame(0, $outcome->remainingItems());

        $winners = $outcome->winners();
        $this->assertCount(3, $winners);

        $this->assertSame(2, $winners[0]->userId()); // B
        $this->assertSame(10.0, $winners[0]->amount());
        $this->assertSame([1], $winners[0]->itemNumbers());

        $this->assertSame(3, $winners[1]->userId()); // C
        $this->assertSame(9.0, $winners[1]->amount());
        $this->assertSame([2], $winners[1]->itemNumbers());

        $this->assertSame(1, $winners[2]->userId()); // A, only 1 left
        $this->assertSame(8.0, $winners[2]->amount());
        $this->assertSame(1, $winners[2]->quantityWon());
        $this->assertSame([3], $winners[2]->itemNumbers());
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
        $this->assertSame([1, 2], $winners[0]->itemNumbers());
        $this->assertSame(200.0, $winners[0]->totalPayable());
    }

    /**
     * Bid quantity larger than remaining stock is capped at stock.
     *
     * @requirement FR-301
     * @requirement FR-302
     * @babok FR-301
     * @babok FR-302
     */
    public function testBidQuantityCappedAtRemainingStock(): void
    {
        $auction = new MultiItemAuction(4);

        $auction->placeBid(new MultiBid(1, 100.0, 10));

        $outcome = $auction->determineOutcome();

        $this->assertSame(4, $outcome->itemsAllocated());
        $this->assertSame(0, $outcome->remainingItems());

        $winners = $outcome->winners();
        $this->assertCount(1, $winners);
        $this->assertSame(4, $winners[0]->quantityWon());
        $this->assertSame([1, 2, 3, 4], $winners[0]->itemNumbers());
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
     * Tie at same max amount: first bidder at that price wins.
     * 1 item available. A bids $10 first (order 1), B bids $10 second (order 2).
     * A wins item 1; B gets nothing.
     *
     * @requirement FR-300
     * @requirement FR-302
     * @babok FR-300
     * @babok FR-302
     */
    public function testTieAtSameAmountFirstBidderWins(): void
    {
        $auction = new MultiItemAuction(1);

        $auction->placeBid(new MultiBid(1, 10.0, 1)); // A, order 1
        $auction->placeBid(new MultiBid(2, 10.0, 1)); // B, order 2

        $outcome = $auction->determineOutcome();

        $this->assertSame(1, $outcome->itemsAllocated());
        $this->assertSame(0, $outcome->remainingItems());

        $winners = $outcome->winners();
        $this->assertCount(1, $winners);
        $this->assertSame(1, $winners[0]->userId()); // A wins
        $this->assertSame([1], $winners[0]->itemNumbers());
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
}
