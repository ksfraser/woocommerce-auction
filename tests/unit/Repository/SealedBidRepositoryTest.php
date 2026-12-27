<?php

namespace Tests\Unit\Repository;

use PHPUnit\Framework\TestCase;
use Mockery;
use Yith\Auctions\Repository\SealedBidRepository;

class SealedBidRepositoryTest extends TestCase
{
    private SealedBidRepository $repository;
    private \Mockery\MockInterface $wpdb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->wpdb = Mockery::mock('wpdb');
        $this->wpdb->prefix = 'wp_';
        $this->repository = new SealedBidRepository($this->wpdb);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_create_sealed_bid_success(): void
    {
        $auction_id = 123;
        $user_id = 42;
        $encrypted_bid = 'encrypted-bid-data';
        $bid_hash = 'hash-of-plaintext';
        $key_id = 'key-001';
        $status = 'SUBMITTED';

        $this->wpdb->shouldReceive('insert')
            ->with(
                'wp_wc_auction_sealed_bids',
                Mockery::on(function ($data) use ($auction_id, $user_id, $encrypted_bid, $bid_hash, $key_id, $status) {
                    return $data['auction_id'] === $auction_id
                        && $data['user_id'] === $user_id
                        && $data['encrypted_bid'] === $encrypted_bid
                        && $data['bid_hash'] === $bid_hash
                        && $data['key_id'] === $key_id
                        && $data['status'] === $status
                        && isset($data['sealed_bid_id'])
                        && isset($data['submitted_at'])
                        && isset($data['created_at']);
                }),
                Mockery::any()
            )
            ->once()
            ->andReturn(1);

        $this->wpdb->shouldReceive('insert')
            ->with(
                'wp_wc_auction_sealed_bid_history',
                Mockery::on(function ($data) use ($auction_id, $user_id) {
                    return $data['auction_id'] === $auction_id
                        && $data['user_id'] === $user_id
                        && $data['event_type'] === 'SUBMITTED'
                        && $data['description'] === 'Sealed bid submitted'
                        && isset($data['history_id'])
                        && isset($data['sealed_bid_id'])
                        && isset($data['created_at']);
                }),
                Mockery::any()
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->createSealedBid(
            $auction_id,
            $user_id,
            $encrypted_bid,
            $bid_hash,
            $key_id,
            $status
        );

        $this->assertIsString($result);
    }

    public function test_create_sealed_bid_default_status(): void
    {
        $this->wpdb->shouldReceive('insert')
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

    public function test_get_sealed_bid_by_id_found(): void
    {
        $sealed_bid_id = 'uuid-sealed-bid';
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

        $result = $this->repository->getSealedBidById($sealed_bid_id);

        $this->assertIsArray($result);
        $this->assertSame('uuid-sealed-bid', $result['sealed_bid_id']);
    }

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

    public function test_get_bids_for_auction(): void
    {
        $auction_id = 123;
        $rows = [
            ['sealed_bid_id' => 'uuid-1', 'auction_id' => 123, 'user_id' => 42, 'status' => 'SUBMITTED'],
            ['sealed_bid_id' => 'uuid-2', 'auction_id' => 123, 'user_id' => 43, 'status' => 'REVEALED'],
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($rows);

        $bids = $this->repository->getBidsForAuction($auction_id);

        $this->assertCount(2, $bids);
        $this->assertIsArray($bids);
    }

    public function test_get_bids_for_auction_with_status(): void
    {
        $auction_id = 123;
        $status = 'SUBMITTED';
        $rows = [
            ['sealed_bid_id' => 'uuid-1', 'auction_id' => 123, 'user_id' => 42, 'status' => 'SUBMITTED'],
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($rows);

        $bids = $this->repository->getBidsForAuction($auction_id, $status);

        $this->assertCount(1, $bids);
        $this->assertSame('SUBMITTED', $bids[0]['status']);
    }

    public function test_get_user_sealed_bid_found(): void
    {
        $auction_id = 123;
        $user_id = 42;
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

        $result = $this->repository->getUserSealedBid($auction_id, $user_id);

        $this->assertIsArray($result);
        $this->assertSame(42, $result['user_id']);
    }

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

    public function test_get_ready_for_reveal(): void
    {
        $auction_id = 123;
        $rows = [
            ['sealed_bid_id' => 'uuid-1', 'auction_id' => 123, 'user_id' => 42, 'status' => 'SUBMITTED'],
            ['sealed_bid_id' => 'uuid-2', 'auction_id' => 123, 'user_id' => 43, 'status' => 'SUBMITTED'],
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($rows);

        $bids = $this->repository->getReadyForReveal($auction_id);

        $this->assertCount(2, $bids);
        $this->assertIsArray($bids);
    }

    public function test_get_ready_for_reveal_empty(): void
    {
        $auction_id = 123;

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn([]);

        $bids = $this->repository->getReadyForReveal($auction_id);

        $this->assertSame([], $bids);
    }

    public function test_update_bid_status_revealed(): void
    {
        $sealed_bid_id = 'uuid-sealed-bid';
        $new_status = 'REVEALED';
        $plaintext_hash = 'hash-of-plaintext';

        $this->wpdb->shouldReceive('update')
            ->with(
                'wp_wc_auction_sealed_bids',
                Mockery::on(function ($data) use ($new_status, $plaintext_hash) {
                    return $data['status'] === $new_status
                        && isset($data['revealed_at'])
                        && $data['plaintext_hash'] === $plaintext_hash
                        && isset($data['updated_at']);
                }),
                ['sealed_bid_id' => $sealed_bid_id],
                ['%s', '%s', '%s', '%s'],
                ['%s']
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->updateBidStatus($sealed_bid_id, $new_status, $plaintext_hash);

        $this->assertTrue($result);
    }

    public function test_update_bid_status_non_revealed(): void
    {
        $sealed_bid_id = 'uuid-sealed-bid';
        $new_status = 'REJECTED';

        $this->wpdb->shouldReceive('update')
            ->with(
                'wp_wc_auction_sealed_bids',
                Mockery::on(function ($data) use ($new_status) {
                    return $data['status'] === $new_status
                        && !isset($data['revealed_at'])
                        && !isset($data['plaintext_hash']);
                }),
                ['sealed_bid_id' => $sealed_bid_id],
                Mockery::any(),
                Mockery::any()
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->updateBidStatus($sealed_bid_id, $new_status);

        $this->assertTrue($result);
    }

    public function test_update_bid_status_failure(): void
    {
        $this->wpdb->shouldReceive('update')
            ->andReturn(false);

        $result = $this->repository->updateBidStatus('uuid-sealed-bid', 'REVEALED', 'hash');

        $this->assertFalse($result);
    }

    public function test_record_history_success(): void
    {
        $sealed_bid_id = 'uuid-sealed-bid';
        $auction_id = 123;
        $user_id = 42;
        $event_type = 'SUBMITTED';
        $description = 'Sealed bid submitted';

        $this->wpdb->shouldReceive('insert')
            ->with(
                'wp_wc_auction_sealed_bid_history',
                Mockery::on(function ($data) use ($sealed_bid_id, $auction_id, $user_id, $event_type, $description) {
                    return $data['sealed_bid_id'] === $sealed_bid_id
                        && $data['auction_id'] === $auction_id
                        && $data['user_id'] === $user_id
                        && $data['event_type'] === $event_type
                        && $data['description'] === $description
                        && isset($data['history_id'])
                        && isset($data['created_at']);
                }),
                Mockery::any()
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->recordHistory(
            $sealed_bid_id,
            $auction_id,
            $user_id,
            $event_type,
            $description
        );

        $this->assertTrue($result);
    }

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

    public function test_get_history(): void
    {
        $sealed_bid_id = 'uuid-sealed-bid';
        $rows = [
            [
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

        $history = $this->repository->getHistory($sealed_bid_id);

        $this->assertCount(1, $history);
        $this->assertIsArray($history);
    }

    public function test_get_history_empty(): void
    {
        $sealed_bid_id = 'uuid-sealed-bid';

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn([]);

        $history = $this->repository->getHistory($sealed_bid_id);

        $this->assertSame([], $history);
    }

    public function test_get_unrevealed_bids(): void
    {
        $auction_id = 123;
        $rows = [
            ['sealed_bid_id' => 'uuid-1', 'auction_id' => 123, 'user_id' => 42, 'status' => 'SUBMITTED', 'revealed_at' => null],
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($rows);

        $bids = $this->repository->getUnrevealedBids($auction_id);

        $this->assertCount(1, $bids);
        $this->assertIsArray($bids);
    }

    public function test_delete_sealed_bid_success(): void
    {
        $sealed_bid_id = 'uuid-sealed-bid';

        $this->wpdb->shouldReceive('delete')
            ->with(
                'wp_wc_auction_sealed_bid_history',
                ['sealed_bid_id' => $sealed_bid_id],
                ['%s']
            )
            ->once()
            ->andReturn(1);

        $this->wpdb->shouldReceive('delete')
            ->with(
                'wp_wc_auction_sealed_bids',
                ['sealed_bid_id' => $sealed_bid_id],
                ['%s']
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->deleteSealedBid($sealed_bid_id);

        $this->assertTrue($result);
    }

    public function test_delete_sealed_bid_failure(): void
    {
        $this->wpdb->shouldReceive('delete')
            ->andReturn(false);

        $result = $this->repository->deleteSealedBid('uuid-sealed-bid');

        $this->assertFalse($result);
    }

    public function test_get_auction_statistics(): void
    {
        $auction_id = 123;
        $rows = [
            ['status' => 'SUBMITTED', 'count' => '3'],
            ['status' => 'REVEALED', 'count' => '2'],
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($rows);

        $stats = $this->repository->getAuctionStatistics($auction_id);

        $this->assertIsArray($stats);
        $this->assertArrayHasKey('SUBMITTED', $stats);
        $this->assertArrayHasKey('REVEALED', $stats);
        $this->assertSame(3, $stats['SUBMITTED']);
        $this->assertSame(2, $stats['REVEALED']);
        $this->assertArrayHasKey('total', $stats);
    }
}
