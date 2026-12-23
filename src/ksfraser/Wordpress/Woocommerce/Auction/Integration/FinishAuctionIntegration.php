<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository;

/**
 * Handles winning-bid checkout and paid order marking.
 *
 * Replaces legacy YITH_Auction_Finish_Auction.
 *
 * @requirement FR-007
 * @babok FR-007
 */
final class FinishAuctionIntegration
{
    /** @var BidRepository */
    private $bidRepository;

    public function __construct(BidRepository $bidRepository = null)
    {
        $this->bidRepository = $bidRepository ?: new BidRepository();
    }

    public function register(): void
    {
        add_action('wp_loaded', array($this, 'payWonAuction'), 90);
        add_action('woocommerce_order_status_completed', array($this, 'disablePayNowButton'));
        add_action('woocommerce_order_status_processing', array($this, 'disablePayNowButton'));
    }

    public function payWonAuction(): void
    {
        $rawId = $_REQUEST['ksf-wcact-pay-won-auction'] ?? $_REQUEST['yith-wcact-pay-won-auction'] ?? '';
        if (empty($rawId) || !is_numeric($rawId)) {
            return;
        }

        $productId = absint($rawId);

        if (!is_user_logged_in()) {
            $url = add_query_arg('redirect_after_login', get_permalink($productId), wc_get_page_permalink('myaccount'));
            wp_safe_redirect($url);
            exit;
        }

        $maxBid = $this->bidRepository->getMaxBidRow($productId);
        $product = wc_get_product($productId);
        $currentUserId = get_current_user_id();

        if ($maxBid && $product && (int) $maxBid->user_id === (int) $currentUserId && $product->is_closed() && $product->is_reserve_met()) {
            WC()->cart->empty_cart();
            WC()->cart->add_to_cart($productId, 1, 0, array(), array(
                'ksf_auction_data' => array('won-auction' => true),
            ));
            wp_safe_redirect(wc_get_checkout_url());
            exit;
        }

        if ($product && $product->is_closed()) {
            wc_add_notice(__('You cannot buy this product', 'yith-auctions-for-woocommerce'), 'error');
        }
    }

    public function disablePayNowButton(int $orderId): void
    {
        $order = wc_get_order($orderId);
        if (!$order) {
            return;
        }

        foreach ($order->get_items() as $item) {
            $product = method_exists($order, 'get_product_from_item') ? $order->get_product_from_item($item) : $item->get_product();
            if ($product && $product->get_id()) {
                update_post_meta($product->get_id(), '_yith_auction_paid_order', 1);
            }
        }
    }
}
