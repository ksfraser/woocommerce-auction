<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidderBid;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultiItemAuction;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultiItemOutcome;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultiItemWinner;

final class MultiItemAuctionTest extends TestCase
{
    /**
     * Per-item escalating auction: 4 items, starting bid 5.
     *
     * Bidders: A(max 10, qty 2), B(max 11, qty 1), C(max 12, qty 1), D(max 9, qty 1).
     *
     * Items sold sequentially 1-4. For each item, active bidders (remaining qty > 0)
     * participate; highest max bid wins at their max bid price (or starting price if
     * only one active bidder). Winner's remaining qty decrements.
     *
     * Item 1: C(12) wins at 12. C qty → 0.
     * Item 2: B(11) wins at 11. B qty → 0.
     * Item 3: A(10) wins at 10. A qty → 1.
     * Item 4: A(10) wins at 10. A qty → 0.
     *
     * @requirement FR-300
     * @requirement FR-301
     * @requirement FR-302
     * @babok FR-300
     * @babok FR-301
     * @babok FR-302
     */
    public function testPerItemEscalatingAuctionWithMaxQuantityPerBidder(): void
    {
        $auction = new MultiItemAuction(4, 5.0);

        $auction->addBidderBid(new BidderBid(1, 10.0, 2)); // A
        $auction->addBidderBid(new BidderBid(2, 11.0, 1)); // B
        $auction->addBidderBid(new BidderBid(3, 12.0, 1)); // C
        $auction->addBidderBid(new BidderBid(4, 9.0, 1));  // D

        $outcome = $auction->determineOutcome();

        $this->assertTrue($outcome->isResolved());
        $this->assertSame(4, $outcome->itemsAllocated());
        $this->assertSame(0, $outcome->remainingItems());

        $winners = $outcome->winners();
        $this->assertCount(3, $winners); // A wins 2 items, B wins 1, C wins 1, D wins 0

        // C wins item 1 at 12
        $c = $winners[0];
        $this->assertSame(3, $c->userId());
        $this->assertSame(12.0, $c->amount());
        $this->assertSame(1, $c->quantityWon());
        $this->assertSame([1], $c->itemNumbers());
        $this->assertSame(12.0, $c->totalPayable());

        // B wins item 2 at 11
        $b = $winners[1];
        $this->assertSame(2, $b->userId());
        $this->assertSame(11.0, $b->amount());
        $this->assertSame(1, $b->quantityWon());
        $this->assertSame([2], $b->itemNumbers());
        $this->assertSame(11.0, $b->totalPayable());

        // A wins items 3 and 4 at 10 each (A's max qty = 2)
        $a = $winners[2];
        $this->assertSame(1, $a->userId());
        $this->assertSame(10.0, $a->amount());
        $this->assertSame(2, $a->quantityWon());
        $this->assertSame([3, 4], $a->itemNumbers());
        $this->assertSame(20.0, $a->totalPayable());

        // D wins nothing (max 9, outbid by A at 10 on item 4)
        $dWins = array_filter($winners, static function ($w) {
            return $w->userId() === 4;
        });
        $this->assertSame([], $dWins);
    }

    /**
     * Bidder can bid on less than the total number of items.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testBidderCanBidOnLessThanTotalItems(): void
    {
        $auction = new MultiItemAuction(10, 1.0);
        $auction->addBidderBid(new BidderBid(1, 100.0, 2));

        $outcome = $auction->determineOutcome();

        $this->assertSame(2, $outcome->itemsAllocated());
        $this->assertSame(8, $outcome->remainingItems());

        $winners = $outcome->winners();
        $this->assertCount(1, $winners);
        $this->assertSame(1, $winners[0]->userId());
        $this->assertSame(2, $winners[0]->quantityWon());
        $this->assertSame([1, 2], $winners[0]->itemNumbers());
        $this->assertSame(2.0, $winners[0]->totalPayable()); // starting price 1.0 × 2
    }

    /**
     * Single active bidder on an item pays starting price.
     *
     * @requirement FR-300
     * @babok FR-300
     */
    public function testSingleBidderPaysStartingPrice(): void
    {
        $auction = new MultiItemAuction(3, 5.0);
        $auction->addBidderBid(new BidderBid(1, 100.0, 3));

        $outcome = $auction->determineOutcome();

        $winners = $outcome->winners();
        $this->assertCount(1, $winners);
        $this->assertSame(1, $winners[0]->userId());
        $this->assertSame(3, $winners[0]->quantityWon());
        $this->assertSame([1, 2, 3], $winners[0]->itemNumbers());
        $this->assertSame(15.0, $winners[0]->totalPayable()); // 5 * 3
    }

    /**
     * Bidder who reaches max quantity drops out of subsequent items.
     *
     * @requirement FR-302
     * @babok FR-302
     */
    public function testBidderDropsOutAfterReachingMaxQuantity(): void
    {
        $auction = new MultiItemAuction(2, 1.0);
        $auction->addBidderBid(new BidderBid(1, 10.0, 1)); // A: max 1 item
        $auction->addBidderBid(new BidderBid(2, 5.0, 1));   // B: max 1 item

        $outcome = $auction->determineOutcome();

        // Item 1: A(10) wins at 10. A qty → 0 (out).
        // Item 2: Only B active. B wins at starting price 1.
        $winners = $outcome->winners();
        $this->assertCount(2, $winners);

        $a = $winners[0];
        $this->assertSame(1, $a->userId());
        $this->assertSame(10.0, $a->amount());
        $this->assertSame([1], $a->itemNumbers());

        $b = $winners[1];
        $this->assertSame(2, $b->userId());
        $this->assertSame(1.0, $b->amount()); // starting price, only bidder
        $this->assertSame([2], $b->itemNumbers());
    }

    /**
     * No bidders -> no winners, all items remain.
     *
     * @requirement FR-300
     * @babok FR-300
     */
    public function testNoBiddersMeansNoWinners(): void
    {
        $auction = new MultiItemAuction(10, 5.0);

        $outcome = $auction->determineOutcome();

        $this->assertFalse($outcome->isResolved());
        $this->assertSame(0, $outcome->itemsAllocated());
        $this->assertSame(10, $outcome->remainingItems());
        $this->assertSame([], $outcome->winners());
    }

    /**
     * Zero quantity bidder is ignored.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testZeroQuantityBidderIgnored(): void
    {
        $auction = new MultiItemAuction(5, 1.0);
        $auction->addBidderBid(new BidderBid(1, 100.0, 0));

        $outcome = $auction->determineOutcome();

        $this->assertFalse($outcome->isResolved());
        $this->assertSame(0, $outcome->itemsAllocated());
        $this->assertSame(5, $outcome->remainingItems());
    }

    /**
     * Negative values rejected.
     *
     * @requirement FR-300
     * @requirement FR-301
     * @babok FR-300
     * @babok FR-301
     */
    public function testNegativeValuesRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new MultiItemAuction(-1, 1.0);
    }

    public function testNegativeMaxBidRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $auction = new MultiItemAuction(1, 1.0);
        $auction->addBidderBid(new BidderBid(1, -10.0, 1));
    }

    public function testNegativeQuantityRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $auction = new MultiItemAuction(1, 1.0);
        $auction->addBidderBid(new BidderBid(1, 10.0, -1));
    }

    /**
     * BidderBid::remainingQuantity() equals maxQuantity initially.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testBidderBidRemainingQuantity(): void
    {
        $bid = new BidderBid(1, 10.0, 3);
        $this->assertSame(3, $bid->remainingQuantity());
        $this->assertSame(1, $bid->userId());
        $this->assertSame(10.0, $bid->maxBid());
    }

    /**
     * Negative BidderBid quantity is rejected.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testNegativeBidderBidQuantityRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new BidderBid(1, 10.0, -1);
    }

    /**
     * Negative BidderBid max bid is rejected.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testNegativeBidderBidMaxBidRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new BidderBid(1, -10.0, 1);
    }

    /**
     * MultiItemWinner negative quantity won is rejected.
     *
     * @requirement FR-302
     * @babok FR-302
     */
    public function testNegativeQuantityWonRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new MultiItemWinner(1, 10.0, -1, [1]);
    }

    /**
     * totalItems() returns the configured stock.
     *
     * @requirement FR-300
     * @babok FR-300
     */
    public function testTotalItemsReturnsConfiguredStock(): void
    {
        $auction = new MultiItemAuction(25, 1.0);
        $this->assertSame(25, $auction->totalItems());
    }

    /**
     * startingPrice() returns the configured starting price.
     *
     * @requirement FR-300
     * @babok FR-300
     */
    public function testStartingPriceReturnsConfiguredPrice(): void
    {
        $auction = new MultiItemAuction(10, 7.5);
        $this->assertSame(7.5, $auction->startingPrice());
    }

    /**
     * Negative starting price is rejected.
     *
     * @requirement FR-300
     * @babok FR-300
     */
    public function testNegativeStartingPriceRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new MultiItemAuction(5, -1.0);
    }
}
