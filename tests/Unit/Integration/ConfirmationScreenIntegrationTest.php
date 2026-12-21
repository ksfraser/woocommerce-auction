<?php

declare(strict_types=1);

namespace Tests\Unit\Integration;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Integration\ConfirmationScreenIntegration;

final class ConfirmationScreenIntegrationTest extends TestCase
{
    private $integration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->integration = new ConfirmationScreenIntegration();
    }

    /**
     * Multi-item bid is intercepted and returns confirmation data instead of placing bid.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testInterceptsMultiItemBidAndReturnsConfirmation(): void
    {
        $result = $this->integration->processBid([
            'bid' => 100.0,
            'product' => 42,
            'quantity' => 3,
        ], 7);

        $this->assertSame('pending_confirmation', $result['status']);
        $this->assertArrayHasKey('confirmation_token', $result);
        $this->assertSame(42, $result['auction_id']);
        $this->assertSame(7, $result['bidder_user_id']);
        $this->assertSame(100.0, $result['bid_amount']);
        $this->assertSame(3, $result['bid_quantity']);
        $this->assertSame(300.0, $result['total_payable']);
        $this->assertStringContainsString('3 item(s)', $result['confirmation_message']);
    }

    /**
     * Single-item bid also requires confirmation (no more direct pass-through).
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testSingleItemBidRequiresConfirmation(): void
    {
        $result = $this->integration->processBid([
            'bid' => 100.0,
            'product' => 42,
            'quantity' => 1,
        ], 7);

        $this->assertSame('pending_confirmation', $result['status']);
        $this->assertArrayHasKey('confirmation_token', $result);
        $this->assertSame(42, $result['auction_id']);
        $this->assertSame(7, $result['bidder_user_id']);
        $this->assertSame(100.0, $result['bid_amount']);
        $this->assertSame(1, $result['bid_quantity']);
        $this->assertSame(100.0, $result['total_payable']);
        $this->assertStringContainsString('bidding $100.00 on this item', $result['confirmation_message']);
    }

    /**
     * Confirming with valid token places the bid.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testConfirmBidWithValidTokenPlacesBid(): void
    {
        $confirmation = $this->integration->processBid([
            'bid' => 100.0,
            'product' => 42,
            'quantity' => 3,
        ], 7);

        $confirmed = $this->integration->confirmBid(
            $confirmation['confirmation_token'],
            7
        );

        $this->assertSame('confirmed', $confirmed['status']);
        $this->assertSame(42, $confirmed['auction_id']);
        $this->assertSame(7, $confirmed['bidder_user_id']);
        $this->assertSame(3, $confirmed['bid_quantity']);
        $this->assertSame(300.0, $confirmed['total_payable']);
        $this->assertNotEmpty($confirmed['confirmed_at']);
    }

    /**
     * Confirming with wrong user ID is rejected.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testConfirmBidWrongUserRejected(): void
    {
        $confirmation = $this->integration->processBid([
            'bid' => 100.0,
            'product' => 42,
            'quantity' => 3,
        ], 7);

        $this->expectException(\LogicException::class);
        $this->integration->confirmBid(
            $confirmation['confirmation_token'],
            99
        );
    }

    /**
     * Confirming with invalid token is rejected.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testConfirmBidInvalidTokenRejected(): void
    {
        $this->expectException(\LogicException::class);
        $this->integration->confirmBid('invalid-token', 7);
    }

    /**
     * Confirmation tokens are unique per confirmation.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testConfirmationTokensAreUnique(): void
    {
        $c1 = $this->integration->processBid([
            'bid' => 100.0,
            'product' => 42,
            'quantity' => 3,
        ], 7);

        $c2 = $this->integration->processBid([
            'bid' => 100.0,
            'product' => 42,
            'quantity' => 3,
        ], 7);

        $this->assertNotSame($c1['confirmation_token'], $c2['confirmation_token']);
    }

    /**
     * Zero quantity bid is rejected.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testZeroQuantityRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->integration->processBid([
            'bid' => 100.0,
            'product' => 42,
            'quantity' => 0,
        ], 7);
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
        $this->integration->processBid([
            'bid' => -10.0,
            'product' => 42,
            'quantity' => 1,
        ], 7);
    }

    /**
     * Bidder can increase their max bid on a pending confirmation.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testUpdateMaxBidCanIncrease(): void
    {
        $confirmation = $this->integration->processBid([
            'bid' => 100.0,
            'product' => 42,
            'quantity' => 2,
        ], 7);

        $updated = $this->integration->updateMaxBid(
            $confirmation['confirmation_token'],
            7,
            150.0,
            5.0 // starting price
        );

        $this->assertSame('pending_confirmation', $updated['status']);
        $this->assertSame(100.0, $updated['old_max_bid']);
        $this->assertSame(150.0, $updated['new_max_bid']);
        $this->assertSame(2, $updated['bid_quantity']);
        $this->assertSame(300.0, $updated['total_payable']); // 150 * 2
    }

    /**
     * Bidder can decrease their max bid but not below starting price.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testUpdateMaxBidCanDecreaseAboveStartingPrice(): void
    {
        $confirmation = $this->integration->processBid([
            'bid' => 100.0,
            'product' => 42,
            'quantity' => 2,
        ], 7);

        $updated = $this->integration->updateMaxBid(
            $confirmation['confirmation_token'],
            7,
            60.0,
            5.0 // starting price
        );

        $this->assertSame('pending_confirmation', $updated['status']);
        $this->assertSame(100.0, $updated['old_max_bid']);
        $this->assertSame(60.0, $updated['new_max_bid']);
        $this->assertSame(120.0, $updated['total_payable']); // 60 * 2
    }

    /**
     * Bidder cannot decrease max bid below starting price.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testUpdateMaxBidCannotDecreaseBelowStartingPrice(): void
    {
        $confirmation = $this->integration->processBid([
            'bid' => 100.0,
            'product' => 42,
            'quantity' => 2,
        ], 7);

        $this->expectException(\InvalidArgumentException::class);
        $this->integration->updateMaxBid(
            $confirmation['confirmation_token'],
            7,
            3.0, // below starting price of 5.0
            5.0 // starting price
        );
    }

    /**
     * Cannot update max bid with wrong user ID.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testUpdateMaxBidWrongUserRejected(): void
    {
        $confirmation = $this->integration->processBid([
            'bid' => 100.0,
            'product' => 42,
            'quantity' => 2,
        ], 7);

        $this->expectException(\LogicException::class);
        $this->integration->updateMaxBid(
            $confirmation['confirmation_token'],
            99,
            150.0,
            5.0
        );
    }

    /**
     * Cannot update max bid with invalid token.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testUpdateMaxBidInvalidTokenRejected(): void
    {
        $this->expectException(\LogicException::class);
        $this->integration->updateMaxBid('invalid-token', 7, 150.0, 5.0);
    }

    /**
     * Cannot update max bid on already-confirmed confirmation.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testUpdateMaxBidOnConfirmedRejected(): void
    {
        $confirmation = $this->integration->processBid([
            'bid' => 100.0,
            'product' => 42,
            'quantity' => 2,
        ], 7);

        $this->integration->confirmBid($confirmation['confirmation_token'], 7);

        $this->expectException(\LogicException::class);
        $this->integration->updateMaxBid(
            $confirmation['confirmation_token'],
            7,
            150.0,
            5.0
        );
    }

    /**
     * Zero new max bid is rejected.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testUpdateMaxBidZeroRejected(): void
    {
        $confirmation = $this->integration->processBid([
            'bid' => 100.0,
            'product' => 42,
            'quantity' => 2,
        ], 7);

        $this->expectException(\InvalidArgumentException::class);
        $this->integration->updateMaxBid(
            $confirmation['confirmation_token'],
            7,
            0.0,
            5.0
        );
    }

    /**
     * register() registers WordPress AJAX hooks.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testRegisterRegistersAjaxHooks(): void
    {
        global $wp_actions;
        $wp_actions = [];

        $this->integration->register();

        $this->assertSame(1, did_action('wp_ajax_ksf_wcact_confirm_bid'));
        $this->assertSame(1, did_action('wp_ajax_nopriv_ksf_wcact_confirm_bid'));
    }

    /**
     * ajaxConfirmBid confirms a bid via WordPress AJAX.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testAjaxConfirmBidConfirmsBid(): void
    {
        global $wp_current_user_id, $wp_json_responses, $wp_json_errors;
        $wp_current_user_id = 7;
        $wp_json_responses = [];
        $wp_json_errors = [];

        $confirmation = $this->integration->processBid([
            'bid' => 100.0,
            'product' => 42,
            'quantity' => 3,
        ], 7);

        $_POST['confirmation_token'] = $confirmation['confirmation_token'];

        $this->integration->ajaxConfirmBid();

        $this->assertCount(1, $wp_json_responses);
        $this->assertSame('confirmed', $wp_json_responses[0]['data']['status']);
        $this->assertCount(0, $wp_json_errors);
    }

    /**
     * ajaxConfirmBid returns error for invalid token.
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function testAjaxConfirmBidInvalidToken(): void
    {
        global $wp_current_user_id, $wp_json_responses, $wp_json_errors;
        $wp_current_user_id = 7;
        $wp_json_responses = [];
        $wp_json_errors = [];

        $_POST['confirmation_token'] = 'invalid-token';

        $this->integration->ajaxConfirmBid();

        $this->assertCount(0, $wp_json_responses);
        $this->assertCount(1, $wp_json_errors);
        $this->assertSame('Invalid confirmation token.', $wp_json_errors[0]['data']['message']);
    }
}
