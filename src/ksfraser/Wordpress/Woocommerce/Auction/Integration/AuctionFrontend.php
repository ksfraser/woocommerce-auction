<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidValidator;
use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository;

/**
 * Frontend auction display and bid form rendering.
 *
 * Replaces YITH_WCACT_Auction_Frontend with PSR-4, dependency-injected class.
 *
 * @requirement FR-005
 * @babok FR-406
 *
 * Class Relationships:
 *   AuctionFrontend --uses--> BidValidator
 *   AuctionFrontend --uses--> BidRepository
 */
final class AuctionFrontend
{
    /** @var BidValidator */
    private $bidValidator;

    /** @var BidRepository */
    private $bidRepository;

    public function __construct(BidValidator $bidValidator, BidRepository $bidRepository)
    {
        $this->bidValidator = $bidValidator;
        $this->bidRepository = $bidRepository;
    }

    /**
     * Get auction data for frontend display.
     *
     * @param int $productId
     * @param \WC_Product|null $product Optional pre-loaded product object (for testing)
     * @return array
     * @babok FR-005
     * @babok FR-406
     * @requirement FR-005
     */
    public function getAuctionData(int $productId, ?\WC_Product $product = null): array
    {
        if ($product === null) {
            $product = wc_get_product($productId);
        }
        if (!$product || !$product->is_type('auction')) {
            return [];
        }

        $currentBid = $product->get_price();
        $maxBid = $this->bidRepository->get_max_bid($productId);

        return [
            'product_id' => $productId,
            'product_name' => $product->get_name(),
            'current_bid' => (float) $currentBid,
            'max_bid' => (float) $maxBid,
            'start_price' => (float) $product->get_meta('_yith_auction_start_price', true),
            'reserve_price' => (float) $product->get_meta('_yith_auction_reserve_price', true),
            'start_date' => $product->get_meta('_yith_auction_start', true),
            'end_date' => $product->get_meta('_yith_auction_to', true),
            'is_active' => $this->isAuctionActive($product),
            'current_user_bid' => $this->getCurrentUserBid($productId),
        ];
    }

    /**
     * Render the bid form HTML.
     *
     * @param int $productId
     * @return string
     * @babok FR-005
     * @babok FR-406
     * @requirement FR-005
     */
    public function renderBidForm(int $productId): string
    {
        $product = wc_get_product($productId);
        if (!$product || !$product->is_type('auction')) {
            return '';
        }

        $currentBid = $product->get_price();
        $nonce = wp_create_nonce('yith_wcact_add_bid');

        ob_start();
        ?>
        <div class="yith-wcact-auction-form">
            <h3><?php _e('Place Your Bid', 'yith-auctions-for-woocommerce'); ?></h3>
            <div class="yith-wcact-current-bid">
                <strong><?php _e('Current Bid:', 'yith-auctions-for-woocommerce'); ?></strong>
                <?php echo wc_price($currentBid); ?>
            </div>
            <form id="yith-wcact-bid-form" method="post">
                <?php wp_nonce_field('yith_wcact_add_bid', 'yith_wcact_add_bid_nonce'); ?>
                <input type="hidden" name="product" value="<?php echo esc_attr($productId); ?>">
                <input type="hidden" name="quantity" value="1">
                <div class="yith-wcact-bid-input">
                    <label for="bid_amount"><?php _e('Your Bid:', 'yith-auctions-for-woocommerce'); ?></label>
                    <input type="number" name="bid" id="bid_amount" step="0.01" min="<?php echo esc_attr($currentBid + 0.01); ?>" required value="<?php echo esc_attr($currentBid + 0.01); ?>">
                </div>
                <button type="submit" class="button button-primary"><?php _e('Place Bid', 'yith-auctions-for-woocommerce'); ?></button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Get current user's bid for a product.
     *
     * @param int $productId
     * @return float
     * @babok FR-005
     * @babok FR-406
     * @requirement FR-005
     */
    public function getCurrentUserBid(int $productId): float
    {
        $userId = get_current_user_id();
        if (!$userId) {
            return 0.0;
        }

        $bid = $this->bidRepository->get_last_bid_user($userId, $productId);
        return $bid ? (float) $bid : 0.0;
    }

    /**
     * Check if auction is currently active.
     *
     * @param \WC_Product $product
     * @return bool
     * @babok FR-005
     * @babok FR-406
     * @requirement FR-005
     */
    public function isAuctionActive(\WC_Product $product): bool
    {
        $startTime = $product->get_meta('_yith_auction_start', true);
        $endTime = $product->get_meta('_yith_auction_to', true);

        $now = current_time('mysql');

        if ($startTime && strtotime($startTime) > strtotime($now)) {
            return false;
        }

        if ($endTime && strtotime($endTime) < strtotime($now)) {
            return false;
        }

        return true;
    }
}
