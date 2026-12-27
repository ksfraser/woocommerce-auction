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
        $nonce = wp_create_nonce('ksf_wcact_add_bid');

        ob_start();
        ?>
        <div class="ksf-wcact-auction-form">
            <h3><?php _e('Place Your Bid', 'yith-auctions-for-woocommerce'); ?></h3>
            <div class="ksf-wcact-current-bid">
                <strong><?php _e('Current Bid:', 'yith-auctions-for-woocommerce'); ?></strong>
                <?php echo wc_price($currentBid); ?>
            </div>
            <form id="ksf-wcact-bid-form" method="post">
                <?php wp_nonce_field('ksf_wcact_add_bid', 'ksf_wcact_add_bid_nonce'); ?>
                <input type="hidden" name="product" value="<?php echo esc_attr($productId); ?>">
                <input type="hidden" name="quantity" value="1">
                <div class="ksf-wcact-bid-input">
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
    /**
     * Register frontend WordPress/WooCommerce hooks.
     *
     * @return void
     * @requirement FR-005
     * @babok FR-005
     */
    public function register(): void
    {
        add_action('woocommerce_auction_add_to_cart', array($this, 'printAddToCartTemplate'));
        add_action('wp_enqueue_scripts', array($this, 'enqueueScripts'));
        add_filter('woocommerce_product_tabs', array($this, 'createBidTab'), 999);

        add_action('woocommerce_after_shop_loop_item', array($this, 'auctionEndStart'), 8);
        add_filter('woocommerce_product_add_to_cart_text', array($this, 'changeButtonAuctionShop'), 10, 2);
        add_filter('woocommerce_get_price_html', array($this, 'changeProductPriceDisplay'), 10, 2);
        add_filter('woocommerce_empty_price_html', array($this, 'setEmptyProductPrice'), 10, 2);
        add_filter('woocommerce_free_price_html', array($this, 'setEmptyProductPrice'), 10, 2);

        add_action('woocommerce_before_shop_loop_item_title', array($this, 'auctionBadgeShop'), 10);

        $imageHook = (defined('WC_VERSION') && version_compare(WC_VERSION, '2.7.0', '>='))
            ? 'woocommerce_single_product_image_thumbnail_html'
            : 'woocommerce_single_product_image_html';
        add_filter($imageHook, array($this, 'addBadgeSingleProduct'));

        add_action('woocommerce_login_form_end', array($this, 'addRedirectAfterLogin'));
        add_action('ksf_wcact_auction_before_set_bid', array($this, 'addAuctionTimeleft'));
        add_action('ksf_wcact_auction_end', array($this, 'auctionEnd'));
    }

    public function enqueueScripts(): void
    {
        wp_register_style('ksf-wcact-frontend-css', KSF_WCACT_ASSETS_URL . 'css/frontend.css');
        wp_register_script(
            'ksf-wcact-frontend-js',
            KSF_WCACT_ASSETS_URL . 'js/frontend.js',
            array('jquery', 'jquery-ui-datepicker'),
            KSF_WCACT_VERSION,
            true
        );
        wp_localize_script('ksf-wcact-frontend-js', 'object', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('ksf_wcact_add_bid'),
        ));

        if (apply_filters('ksf_wcact_load_script_everywhere', false) || (function_exists('is_shop') && is_shop()) || (function_exists('is_archive') && is_archive())) {
            wp_enqueue_style('ksf-wcact-frontend-css');
            wp_enqueue_script(
                'ksf_wcact_frontend_shop',
                KSF_WCACT_ASSETS_URL . 'js/frontend_shop.js',
                array('jquery', 'jquery-ui-sortable'),
                KSF_WCACT_VERSION,
                true
            );
            wp_localize_script('ksf_wcact_frontend_shop', 'object', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('ksf_wcact_add_bid'),
            ));
        }

        if (function_exists('is_product') && is_product()) {
            wp_enqueue_style('ksf-wcact-frontend-css');
            wp_enqueue_script('ksf-wcact-frontend-js');

            global $product;
            if ($product && method_exists($product, 'is_sealed') && $product->is_sealed()) {
                wp_register_script(
                    'ksf-wcact-sealed-bid-js',
                    KSF_WCACT_ASSETS_URL . 'js/sealed-bid.js',
                    array('jquery'),
                    KSF_WCACT_VERSION,
                    true
                );
                wp_localize_script('ksf-wcact-sealed-bid-js', 'ksfSealedBid', array(
                    'ajaxurl'   => admin_url('admin-ajax.php'),
                    'nonce'     => wp_create_nonce('yith_wcact_sealed_bid'),
                    'masterKey' => defined('WCACT_SEALED_BID_ENCRYPTION_KEY') ? WCACT_SEALED_BID_ENCRYPTION_KEY : '',
                ));
                wp_enqueue_script('ksf-wcact-sealed-bid-js');
            }
        }

        do_action('ksf_wcact_enqueue_frontend_scripts');
    }

    public function printAddToCartTemplate(): void
    {
        global $product;

        if ($product && method_exists($product, 'is_sealed') && $product->is_sealed()) {
            wc_get_template('single-product/add-to-cart/auction-sealed.php', array(), '', KSF_WCACT_TEMPLATE_PATH . 'woocommerce/');
            return;
        }

        wc_get_template('single-product/add-to-cart/auction.php', array(), '', KSF_WCACT_TEMPLATE_PATH . 'woocommerce/');
    }

    public function createBidTab(array $tabs): array
    {
        global $product;
        if ($product && 'auction' === $product->get_type()) {
            $tabs['ksf_bids'] = array(
                'title'    => __('Bids', 'yith-auctions-for-woocommerce'),
                'priority' => 1,
                'callback' => array($this, 'bidsContent'),
            );
        }

        return $tabs;
    }

    public function bidsContent(): void
    {
        global $product;
        wc_get_template('list-bids.php', array('product' => $product), '', KSF_WCACT_TEMPLATE_PATH . 'frontend/');
    }

    public function auctionEndStart(): void
    {
        global $product;
        if (!$product || 'auction' !== $product->get_type()) {
            return;
        }

        $auctionStart = $product->get_meta('_yith_auction_for', true);
        $auctionEnd = $product->get_meta('_yith_auction_to', true);
        $now = strtotime('now');

        if ($auctionStart && $now < (int) $auctionStart) {
            echo '<div id="auction_end_start">';
            echo esc_html__('Auction start:', 'yith-auctions-for-woocommerce');
            echo '<p class="date_auction" data-ksf-product="' . esc_attr($product->get_id()) . '">' . esc_html($auctionStart) . '</p>';
            echo '</div>';
        } elseif (!empty($auctionEnd) && method_exists($product, 'is_closed') && !$product->is_closed()) {
            echo '<div id="auction_end_start">';
            echo esc_html__('Auction end:', 'yith-auctions-for-woocommerce');
            echo '<p class="date_auction" data-ksf-product="' . esc_attr($product->get_id()) . '">' . esc_html($auctionEnd) . '</p>';
            echo '</div>';
        }
    }

    public function changeButtonAuctionShop($text, $product)
    {
        if ($product && 'auction' === $product->get_type() && method_exists($product, 'is_closed') && !$product->is_closed()) {
            return __('Bid now', 'yith-auctions-for-woocommerce');
        }

        return $text;
    }

    public function changeProductPriceDisplay($price, $product)
    {
        if ((function_exists('is_shop') && is_shop()) || (function_exists('is_product') && is_product())) {
            if ($product && 'auction' === $product->get_type()) {
                $priceHtml = method_exists($product, 'is_start') && $product->is_start()
                    ? sprintf(__('Current bid: %s', 'yith-auctions-for-woocommerce'), $price)
                    : '';
                $price = apply_filters('ksf_wcact_auction_price_html', $priceHtml, $product, $price);
            }
        }

        return $price;
    }

    public function setEmptyProductPrice($price, $product)
    {
        if ($product && 'auction' === $product->get_type()) {
            $price = wc_price(0);
        }

        return $price;
    }

    public function auctionBadgeShop(): void
    {
        global $product;
        if ($product && 'auction' === $product->get_type()) {
            echo '<span class="ksf-wcact-auction-badge"><img src="' . esc_url(KSF_WCACT_ASSETS_URL . 'images/badge.png') . '"></span>';
        }
    }

    public function addBadgeSingleProduct($output)
    {
        global $product;
        if ($product && 'auction' === $product->get_type()) {
            $output .= '<span class="ksf-wcact-auction-badge"><img src="' . esc_url(KSF_WCACT_ASSETS_URL . 'images/badge.png') . '"></span>';
        }

        return $output;
    }

    public function addRedirectAfterLogin(): void
    {
        if (!empty($_GET['redirect_after_login'])) {
            echo '<input type="hidden" name="redirect" value="' . esc_url(wp_sanitize_redirect(wp_unslash($_GET['redirect_after_login']))) . '"/>';
        }
    }

    public function addAuctionTimeleft($product): void
    {
        wc_get_template('auction-timeleft.php', array('product' => $product), '', KSF_WCACT_TEMPLATE_PATH . 'frontend/');
    }

    public function auctionEnd($product): void
    {
        $maxBid = $this->bidRepository->getMaxBidRow($product->get_id());

        if (method_exists($product, 'is_reserve_met') && !$product->is_reserve_met()) {
            echo '<div id="ksf-wcact-reserve-not-met" class="ksf-wcact-auction-notice"><h2>'
                . esc_html__('The reserve price was not met. This auction has ended without a winner.', 'yith-auctions-for-woocommerce')
                . '</h2></div>';
            return;
        }

        $currentUser = wp_get_current_user();
        if ($maxBid && isset($maxBid->user_id) && (int) $currentUser->ID === (int) $maxBid->user_id) {
            echo '<div id="Congratulations"><h2>'
                . esc_html__('Congratulations, you won this auction', 'yith-auctions-for-woocommerce')
                . '</h2></div>';
            echo '<form class="cart" method="get" enctype="multipart/form-data">';
            echo '<input type="hidden" name="ksf-wcact-pay-won-auction" value="' . esc_attr($product->get_id()) . '"/>';
            if (method_exists($product, 'is_paid') && !$product->is_paid() && 'yes' === get_option('yith_wcact_settings_tab_auction_show_button_pay_now')) {
                echo '<button type="submit" class="auction_add_to_cart_button button alt" id="ksf-wcact-auction-won-auction">'
                    . esc_html__('Pay now', 'yith-auctions-for-woocommerce') . '</button>';
            }
            echo '</form>';
        }
    }

}
