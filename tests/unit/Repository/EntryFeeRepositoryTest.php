<?php

namespace Tests\Unit\Repository;

use PHPUnit\Framework\TestCase;
use Mockery;
use Yith\Auctions\Repository\EntryFeeRepository;

/**
 * EntryFeeRepository Unit Tests
 *
 * Test suite for entry fee and commission persistence layer.
 *
 * @package Tests\Unit\Repository
 * @requirement REQ-ENTRY-FEE-STORAGE-001
 * @covers \Yith\Auctions\Repository\EntryFeeRepository
 * @group unit
 * @group repository
 * @group entry-fees
 */
class EntryFeeRepositoryTest extends TestCase
{
    /**
     * @var EntryFeeRepository Repository under test
     */
    private EntryFeeRepository $repository;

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
        $this->repository = new EntryFeeRepository($this->wpdb);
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
     * Test recording an entry fee successfully.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Record entry fee
     */
    public function test_record_entry_fee_success(): void
    {
        $auctionId = 123;
        $bidderId = 42;
        $amount = '10.00';
        $status = 'PENDING';
        $entryFeeId = 'uuid-123';

        $this->wpdb->shouldReceive('insert')
            ->with(
                'wp_wc_auction_entry_fees',
                Mockery::on(function ($data) use ($auctionId, $bidderId, $amount, $status) {
                    return $data['auction_id'] === $auctionId
                        && $data['bidder_id'] === $bidderId
                        && $data['amount'] === $amount
                        && $data['status'] === $status
                        && isset($data['entry_fee_id'])
                        && isset($data['recorded_at'])
                        && isset($data['created_at']);
                }),
                ['%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s']
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->recordEntryFee($auctionId, $bidderId, $amount, $status);

        $this->assertIsString($result);
    }

    /**
     * Test recording an entry fee with default status.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Record entry fee default status
     */
    public function test_record_entry_fee_default_status(): void
    {
        $this->wpdb->shouldReceive('insert')
            ->with(
                'wp_wc_auction_entry_fees',
                Mockery::on(function ($data) {
                    return $data['status'] === 'PENDING';
                }),
                Mockery::any()
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->recordEntryFee(123, 42, '10.00');

        $this->assertIsString($result);
    }

    /**
     * Test recording an entry fee with insert failure.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Record entry fee failure
     */
    public function test_record_entry_fee_failure(): void
    {
        $this->wpdb->shouldReceive('insert')
            ->andReturn(false);

        $this->wpdb->last_error = 'Database error';

        $result = $this->repository->recordEntryFee(123, 42, '10.00', 'PENDING');

        $this->assertFalse($result);
    }

    /**
     * Test updating entry fee status.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Update entry fee status
     */
    public function test_update_entry_fee_status_success(): void
    {
        $entryFeeId = 'uuid-123';
        $newStatus = 'COMPLETED';

        $this->wpdb->shouldReceive('update')
            ->with(
                'wp_wc_auction_entry_fees',
                Mockery::on(function ($data) use ($newStatus) {
                    return $data['status'] === $newStatus
                        && isset($data['completed_at'])
                        && isset($data['updated_at']);
                }),
                ['entry_fee_id' => $entryFeeId],
                Mockery::any(),
                ['%s']
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->updateEntryFeeStatus($entryFeeId, $newStatus);

        $this->assertTrue($result);
    }

    /**
     * Test updating entry fee status to REFUNDED.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Update entry fee status refunded
     */
    public function test_update_entry_fee_status_refunded(): void
    {
        $entryFeeId = 'uuid-123';
        $newStatus = 'REFUNDED';

        $this->wpdb->shouldReceive('update')
            ->with(
                'wp_wc_auction_entry_fees',
                Mockery::on(function ($data) use ($newStatus) {
                    return $data['status'] === $newStatus
                        && isset($data['refunded_at']);
                }),
                Mockery::any(),
                Mockery::any()
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->updateEntryFeeStatus($entryFeeId, $newStatus);

        $this->assertTrue($result);
    }

    /**
     * Test updating entry fee status with failure.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Update entry fee status failure
     */
    public function test_update_entry_fee_status_failure(): void
    {
        $this->wpdb->shouldReceive('update')
            ->andReturn(false);

        $result = $this->repository->updateEntryFeeStatus('uuid-123', 'COMPLETED');

        $this->assertFalse($result);
    }

    /**
     * Test getting an entry fee record.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Get entry fee
     */
    public function test_get_entry_fee_found(): void
    {
        $entryFeeId = 'uuid-123';
        $expected = [
            'entry_fee_id' => 'uuid-123',
            'auction_id' => 123,
            'bidder_id' => 42,
            'amount' => '10.00',
            'status' => 'PENDING',
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_row')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($expected);

        $result = $this->repository->getEntryFee($entryFeeId);

        $this->assertIsArray($result);
        $this->assertSame('uuid-123', $result['entry_fee_id']);
    }

    /**
     * Test getting an entry fee record when not found.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Get entry fee not found
     */
    public function test_get_entry_fee_not_found(): void
    {
        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_row')
            ->with('mocked_query', ARRAY_A)
            ->andReturn(null);

        $result = $this->repository->getEntryFee('uuid-123');

        $this->assertNull($result);
    }

    /**
     * Test getting bidder's entry fee for auction.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Get bidder entry fee
     */
    public function test_get_bidder_entry_fee_found(): void
    {
        $auctionId = 123;
        $bidderId = 42;
        $expected = [
            'entry_fee_id' => 'uuid-123',
            'auction_id' => 123,
            'bidder_id' => 42,
            'amount' => '10.00',
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_row')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($expected);

        $result = $this->repository->getBidderEntryFee($auctionId, $bidderId);

        $this->assertIsArray($result);
        $this->assertSame(42, $result['bidder_id']);
    }

    /**
     * Test getting bidder's entry fee when not found.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Get bidder entry fee not found
     */
    public function test_get_bidder_entry_fee_not_found(): void
    {
        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_row')
            ->with('mocked_query', ARRAY_A)
            ->andReturn(null);

        $result = $this->repository->getBidderEntryFee(123, 42);

        $this->assertNull($result);
    }

    /**
     * Test recording an FVF commission.
     *
     * @test
     * @requirement REQ-COMMISSION-STORAGE-001: Record commission
     */
    public function test_record_commission_success(): void
    {
        $auctionId = 123;
        $winnerId = 42;
        $sellerId = 99;
        $hammerPrice = '150.00';
        $commissionAmount = '15.00';
        $commissionId = 'uuid-456';

        $this->wpdb->shouldReceive('insert')
            ->with(
                'wp_wc_auction_fvf_commissions',
                Mockery::on(function ($data) use ($auctionId, $winnerId, $sellerId, $hammerPrice, $commissionAmount) {
                    return $data['auction_id'] === $auctionId
                        && $data['winner_id'] === $winnerId
                        && $data['seller_id'] === $sellerId
                        && $data['hammer_price'] === $hammerPrice
                        && $data['commission_amount'] === $commissionAmount
                        && isset($data['commission_id'])
                        && isset($data['recorded_at']);
                }),
                ['%s', '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s']
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->recordCommission(
            $auctionId,
            $winnerId,
            $sellerId,
            $hammerPrice,
            $commissionAmount,
            'PENDING'
        );

        $this->assertIsString($result);
    }

    /**
     * Test recording an FVF commission with failure.
     *
     * @test
     * @requirement REQ-COMMISSION-STORAGE-001: Record commission failure
     */
    public function test_record_commission_failure(): void
    {
        $this->wpdb->shouldReceive('insert')
            ->andReturn(false);

        $result = $this->repository->recordCommission(
            123, 42, 99, '150.00', '15.00', 'PENDING'
        );

        $this->assertFalse($result);
    }

    /**
     * Test updating commission status.
     *
     * @test
     * @requirement REQ-COMMISSION-STORAGE-001: Update commission status
     */
    public function test_update_commission_status_success(): void
    {
        $commissionId = 'uuid-456';
        $newStatus = 'PAID';

        $this->wpdb->shouldReceive('update')
            ->with(
                'wp_wc_auction_fvf_commissions',
                Mockery::on(function ($data) use ($newStatus) {
                    return $data['status'] === $newStatus
                        && isset($data['paid_at']);
                }),
                ['commission_id' => $commissionId],
                Mockery::any()
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->updateCommissionStatus($commissionId, $newStatus);

        $this->assertTrue($result);
    }

    /**
     * Test updating commission status with failure.
     *
     * @test
     * @requirement REQ-COMMISSION-STORAGE-001: Update commission status failure
     */
    public function test_update_commission_status_failure(): void
    {
        $this->wpdb->shouldReceive('update')
            ->andReturn(false);

        $result = $this->repository->updateCommissionStatus('uuid-456', 'PAID');

        $this->assertFalse($result);
    }

    /**
     * Test getting a commission record.
     *
     * @test
     * @requirement REQ-COMMISSION-STORAGE-001: Get commission
     */
    public function test_get_commission_found(): void
    {
        $commissionId = 'uuid-456';
        $expected = [
            'commission_id' => 'uuid-456',
            'auction_id' => 123,
            'winner_id' => 42,
            'hammer_price' => '150.00',
            'commission_amount' => '15.00',
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_row')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($expected);

        $result = $this->repository->getCommission($commissionId);

        $this->assertIsArray($result);
        $this->assertSame('uuid-456', $result['commission_id']);
    }

    /**
     * Test getting commission when not found.
     *
     * @test
     * @requirement REQ-COMMISSION-STORAGE-001: Get commission not found
     */
    public function test_get_commission_not_found(): void
    {
        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_row')
            ->with('mocked_query', ARRAY_A)
            ->andReturn(null);

        $result = $this->repository->getCommission('uuid-456');

        $this->assertNull($result);
    }

    /**
     * Test getting auction commissions.
     *
     * @test
     * @requirement REQ-COMMISSION-STORAGE-001: Get auction commissions
     */
    public function test_get_auction_commissions(): void
    {
        $auctionId = 123;
        $rows = [
            ['commission_id' => 'uuid-1', 'auction_id' => 123, 'winner_id' => 42],
            ['commission_id' => 'uuid-2', 'auction_id' => 123, 'winner_id' => 43],
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($rows);

        $commissions = $this->repository->getAuctionCommissions($auctionId);

        $this->assertCount(2, $commissions);
        $this->assertIsArray($commissions);
    }

    /**
     * Test getting auction commissions with status filter.
     *
     * @test
     * @requirement REQ-COMMISSION-STORAGE-001: Get auction commissions with status
     */
    public function test_get_auction_commissions_with_status(): void
    {
        $auctionId = 123;
        $status = 'PAID';
        $rows = [
            ['commission_id' => 'uuid-1', 'auction_id' => 123, 'winner_id' => 42, 'status' => 'PAID'],
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($rows);

        $commissions = $this->repository->getAuctionCommissions($auctionId, $status);

        $this->assertCount(1, $commissions);
        $this->assertSame('PAID', $commissions[0]['status']);
    }

    /**
     * Test recording a transaction in the ledger.
     *
     * @test
     * @requirement REQ-FEE-AUDIT-TRAIL-001: Record transaction
     */
    public function test_record_transaction_success(): void
    {
        $type = 'ENTRY_FEE_RECEIVED';
        $amount = '10.00';
        $auctionId = 123;
        $userId = 42;
        $description = 'Entry fee received';

        $this->wpdb->shouldReceive('insert')
            ->with(
                'wp_wc_auction_fee_transactions',
                Mockery::on(function ($data) use ($type, $amount, $auctionId, $userId, $description) {
                    return $data['type'] === $type
                        && $data['amount'] === $amount
                        && $data['auction_id'] === $auctionId
                        && $data['user_id'] === $userId
                        && $data['description'] === $description
                        && isset($data['transaction_id'])
                        && isset($data['created_at']);
                }),
                ['%s', '%s', '%s', '%d', '%d', '%s', '%s']
            )
            ->once()
            ->andReturn(1);

        $result = $this->repository->recordTransaction(
            $type,
            $amount,
            $auctionId,
            $userId,
            $description
        );

        $this->assertTrue($result);
    }

    /**
     * Test recording a transaction with failure.
     *
     * @test
     * @requirement REQ-FEE-AUDIT-TRAIL-001: Record transaction failure
     */
    public function test_record_transaction_failure(): void
    {
        $this->wpdb->shouldReceive('insert')
            ->andReturn(false);

        $result = $this->repository->recordTransaction(
            'ENTRY_FEE_RECEIVED',
            '10.00',
            123,
            42,
            'Entry fee received'
        );

        $this->assertFalse($result);
    }

    /**
     * Test getting entry fee statistics.
     *
     * @test
     * @requirement REQ-ENTRY-FEE-STORAGE-001: Get entry fee statistics
     */
    public function test_get_entry_fee_statistics(): void
    {
        $auctionId = 123;
        $rows = [
            ['status' => 'COMPLETED', 'count' => '5', 'total' => '50.00'],
            ['status' => 'PENDING', 'count' => '2', 'total' => '20.00'],
        ];

        $this->wpdb->shouldReceive('prepare')
            ->andReturn('mocked_query');

        $this->wpdb->shouldReceive('get_results')
            ->with('mocked_query', ARRAY_A)
            ->andReturn($rows);

        $stats = $this->repository->getEntryFeeStatistics($auctionId);

        $this->assertIsArray($stats);
        $this->assertArrayHasKey('PENDING', $stats);
        $this->assertArrayHasKey('COMPLETED', $stats);
        $this->assertSame(2, $stats['PENDING']['count']);
        $this->assertSame(5, $stats['COMPLETED']['count']);
    }
}
