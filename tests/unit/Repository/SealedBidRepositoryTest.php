<?php

namespace Tests\Unit\Repository {

require_once __DIR__ . '/_wp_functions.php';

use PHPUnit\Framework\TestCase;
use Mockery;
use Yith\Auctions\Repository\SealedBidRepository;

/**
 * SealedBidRepository Unit Tests
 *
 * Test suite for sealed bid persistence layer.
 *
 * @package Tests\Unit\Repository
 * @requirement REQ-SEALED-BID-STORAGE-001
 * @covers \Yith\Auctions\Repository\SealedBidRepository
 * @group unit
 * @group repository
 * @group sealed-bids
 */
class SealedBidRepositoryTest extends TestCase
{
    /**
     * @var SealedBidRepository Repository under test
     */
    private SealedBidRepository $repository;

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
        $this->repository = new SealedBidRepository($this->wpdb);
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
     * Test creating a sealed bid successfully.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Create sealed bid
     */
    public function test_create_sealed_bid_success(): void
    {
        $auctionId = 123;
        $userId = 42;
        $encryptedBid = 'encrypted-bid-data';
        $bidHash = 'hash-of-plaintext';
        $keyId = 'key-001';
        $status = 'SUBMITTED';
        $sealedBidId = 'uuid-sealed-bid';

        $this->wpdb->shouldReceive('insert')
            ->with(
                'wp_wc_auction_sealed_bids',
                Mockery::on(function ($data) use ($auctionId, $userId, $encryptedBid, $bidHash, $keyId, $status) {
                    return $data['auction_id'] === $auctionId
                        && $data['user_id'] === $userId
                        && $data['encrypted_bid'] === $encryptedBid
                        && $data['bid_hash'] === $bidHash
                        && $data['key_id'] === $keyId
                        && $data['status'] === $status
                        && isset($data['sealed_bid_id'])
                        && isset($data['submitted_at'])
                        && isset($data['created_at']);
                }),
                Mockery::any()
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->createSealedBid(
            $auctionId,
            $userId,
            $encryptedBid,
            $bidHash,
            $keyId,
            $status
        );

        $this->assertIsString($result);
    }

    /**
     * Test creating a sealed bid with default status.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Create sealed bid default status
     */
    public function test_create_sealed_bid_default_status(): void
    {
        $this->wpdb->shouldReceive('insert')
            ->with(
                'wp_wc_auction_sealed_bids',
                Mockery::on(function ($data) {
                    return $data['status'] === 'SUBMITTED';
                }),
                Mockery::any()
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->createSealedBid(
            123,
            42,
            'encrypted-bid',
            'hash',
            'key-001'
        );

        $this->assertIsString($result);
    }

    /**
     * Test creating a sealed bid with insert failure.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Create sealed bid failure
     */
    public function test_create_sealed_bid_failure(): void
    {
        $this->wpdb->shouldReceive('insert')
            ->andReturn(false);

        $this->wpdb->last_error = 'Database error';

        $result = $this->repository->createSealedBid(
            123,
            42,
            'encrypted-bid',
            'hash',
            'key-001'
        );

        $this->assertFalse($result);
    }

    /**
     * Test getting a sealed bid by ID.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Get sealed bid by ID
     */
    public function test_get_sealed_bid_by_id_found(): void
    {
        $sealedBidId = 'uuid-sealed-bid';
        $expected = [
            'sealed_bid_id' => 'uuid-sealed-bid',
            'auction_id' => 123,
            'user_id' => 42,
            'status' => 'SUBMITTED',
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_row')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($expected);

        $result = $this->repository->getSealedBidById($sealedBidId);

        $this->assertIsArray($result);
        $this->assertSame('uuid-sealed-bid', $result['sealed_bid_id']);
    }

    /**
     * Test getting a sealed bid by ID when not found.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Get sealed bid by ID not found
     */
    public function test_get_sealed_bid_by_id_not_found(): void
    {
        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_row')
            ->with('mocked_query', ARRAY_A)
            ->andReturn(null);

        $result = $this->repository->getSealedBidById('uuid-sealed-bid');

        $this->assertNull($result);
    }

    /**
     * Test getting all bids for an auction.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Get bids for auction
     */
    public function test_get_bids_for_auction(): void
    {
        $auctionId = 123;
        $rows = [
            ['sealed_bid_id' => 'uuid-1', 'auction_id' => 123, 'user_id' => 42, 'status' => 'SUBMITTED'],
            ['sealed_bid_id' => 'uuid-2', 'auction_id' => 123, 'user_id' => 43, 'status' => 'REVEALED'],
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($rows);

        $bids = $this->repository->getBidsForAuction($auctionId);

        $this->assertCount(2, $bids);
        $this->assertIsArray($bids);
    }

    /**
     * Test getting bids for an auction with status filter.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Get bids for auction with status
     */
    public function test_get_bids_for_auction_with_status(): void
    {
        $auctionId = 123;
        $status = 'SUBMITTED';
        $rows = [
            ['sealed_bid_id' => 'uuid-1', 'auction_id' => 123, 'user_id' => 42, 'status' => 'SUBMITTED'],
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($rows);

        $bids = $this->repository->getBidsForAuction($auctionId, $status);

        $this->assertCount(1, $bids);
        $this->assertSame('SUBMITTED', $bids[0]['status']);
    }

    /**
     * Test getting user's sealed bid for auction.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Get user sealed bid
     */
    public function test_get_user_sealed_bid_found(): void
    {
        $auctionId = 123;
        $userId = 42;
        $expected = [
            'sealed_bid_id' => 'uuid-sealed-bid',
            'auction_id' => 123,
            'user_id' => 42,
            'status' => 'SUBMITTED',
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_row')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($expected);

        $result = $this->repository->getUserSealedBid($auctionId, $userId);

        $this->assertIsArray($result);
        $this->assertSame(42, $result['user_id']);
    }

    /**
     * Test getting user's sealed bid when not found.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Get user sealed bid not found
     */
    public function test_get_user_sealed_bid_not_found(): void
    {
        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_row')
            ->with('mocked_query', ARRAY_A)
            ->andReturn(null);

        $result = $this->repository->getUserSealedBid(123, 42);

        $this->assertNull($result);
    }

    /**
     * Test getting bids ready for reveal.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Get ready for reveal
     */
    public function test_get_ready_for_reveal(): void
    {
        $auctionId = 123;
        $rows = [
            ['sealed_bid_id' => 'uuid-1', 'auction_id' => 123, 'user_id' => 42, 'status' => 'SUBMITTED'],
            ['sealed_bid_id' => 'uuid-2', 'auction_id' => 123, 'user_id' => 43, 'status' => 'SUBMITTED'],
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($rows);

        $bids = $this->repository->getReadyForReveal($auctionId);

        $this->assertCount(2, $bids);
        $this->assertIsArray($bids);
    }

    /**
     * Test getting bids ready for reveal with no results.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Get ready for reveal empty
     */
    public function test_get_ready_for_reveal_empty(): void
    {
        $auctionId = 123;

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn(null);

        $bids = $this->repository->getReadyForReveal($auctionId);

        $this->assertSame([], $bids);
    }

    /**
     * Test updating bid status to REVEALED.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Update bid status revealed
     */
    public function test_update_bid_status_revealed(): void
    {
        $sealedBidId = 'uuid-sealed-bid';
        $newStatus = 'REVEALED';
        $plaintextHash = 'hash-of-plaintext';

        $this->wpdb->shouldReceive('update')
            ->with(
                'wp_wc_auction_sealed_bids',
                Mockery::on(function ($data) use ($newStatus, $plaintextHash) {
                    return $data['status'] === $newStatus
                        && isset($data['revealed_at'])
                        && $data['plaintext_hash'] === $plaintextHash
                        && isset($data['updated_at']);
                }),
                ['sealed_bid_id' => $sealedBidId],
                ['%s', '%s', '%s', '%s', '%s'],
                ['%s']
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->updateBidStatus(
            $sealedBidId,
            $newStatus,
            $plaintextHash
        );

        $this->assertTrue($result);
    }

    /**
     * Test updating bid status to non-REVEALED.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Update bid status non-revealed
     */
    public function test_update_bid_status_non_revealed(): void
    {
        $sealedBidId = 'uuid-sealed-bid';
        $newStatus = 'REJECTED';

        $this->wpdb->shouldReceive('update')
            ->with(
                'wp_wc_auction_sealed_bids',
                Mockery::on(function ($data) use ($newStatus) {
                    return $data['status'] === $newStatus
                        && !isset($data['revealed_at'])
                        && !isset($data['plaintext_hash']);
                }),
                Mockery::any(),
                Mockery::any()
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->updateBidStatus($sealedBidId, $newStatus);

        $this->assertTrue($result);
    }

    /**
     * Test updating bid status with failure.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Update bid status failure
     */
    public function test_update_bid_status_failure(): void
    {
        $this->wpdb->shouldReceive('update')
            ->andReturn(false);

        $result = $this->repository->updateBidStatus('uuid-sealed-bid', 'REVEALED', 'hash');

        $this->assertFalse($result);
    }

    /**
     * Test recording sealed bid history.
     *
     * @test
     * @requirement REQ-SEALED-BID-AUDIT-TRAIL-001: Record history
     */
    public function test_record_history_success(): void
    {
        $sealedBidId = 'uuid-sealed-bid';
        $auctionId = 123;
        $userId = 42;
        $eventType = 'SUBMITTED';
        $description = 'Sealed bid submitted';

        $this->wpdb->shouldReceive('insert')
            ->with(
                'wp_wc_auction_sealed_bid_history',
                Mockery::on(function ($data) use ($sealedBidId, $auctionId, $userId, $eventType, $description) {
                    return $data['sealed_bid_id'] === $sealedBidId
                        && $data['auction_id'] === $auctionId
                        && $data['user_id'] === $userId
                        && $data['event_type'] === $eventType
                        && $data['description'] === $description
                        && isset($data['history_id'])
                        && isset($data['created_at']);
                }),
                Mockery::any(),
                Mockery::any()
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->recordHistory(
            $sealedBidId,
            $auctionId,
            $userId,
            $eventType,
            $description
        );

        $this->assertTrue($result);
    }

    /**
     * Test recording sealed bid history with failure.
     *
     * @test
     * @requirement REQ-SEALED-BID-AUDIT-TRAIL-001: Record history failure
     */
    public function test_record_history_failure(): void
    {
        $this->wpdb->shouldReceive('insert')
            ->andReturn(false);

        $result = $this->repository->recordHistory(
            'uuid-sealed-bid',
            123,
            42,
            'SUBMITTED',
            'Sealed bid submitted'
        );

        $this->assertFalse($result);
    }

    /**
     * Test getting sealed bid history.
     *
     * @test
     * @requirement REQ-SEALED-BID-AUDIT-TRAIL-001: Get history
     */
    public function test_get_history(): void
    {
        $sealedBidId = 'uuid-sealed-bid';
        $rows = [
            [
                'history_id' => 'uuid-hist-1',
                'sealed_bid_id' => 'uuid-sealed-bid',
                'event_type' => 'SUBMITTED',
                'description' => 'Sealed bid submitted',
                'metadata' => null,
                'created_at' => '2026-03-23 10:00:00',
            ],
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($rows);

        $history = $this->repository->getHistory($sealedBidId);

        $this->assertCount(1, $history);
        $this->assertIsArray($history);
    }

    /**
     * Test getting sealed bid history when empty.
     *
     * @test
     * @requirement REQ-SEALED-BID-AUDIT-TRAIL-001: Get history empty
     */
    public function test_get_history_empty(): void
    {
        $sealedBidId = 'uuid-sealed-bid';

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn(null);

        $history = $this->repository->getHistory($sealedBidId);

        $this->assertSame([], $history);
    }

    /**
     * Test getting unrevealed bids.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Get unrevealed bids
     */
    public function test_get_unrevealed_bids(): void
    {
        $auctionId = 123;
        $rows = [
            ['sealed_bid_id' => 'uuid-1', 'auction_id' => 123, 'user_id' => 42, 'status' => 'SUBMITTED', 'revealed_at' => null],
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($rows);

        $bids = $this->repository->getUnrevealedBids($auctionId);

        $this->assertCount(1, $bids);
        $this->assertIsArray($bids);
    }

    /**
     * Test deleting a sealed bid.
     *
     * @test
     * @requirement REQ-SEALED-BID-AUDIT-TRAIL-001: Delete sealed bid
     */
    public function test_delete_sealed_bid_success(): void
    {
        $sealedBidId = 'uuid-sealed-bid';

        $this->wpdb->shouldReceive('delete')
            ->with(
                'wp_wc_auction_sealed_bid_history',
                ['sealed_bid_id' => $sealedBidId],
                ['%s']
            )
            ->once()
            ->andReturn(1);

        $this->wpdb->shouldReceive('delete')
            ->with(
                'wp_wc_auction_sealed_bids',
                ['sealed_bid_id' => $sealedBidId],
                ['%s']
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->deleteSealedBid($sealedBidId);

        $this->assertTrue($result);
    }

    /**
     * Test deleting a sealed bid with failure.
     *
     * @test
     * @requirement REQ-SEALED-BID-AUDIT-TRAIL-001: Delete sealed bid failure
     */
    public function test_delete_sealed_bid_failure(): void
    {
        $this->wpdb->shouldReceive('delete')
            ->andReturn(false);

        $result = $this->repository->deleteSealedBid('uuid-sealed-bid');

        $this->assertFalse($result);
    }

    /**
     * Test getting auction bid statistics.
     *
     * @test
     * @requirement REQ-SEALED-BID-STORAGE-001: Get auction statistics
     */
    public function test_get_auction_statistics(): void
    {
        $auctionId = 123;
        $rows = [
            ['status' => 'SUBMITTED', 'count' => '3'],
            ['status' => 'REVEALED', 'count' => '2'],
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($rows);

        $stats = $this->repository->getAuctionStatistics($auctionId);

        $this->assertIsArray($stats);
        $this->assertArrayHasKey('SUBMITTED', $stats);
        $this->assertArrayHasKey('REVEALED', $stats);
        $this->assertSame(3, $stats['SUBMITTED']);
        $this->assertSame(2, $stats['REVEALED']);
        $this->assertArrayHasKey('total', $stats);
    }
}
}

namespace {
    if (!function_exists('wp_generate_uuid4')) {
        function wp_generate_uuid4(): string
        {
            return 'test-uuid-' . uniqid('', true);
        }
    }

    if (!function_exists('wp_json_encode')) {
        function wp_json_encode($value, $flags = 0): string|false
        {
            return json_encode($value, $flags);
        }
    }
}
