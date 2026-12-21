<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Service\ConfirmationScreen;

final class ConfirmationScreenTest extends TestCase
{
    private $screen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->screen = new ConfirmationScreen();
    }

    /**
     * Confirmation screen shows bidder they may win X items at max bid each.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testConfirmationShowsMultiItemSummary(): void
    {
        $result = $this->screen->generateConfirmation(
            auctionId: 42,
            bidderUserId: 7,
            bidAmount: 100.0,
            bidQuantity: 3,
            totalItemsAvailable: 10,
            auctionStart: '2026-06-01 10:00:00',
            auctionEnd: '2026-06-08 10:00:00'
        );

        $this->assertSame(42, $result['auction_id']);
        $this->assertSame(7, $result['bidder_user_id']);
        $this->assertSame(100.0, $result['bid_amount']);
        $this->assertSame(3, $result['bid_quantity']);
        $this->assertSame(300.0, $result['total_payable']); // 100 * 3
        $this->assertSame(10, $result['total_items_available']);
        $this->assertSame('pending_confirmation', $result['status']);
        $this->assertStringContainsString('3 item(s)', $result['confirmation_message']);
        $this->assertStringContainsString('$300.00', $result['confirmation_message']);
    }

    /**
     * Single item bid also requires confirmation (commitment to pay up to max bid).
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testSingleItemBidRequiresConfirmation(): void
    {
        $result = $this->screen->generateConfirmation(
            auctionId: 42,
            bidderUserId: 7,
            bidAmount: 100.0,
            bidQuantity: 1,
            totalItemsAvailable: 10,
            auctionStart: '2026-06-01 10:00:00',
            auctionEnd: '2026-06-08 10:00:00'
        );

        $this->assertSame('pending_confirmation', $result['status']);
        $this->assertSame(42, $result['auction_id']);
        $this->assertSame(7, $result['bidder_user_id']);
        $this->assertSame(100.0, $result['bid_amount']);
        $this->assertSame(1, $result['bid_quantity']);
        $this->assertSame(100.0, $result['total_payable']);
        $this->assertStringContainsString('bidding $100.00 on this item', $result['confirmation_message']);
    }

    /**
     * Negative bid quantity rejected.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testNegativeQuantityRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->screen->generateConfirmation(
            auctionId: 42,
            bidderUserId: 7,
            bidAmount: 100.0,
            bidQuantity: -1,
            totalItemsAvailable: 10,
            auctionStart: '2026-06-01 10:00:00',
            auctionEnd: '2026-06-08 10:00:00'
        );
    }

    /**
     * Bid quantity exceeds available items rejected.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testQuantityExceedsAvailableThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->screen->generateConfirmation(
            auctionId: 42,
            bidderUserId: 7,
            bidAmount: 100.0,
            bidQuantity: 15,
            totalItemsAvailable: 10,
            auctionStart: '2026-06-01 10:00:00',
            auctionEnd: '2026-06-08 10:00:00'
        );
    }

    /**
     * Confirming the bid creates a confirmed bid record.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testConfirmBidCreatesConfirmedRecord(): void
    {
        $confirmation = $this->screen->generateConfirmation(
            auctionId: 42,
            bidderUserId: 7,
            bidAmount: 100.0,
            bidQuantity: 3,
            totalItemsAvailable: 10,
            auctionStart: '2026-06-01 10:00:00',
            auctionEnd: '2026-06-08 10:00:00'
        );

        $confirmed = $this->screen->confirmBid(
            confirmationToken: $confirmation['confirmation_token'],
            bidderUserId: 7
        );

        $this->assertSame('confirmed', $confirmed['status']);
        $this->assertSame(42, $confirmed['auction_id']);
        $this->assertSame(7, $confirmed['bidder_user_id']);
        $this->assertSame(3, $confirmed['bid_quantity']);
        $this->assertSame(300.0, $confirmed['total_payable']);
    }

    /**
     * Confirming with wrong user ID rejected.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testConfirmBidWrongUserRejected(): void
    {
        $confirmation = $this->screen->generateConfirmation(
            auctionId: 42,
            bidderUserId: 7,
            bidAmount: 100.0,
            bidQuantity: 3,
            totalItemsAvailable: 10,
            auctionStart: '2026-06-01 10:00:00',
            auctionEnd: '2026-06-08 10:00:00'
        );

        $this->expectException(\LogicException::class);
        $this->screen->confirmBid(
            confirmationToken: $confirmation['confirmation_token'],
            bidderUserId: 99
        );
    }

    /**
     * Confirming with invalid token rejected.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testConfirmBidInvalidTokenRejected(): void
    {
        $this->expectException(\LogicException::class);
        $this->screen->confirmBid(
            confirmationToken: 'invalid-token',
            bidderUserId: 7
        );
    }

    /**
     * getConfirmation returns null for unknown token.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testGetConfirmationUnknownTokenReturnsNull(): void
    {
        $this->assertNull($this->screen->getConfirmation('unknown-token'));
    }

    /**
     * getConfirmation returns the confirmation by token.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testGetConfirmationReturnsConfirmation(): void
    {
        $created = $this->screen->generateConfirmation(
            auctionId: 42,
            bidderUserId: 7,
            bidAmount: 100.0,
            bidQuantity: 3,
            totalItemsAvailable: 10,
            auctionStart: '2026-06-01 10:00:00',
            auctionEnd: '2026-06-08 10:00:00'
        );

        $retrieved = $this->screen->getConfirmation($created['confirmation_token']);

        $this->assertSame($created['confirmation_token'], $retrieved['confirmation_token']);
        $this->assertSame(42, $retrieved['auction_id']);
        $this->assertSame(7, $retrieved['bidder_user_id']);
    }

    /**
     * Confirmation tokens are unique per confirmation.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testConfirmationTokensAreUnique(): void
    {
        $c1 = $this->screen->generateConfirmation(
            auctionId: 42,
            bidderUserId: 7,
            bidAmount: 100.0,
            bidQuantity: 3,
            totalItemsAvailable: 10,
            auctionStart: '2026-06-01 10:00:00',
            auctionEnd: '2026-06-08 10:00:00'
        );

        $c2 = $this->screen->generateConfirmation(
            auctionId: 42,
            bidderUserId: 7,
            bidAmount: 100.0,
            bidQuantity: 3,
            totalItemsAvailable: 10,
            auctionStart: '2026-06-01 10:00:00',
            auctionEnd: '2026-06-08 10:00:00'
        );

        $this->assertNotSame($c1['confirmation_token'], $c2['confirmation_token']);
    }
}
