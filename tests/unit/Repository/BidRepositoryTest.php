<?php

namespace Tests\Unit\Repository;

use PHPUnit\Framework\TestCase;
use Mockery;
use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository;

/**
 * BidRepository Unit Tests
 *
 * Test suite for bid persistence layer (ksfraser domain repository).
 *
 * @package Tests\Unit\Repository
 * @requirement REQ-ENTRY-FEE-STORAGE-001
 * @covers \ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository
 * @group unit
 * @group repository
 * @group bids
 */
class BidRepositoryTest extends TestCase
{
    /**
     * @var BidRepository Repository under test
     */
    private BidRepository $repository;

    /**
     * @var \Mockery\Mock Mock WPDB
     */
    private \Mockery\MockInterface $wpdb;

    /**
     * Set up test fixtures.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->wpdb = Mockery::mock('wpdb');
        $this->wpdb->prefix = 'wp_';
        $this->repository = new BidRepository($this->wpdb, 'wp_yith_wcact_auction');
    }

    /**
     * Tear down test fixtures.
     */
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Test adding a bid successfully.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Store bid
     */
    public function test_add_bid_success(): void
    {
        $userId = 42;
        $auctionId = 123;
        $bid = '100.00';
        $date = '2026-03-23 10:00:00';

        $this->wpdb
            ->shouldReceive('insert')
            ->with(
                'wp_yith_wcact_auction',
                [
                    'user_id'    => 42,
                    'auction_id' => 123,
                    'bid'        => '100.00',
                    'date'       => '2026-03-23 10:00:00',
                    'quantity'   => 1,
                    'max_bid'    => '',
                ],
                ['%d', '%d', '%s', '%s', '%d', '%s']
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->add_bid($userId, $auctionId, $bid, $date);

        $this->assertTrue($result);
    }

    /**
     * Test adding a bid with insert failure.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Handle insert failure
     */
    public function test_add_bid_insert_failure(): void
    {
        $this->wpdb
            ->shouldReceive('insert')
            ->andReturn(false);

        $result = $this->repository->add_bid(42, 123, '100.00', '2026-03-23 10:00:00');

        $this->assertFalse($result);
    }

    /**
     * Test getting max bid when bids exist.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Get max bid
     */
    public function test_get_max_bid_with_bids(): void
    {
        $productId = 123;
        $rows = [
            (object) ['bid' => '50.00'],
            (object) ['bid' => '100.00'],
            (object) ['bid' => '75.00'],
        ];

        $this->wpdb
            ->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb
            ->shouldReceive('get_results')
            ->with('mocked_query', OBJECT)
            ->andReturn($rows);

        $maxBid = $this->repository->get_max_bid($productId);

        $this->assertSame(100.00, $maxBid);
    }

    /**
     * Test getting max bid when no bids exist.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Get max bid empty
     */
    public function test_get_max_bid_no_bids(): void
    {
        $productId = 123;

        $this->wpdb
            ->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb
            ->shouldReceive('get_results')
            ->with('mocked_query', OBJECT)
            ->andReturn([]);

        $maxBid = $this->repository->get_max_bid($productId);

        $this->assertNull($maxBid);
    }

    /**
     * Test getting all bids for an auction.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Get bids for auction
     */
    public function test_get_bids_auction(): void
    {
        $auctionId = 123;
        $rows = [
            (object) ['id' => 1, 'user_id' => 1, 'bid' => '100.00', 'date' => '2026-03-23 10:00:00'],
            (object) ['id' => 2, 'user_id' => 2, 'bid' => '90.00', 'date' => '2026-03-23 09:00:00'],
        ];

        $this->wpdb
            ->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb
            ->shouldReceive('get_results')
            ->with('mocked_query', OBJECT)
            ->andReturn($rows);

        $bids = $this->repository->get_bids_auction($auctionId);

        $this->assertCount(2, $bids);
        $this->assertIsArray($bids);
    }

    /**
     * Test getting all bids for an auction with no results.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Get bids for auction empty
     */
    public function test_get_bids_auction_empty(): void
    {
        $auctionId = 123;

        $this->wpdb
            ->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb
            ->shouldReceive('get_results')
            ->with('mocked_query', OBJECT)
            ->andReturn(null);

        $bids = $this->repository->get_bids_auction($auctionId);

        $this->assertSame([], $bids);
    }

    /**
     * Test getting last bid user when bids exist.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Get last bid user
     */
    public function test_get_last_bid_user_with_bids(): void
    {
        $userId = 42;
        $auctionId = 123;
        $rows = [
            (object) ['bid' => '100.00', 'date' => '2026-03-23 10:00:00'],
            (object) ['bid' => '90.00', 'date' => '2026-03-23 11:00:00'],
        ];

        $this->wpdb
            ->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb
            ->shouldReceive('get_results')
            ->with('mocked_query', OBJECT)
            ->andReturn($rows);

        $lastBid = $this->repository->get_last_bid_user($userId, $auctionId);

        $this->assertSame(90.00, $lastBid);
    }

    /**
     * Test getting last bid user when no bids exist.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Get last bid user empty
     */
    public function test_get_last_bid_user_no_bids(): void
    {
        $userId = 42;
        $auctionId = 123;

        $this->wpdb
            ->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb
            ->shouldReceive('get_results')
            ->with('mocked_query', OBJECT)
            ->andReturn([]);

        $lastBid = $this->repository->get_last_bid_user($userId, $auctionId);

        $this->assertNull($lastBid);
    }

    /**
     * Test rescheduling auction (deleting bids).
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Reschedule auction
     */
    public function test_reschedule_auction_success(): void
    {
        $auctionId = 123;

        $this->wpdb
            ->shouldReceive('delete')
            ->with(
                'wp_yith_wcact_auction',
                ['auction_id' => 123],
                ['%d']
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->reschedule_auction($auctionId);

        $this->assertTrue($result);
    }

    /**
     * Test rescheduling auction with no deletions.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Reschedule auction none deleted
     */
    public function test_reschedule_auction_no_deletions(): void
    {
        $auctionId = 123;

        $this->wpdb
            ->shouldReceive('delete')
            ->with(
                'wp_yith_wcact_auction',
                ['auction_id' => 123],
                ['%d']
            )
            ->once()
            ->andReturn(0);

        $result = $this->repository->reschedule_auction($auctionId);

        $this->assertFalse($result);
    }

    /**
     * Test constructor with default WPDB global.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Default WPDB
     */
    public function test_constructor_default_wpdb(): void
    {
        $GLOBALS['wpdb'] = Mockery::mock('wpdb');
        $GLOBALS['wpdb']->prefix = 'wp_';

        $repository = new BidRepository();

        $this->assertInstanceOf(BidRepository::class, $repository);

        unset($GLOBALS['wpdb']);
    }

    /**
     * Test constructor with default table name.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Default table name
     */
    public function test_constructor_default_table(): void
    {
        $this->wpdb = Mockery::mock('wpdb');
        $this->wpdb->prefix = 'wp_';

        $repository = new BidRepository($this->wpdb);

        $this->assertInstanceOf(BidRepository::class, $repository);
    }
}
