<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidValidator;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidIncrementRule;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidIncrementCalculator;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\ReservePriceValidator;
use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository;

/**
 * Handles AJAX bid placement for auction products.
 *
 * Replaces YITH_WCACT_Auction_Ajax with PSR-4, dependency-injected class.
 *
 * @requirement FR-003
 * @babok FR-406
 *
 * Class Relationships:
 *   AuctionAjaxHandler --uses--> BidValidator
 *   AuctionDependencies --uses--> BidIncrementRule
 *   DutchAuctionEngine --uses--> AuctionDependencies
 */
final class AuctionAjaxHandler
{
    /** @var BidValidator */
    private $bidValidator;

    /** @var BidIncrementRule|null */
    private $bidIncrementRule;

    /** @var BidIncrementCalculator */
    private $bidIncrementCalculator;

    /** @var ReservePriceValidator */
    private $reservePriceValidator;

    /** @var BidRepository */
    private $bidRepository;

    /**
     * @param BidValidator $bidValidator
     * @param BidRepository $bidRepository
     * @param BidIncrementRule|null $bidIncrementRule
     * @param BidIncrementCalculator|null $bidIncrementCalculator
     * @param ReservePriceValidator|null $reservePriceValidator
     * @babok FR-406
     * @requirement FR-003
     */
    public function __construct(
        BidValidator $bidValidator,
        BidRepository $bidRepository,
        BidIncrementRule $bidIncrementRule = null,
        BidIncrementCalculator $bidIncrementCalculator = null,
        ReservePriceValidator $reservePriceValidator = null
    ) {
        $this->bidValidator = $bidValidator;
        $this->bidRepository = $bidRepository;
        $this->bidIncrementRule = $bidIncrementRule;
        $this->bidIncrementCalculator = $bidIncrementCalculator;
        $this->reservePriceValidator = $reservePriceValidator;
    }

    /**
     * Handle AJAX bid placement request.
     *
     * @return void
     * @babok FR-406
     * @requirement FR-003
     */
    public function handleAddBid(): void
    {
        // Check WordPress nonce
        check_ajax_referer('yith_wcact_add_bid', 'security');

        $userId = (int) get_current_user_id();

        if (!$userId) {
            wp_send_json_error(['message' => 'You must be logged in to place a bid.']);
            wp_die();
        }

        // Get and sanitize input
        $bidAmount = (float) sanitize_text_field($_POST['bid'] ?? '0');
        $productId = (int) sanitize_text_field($_POST['product'] ?? '0');
        $quantity = (int) (sanitize_text_field($_POST['quantity'] ?? '1') ?? 1);

        // Validate product
        $product = wc_get_product($productId);
        if (!$product || !$product->is_type('auction')) {
            wp_send_json_error(['message' => 'Invalid auction product.']);
            wp_die();
        }

        // Validate bid against current price
        if (!$this->bidValidator->isValid($bidAmount, (float) $product->get_price())) {
            wp_send_json_error([
                'message' => 'Your bid must be higher than the current price.',
                'current_price' => $product->get_price(),
            ]);
            wp_die();
        }

        // Validate bid increment rules if configured
        if ($this->bidIncrementRule !== null && !$this->bidIncrementRule->isValidNextBid((float) $product->get_price(), $bidAmount)) {
            wp_send_json_error([
                'message' => 'Bid does not meet increment rules.',
                'current_price' => $product->get_price(),
            ]);
            wp_die();
        }

        // Check reserve price if configured
        if ($this->reservePriceValidator !== null && !$this->reservePriceValidator->is_reserve_met($bidAmount)) {
            wp_send_json_error([
                'message' => 'Bid does not meet reserve price.',
                'reserve_price' => $this->reservePriceValidator->reservePrice(),
            ]);
            wp_die();
        }

        // Persist bid
        try {
            $bidId = $this->bidRepository->addBid(
                $userId,
                $productId,
                $bidAmount,
                current_time('mysql')
            );

            // Update product price
            $product->set_price($bidAmount);
            $product->save();

            wp_send_json_success([
                'success' => true,
                'bid_id' => $bidId,
                'bid' => $bidAmount,
                'product_id' => $productId,
                'current_price' => $product->get_price(),
                'message' => 'Bid placed successfully.',
            ]);
        } catch (\Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }

        wp_die();
    }
}
