<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidValidator;
use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository;

/**
 * Handles AJAX bid placement for English/Dutch auction products.
 *
 * Replaces legacy YITH_WCACT_Auction_Ajax with a PSR-4 implementation.
 *
 * @requirement FR-003
 * @babok FR-003
 */
final class AuctionAjaxHandler
{
    /** @var BidValidator */
    private $bidValidator;

    /** @var BidRepository */
    private $bidRepository;

    public function __construct(BidValidator $bidValidator = null, BidRepository $bidRepository = null)
    {
        $this->bidValidator = $bidValidator ?: new BidValidator();
        $this->bidRepository = $bidRepository ?: new BidRepository();
    }

    public function register(): void
    {
        add_action('wp_ajax_ksf_wcact_add_bid', array($this, 'handleAddBid'));
        add_action('wp_ajax_yith_wcact_add_bid', array($this, 'handleAddBid'));
        add_action('wp_ajax_nopriv_ksf_wcact_add_bid', array($this, 'redirectToMyAccount'));
        add_action('wp_ajax_nopriv_yith_wcact_add_bid', array($this, 'redirectToMyAccount'));
    }

    /**
     * Handle an auction bid request.
     *
     * @return void
     * @requirement FR-003
     * @babok FR-003
     */
    public function handleAddBid(): void
    {
        $userId = (int) get_current_user_id();
        if (!apply_filters('ksf_wcact_user_can_make_bid', (bool) $userId, $userId) || !$userId) {
            wp_send_json(array('bid_accepted' => false, 'message' => __('You must be logged in to place a bid.', 'yith-auctions-for-woocommerce')));
            return;
        }

        if (!isset($_POST['bid'], $_POST['product'])) {
            wp_send_json(array('bid_accepted' => false, 'message' => __('Invalid bid request.', 'yith-auctions-for-woocommerce')));
            return;
        }

        check_ajax_referer('ksf_wcact_add_bid', 'security', false);

        $bid = (float) sanitize_text_field(wp_unslash($_POST['bid']));
        $productId = absint(apply_filters('ksf_wcact_auction_product_id', absint($_POST['product'])));
        $quantity = isset($_POST['quantity']) ? max(1, absint($_POST['quantity'])) : 1;
        $maxBid = isset($_POST['max_bid']) && '' !== $_POST['max_bid']
            ? (float) sanitize_text_field(wp_unslash($_POST['max_bid']))
            : $bid;
        $date = current_time('mysql');
        $product = wc_get_product($productId);

        $response = array(
            'user_id'      => $userId,
            'product_id'   => $productId,
            'bid'          => $bid,
            'max_bid'      => $maxBid,
            'quantity'     => $quantity,
            'date'         => $date,
            'url'          => get_permalink($productId),
            'bid_accepted' => false,
        );

        if (!$product || !$product->is_type('auction')) {
            $response['message'] = __('Invalid auction product.', 'yith-auctions-for-woocommerce');
            wp_send_json($response);
            return;
        }

        $minimumBid = method_exists($product, 'get_minimum_bid') ? (float) $product->get_minimum_bid() : (float) $product->get_price();
        $increment = method_exists($product, 'get_bid_increment') ? (float) $product->get_bid_increment() : 1.0;
        $maxQty = method_exists($product, 'get_quantity') ? (int) $product->get_quantity() : 1;
        $auctionType = method_exists($product, 'get_auction_type') ? $product->get_auction_type() : 'english';

        $response['minimum_bid'] = $minimumBid;
        $response['increment'] = $increment;
        $response['auction_type'] = $auctionType;

        if ($quantity > $maxQty) {
            $response['message'] = sprintf(__('Quantity cannot exceed %d.', 'yith-auctions-for-woocommerce'), $maxQty);
            wp_send_json($response);
            return;
        }

        if ('dutch' === $auctionType) {
            $currentDutch = (float) $product->get_current_dutch_price();
            $floor = (float) $product->get_dutch_floor_price();
            $response['current_price'] = $currentDutch;
            $response['floor_price'] = $floor;

            if ($maxBid >= $currentDutch && $currentDutch >= $floor) {
                $this->bidRepository->add_bid($userId, $productId, (string) $currentDutch, $date, $quantity, (string) $maxBid);
                $response['bid_accepted'] = true;
                $response['bid'] = $currentDutch;
                $response['winning_price'] = $currentDutch;
                $product->set_price($currentDutch);
                $product->save();
                update_post_meta($productId, '_yith_auction_closed_buy_now', 1);
                do_action('ksf_wcact_dutch_auction_won', $productId, $userId, $currentDutch, $maxBid, $quantity);
            } else {
                $response['message'] = __('Max bid must meet the current Dutch price.', 'yith-auctions-for-woocommerce');
            }

            wp_send_json($response);
            return;
        }

        if ($maxBid < $bid) {
            $maxBid = $bid;
        }

        $existing = $this->bidRepository->getMaxBidRow($productId);
        $currentHighest = $existing ? (float) $existing->bid : 0.0;
        $minNext = $existing ? $currentHighest + $increment : $minimumBid;
        $rivalProxy = $this->bidRepository->getHighestProxyMax($productId, $userId);

        if ($rivalProxy && (int) $rivalProxy->user_id !== $userId && (float) $rivalProxy->max_bid >= $minNext) {
            $autoBid = min(max($bid, $minNext), (float) $rivalProxy->max_bid);
            if ($autoBid >= $minNext) {
                $this->bidRepository->add_bid($userId, $productId, (string) $autoBid, $date, $quantity, (string) $maxBid);
                $response['bid_accepted'] = true;
                $response['bid'] = $autoBid;
                $response['proxy_outbid'] = true;
            } else {
                $response['message'] = sprintf(__('Outbid. Your max bid must be at least %s.', 'yith-auctions-for-woocommerce'), wc_price($minNext));
            }
        } elseif ($bid >= $minNext) {
            $this->bidRepository->add_bid($userId, $productId, (string) $bid, $date, $quantity, (string) $maxBid);
            $response['bid_accepted'] = true;
        } elseif ($maxBid >= $minNext) {
            $this->bidRepository->add_bid($userId, $productId, (string) $minNext, $date, $quantity, (string) $maxBid);
            $response['bid_accepted'] = true;
            $response['bid'] = $minNext;
        } else {
            $response['message'] = sprintf(__('Bid must be at least %s.', 'yith-auctions-for-woocommerce'), wc_price($minNext));
        }

        if ($response['bid_accepted']) {
            $currentBid = method_exists($product, 'get_current_bid') ? (float) $product->get_current_bid() : (float) $response['bid'];
            $product->set_price($currentBid);
            $product->save();
        }

        wp_send_json($response);
    }

    public function redirectToMyAccount(): void
    {
        wp_safe_redirect(wc_get_page_permalink('myaccount'));
        exit;
    }
}
