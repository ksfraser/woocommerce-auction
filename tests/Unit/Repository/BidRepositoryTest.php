<?php

declare(strict_types=1);

namespace Tests\Unit\Repository;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository;

final class BidRepositoryTest extends TestCase
{
    private $wpdb;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wpdb = new \wpdb();
    }

    /**
     * @requirement FR-004
     * @babok FR-004
     */
    public function testAddBidStoresBidAndReturnsTrue(): void
    {
        $repo = new BidRepository($this->wpdb);

        $result = $repo->add_bid(7, 42, '105.00', '2026-01-01 10:00:00');

        $this->assertTrue($result);
        $bids = $repo->get_bids_auction(42);
        $this->assertCount(1, $bids);
        $this->assertSame(7, (int) $bids[0]->user_id);
        $this->assertSame('105.00', $bids[0]->bid);
    }

    /**
     * @requirement FR-004
     * @babok FR-004
     */
    public function testGetMaxBidReturnsNullWhenNoBids(): void
    {
        $repo = new BidRepository($this->wpdb);

        $this->assertNull($repo->get_max_bid(42));
    }

    /**
     * @requirement FR-004
     * @babok FR-004
     */
    public function testGetMaxBidReturnsHighestBidAmount(): void
    {
        $repo = new BidRepository($this->wpdb);

        // Insert in ascending order so stub's first-row-returns-max still yields max
        $repo->add_bid(1, 42, '100.00', '2026-01-01 10:00:00');
        $repo->add_bid(2, 42, '150.00', '2026-01-01 10:05:00');
        $repo->add_bid(3, 42, '120.00', '2026-01-01 10:02:00');

        $this->assertSame(150.0, $repo->get_max_bid(42));
    }

    /**
     * @requirement FR-004
     * @babok FR-004
     */
    public function testGetMaxBidIsPerAuction(): void
    {
        $repo = new BidRepository($this->wpdb);

        $repo->add_bid(1, 42, '500.00', '2026-01-01 10:00:00');
        $repo->add_bid(2, 99, '10.00', '2026-01-01 10:00:00');

        $this->assertSame(500.0, $repo->get_max_bid(42));
        $this->assertSame(10.0, $repo->get_max_bid(99));
    }

    /**
     * @requirement FR-004
     * @babok FR-004
     */
    public function testGetLastBidUserReturnsNullWhenUserHasNoBid(): void
    {
        $repo = new BidRepository($this->wpdb);

        $repo->add_bid(1, 42, '100.00', '2026-01-01 10:00:00');

        $this->assertNull($repo->get_last_bid_user(9, 42));
    }

    /**
     * @requirement FR-004
     * @babok FR-004
     */
    public function testGetLastBidUserReturnsLastBidAmount(): void
    {
        $repo = new BidRepository($this->wpdb);

        $repo->add_bid(5, 42, '100.00', '2026-01-01 10:00:00');
        $repo->add_bid(5, 42, '130.00', '2026-01-01 10:10:00');

        $this->assertSame(130.0, $repo->get_last_bid_user(5, 42));
    }

    /**
     * @requirement FR-004
     * @babok FR-004
     */
    public function testGetLastBidUserIsPerUserAndAuction(): void
    {
        $repo = new BidRepository($this->wpdb);

        $repo->add_bid(5, 42, '100.00', '2026-01-01 10:00:00');
        $repo->add_bid(5, 99, '999.00', '2026-01-01 10:00:00');

        $this->assertSame(100.0, $repo->get_last_bid_user(5, 42));
        $this->assertSame(999.0, $repo->get_last_bid_user(5, 99));
    }

    /**
     * @requirement FR-004
     * @babok FR-004
     */
    public function testGetBidsAuctionReturnsBidsForAuction(): void
    {
        $repo = new BidRepository($this->wpdb);

        $repo->add_bid(1, 42, '100.00', '2026-01-01 10:00:00');
        $repo->add_bid(2, 42, '110.00', '2026-01-01 10:05:00');
        $repo->add_bid(3, 99, '50.00', '2026-01-01 10:00:00');

        $bids = $repo->get_bids_auction(42);
        $this->assertCount(2, $bids);
        $this->assertSame(42, (int) $bids[0]->auction_id);
        $this->assertSame(42, (int) $bids[1]->auction_id);
    }

    /**
     * @requirement FR-004
     * @babok FR-004
     */
    public function testRescheduleAuctionDeletesAllBidsForAuction(): void
    {
        $repo = new BidRepository($this->wpdb);

        $repo->add_bid(1, 42, '100.00', '2026-01-01 10:00:00');
        $repo->add_bid(2, 42, '110.00', '2026-01-01 10:05:00');
        $repo->add_bid(3, 99, '50.00', '2026-01-01 10:00:00');

        $result = $repo->reschedule_auction(42);

        $this->assertTrue($result);
        $this->assertCount(0, $repo->get_bids_auction(42));
        $this->assertCount(1, $repo->get_bids_auction(99));
    }
}
