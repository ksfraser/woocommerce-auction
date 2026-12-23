<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidValidator;
use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidIncrementRangeRepository;
use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository;

/**
 * Admin auction management - product metabox, settings, and admin UI.
 *
 * Replaces legacy YITH_Auction_Admin with a PSR-4, dependency-injected class.
 *
 * @requirement FR-002
 * @babok FR-406
 */
final class AuctionAdmin
{
    /** @var BidValidator */
    private $bidValidator;

    /** @var BidRepository */
    private $bidRepository;

    /** @var BidIncrementRangeRepository */
    private $incrementRepository;

    public function __construct(
        BidValidator $bidValidator,
        BidRepository $bidRepository,
        BidIncrementRangeRepository $incrementRepository = null
    ) {
        $this->bidValidator = $bidValidator;
        $this->bidRepository = $bidRepository;
        $this->incrementRepository = $incrementRepository ?: new BidIncrementRangeRepository();
    }

    public function register(): void
    {
        add_action('admin_menu', array($this, 'addAdminMenu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueueAssets'));
        add_action('woocommerce_process_product_meta_auction', array($this, 'saveAuctionData'));
        add_filter('manage_product_posts_columns', array($this, 'productColumns'));
        add_action('manage_product_posts_custom_column', array($this, 'renderProductColumns'), 10, 2);
        add_filter('woocommerce_free_price_html', array($this, 'changeFreePriceProduct'), 10, 2);
        add_action('woocommerce_admin_field_ksf_wcact_bid_increment_ranges', array($this, 'renderBidIncrementRangesField'));
        add_action('woocommerce_update_options_ksf_wcact_panel_product_auction', array($this, 'saveGlobalBidIncrementRanges'));
        add_action('wp_ajax_ksf_wcact_copy_global_increments', array($this, 'ajaxCopyGlobalIncrements'));
        add_action('wp_ajax_yith_wcact_copy_global_increments', array($this, 'ajaxCopyGlobalIncrements'));
    }

    public function addAdminMenu(): void
    {
        add_menu_page(
            __('Auctions', 'yith-auctions-for-woocommerce'),
            __('Auctions', 'yith-auctions-for-woocommerce'),
            'manage_options',
            'ksf-wcact-auctions',
            array($this, 'renderAdminPage'),
            'dashicons-tag',
            55
        );
    }

    public function enqueueAssets(): void
    {
        wp_enqueue_style(
            'ksf-auction-admin',
            $this->getPluginUrl() . '/assets/css/admin.css',
            array(),
            KSF_WCACT_VERSION
        );

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if ($screen && 'product' === $screen->id) {
            wp_enqueue_script(
                'ksf-auction-admin-js',
                $this->getPluginUrl() . '/assets/js/admin.js',
                array('jquery'),
                KSF_WCACT_VERSION,
                true
            );
            wp_localize_script('ksf-auction-admin-js', 'object', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('ksf_wcact_admin'),
            ));
        }

        do_action('ksf_wcact_enqueue_admin_scripts');
    }

    public function renderAdminPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'yith-auctions-for-woocommerce'));
        }

        echo '<div class="wrap"><h1>' . esc_html__('Auctions', 'yith-auctions-for-woocommerce') . '</h1>';
        echo '<p>' . esc_html__('Manage your auction products and settings.', 'yith-auctions-for-woocommerce') . '</p></div>';
    }

    public function addProductFields(): void
    {
        woocommerce_wp_text_input(array(
            'id'          => '_yith_auction_start_price',
            'label'       => __('Starting Price', 'yith-auctions-for-woocommerce'),
            'placeholder' => '0.00',
            'desc_tip'    => 'yes',
            'description' => __('The starting bid price for the auction.', 'yith-auctions-for-woocommerce'),
            'type'        => 'number',
            'step'        => '0.01',
            'min'         => '0',
        ));

        woocommerce_wp_text_input(array(
            'id'          => '_yith_auction_reserve_price',
            'label'       => __('Reserve Price', 'yith-auctions-for-woocommerce'),
            'placeholder' => '0.00',
            'desc_tip'    => 'yes',
            'description' => __('Minimum price required for the auction to be valid. Leave empty for no reserve.', 'yith-auctions-for-woocommerce'),
            'type'        => 'number',
            'step'        => '0.01',
            'min'         => '0',
        ));
    }

    /**
     * Save all auction product meta fields.
     *
     * @param int $productId The product ID.
     * @return void
     * @requirement FR-002
     * @babok FR-002
     */
    public function saveAuctionData(int $productId): void
    {
        $productType = empty($_POST['product-type']) ? '' : sanitize_title(wp_unslash($_POST['product-type']));
        if ('auction' !== $productType && !isset($_POST['_yith_auction_start_price'])) {
            return;
        }

        if (isset($_POST['_yith_auction_for'])) {
            $date = sanitize_text_field(wp_unslash($_POST['_yith_auction_for']));
            $gmt = get_gmt_from_date($date);
            update_post_meta($productId, '_yith_auction_for', strtotime($gmt));
        }
        if (isset($_POST['_yith_auction_to'])) {
            $date = sanitize_text_field(wp_unslash($_POST['_yith_auction_to']));
            $gmt = get_gmt_from_date($date);
            update_post_meta($productId, '_yith_auction_to', strtotime($gmt));
        }

        $floatFields = array(
            '_yith_auction_start_price'           => 0.0,
            '_yith_auction_reserve_price'         => 0.0,
            '_yith_auction_fixed_increment'       => 1.0,
            '_yith_auction_percentage_increment'  => 10.0,
            '_yith_auction_dutch_decrement'       => 1.0,
        );
        foreach ($floatFields as $key => $default) {
            if (isset($_POST[$key])) {
                update_post_meta($productId, $key, max(0.0, (float) wp_unslash($_POST[$key])));
            }
        }

        if (isset($_POST['_yith_auction_type'])) {
            $type = sanitize_key(wp_unslash($_POST['_yith_auction_type']));
            update_post_meta($productId, '_yith_auction_type', in_array($type, array('english', 'dutch'), true) ? $type : 'english');
        }
        if (isset($_POST['_yith_auction_increment_strategy'])) {
            $strategy = sanitize_key(wp_unslash($_POST['_yith_auction_increment_strategy']));
            update_post_meta($productId, '_yith_auction_increment_strategy', in_array($strategy, array('banded', 'fixed', 'percentage'), true) ? $strategy : 'banded');
        }
        if (isset($_POST['_yith_auction_quantity'])) {
            update_post_meta($productId, '_yith_auction_quantity', max(1, absint($_POST['_yith_auction_quantity'])));
        }
        if (isset($_POST['_yith_auction_dutch_interval'])) {
            update_post_meta($productId, '_yith_auction_dutch_interval', max(1, absint($_POST['_yith_auction_dutch_interval'])));
        }

        $useGlobal = isset($_POST['_yith_auction_bid_increment_use_global']) ? 'yes' : 'no';
        $this->incrementRepository->setProductUsesGlobal($productId, 'yes' === $useGlobal);

        if ('no' === $useGlobal && isset($_POST['_yith_bid_increment_from_price'])) {
            $fromPrices = array_map('floatval', (array) wp_unslash($_POST['_yith_bid_increment_from_price']));
            $amounts = isset($_POST['_yith_bid_increment_amount'])
                ? array_map('floatval', (array) wp_unslash($_POST['_yith_bid_increment_amount']))
                : array();
            $ranges = array();
            foreach ($fromPrices as $i => $fromPrice) {
                $ranges[] = array(
                    'from_price' => $fromPrice,
                    'increment'  => isset($amounts[$i]) ? $amounts[$i] : 1.0,
                );
            }
            $this->incrementRepository->saveRanges($productId, $ranges);
        }

        $product = wc_get_product($productId);
        if ($product) {
            if (method_exists($product, 'set_manage_stock')) {
                $product->set_manage_stock(true);
            }
            if (method_exists($product, 'set_stock_quantity')) {
                $product->set_stock_quantity(1);
            }
            if (method_exists($product, 'get_current_bid')) {
                $product->set_price($product->get_current_bid());
            }
            $product->save();
        }
    }

    public function productColumns(array $columns): array
    {
        $columns['ksf_auction_start_date'] = __('Auction Start', 'yith-auctions-for-woocommerce');
        $columns['ksf_auction_end_date'] = __('Auction End', 'yith-auctions-for-woocommerce');
        $columns['ksf_auction_status'] = __('Auction Status', 'yith-auctions-for-woocommerce');

        return $columns;
    }

    public function renderProductColumns(string $column, int $productId): void
    {
        $product = wc_get_product($productId);
        if (!$product || 'auction' !== $product->get_type()) {
            return;
        }

        switch ($column) {
            case 'ksf_auction_start_date':
                $start = get_post_meta($productId, '_yith_auction_for', true);
                if ($start) {
                    echo esc_html(date(wc_date_format() . ' ' . wc_time_format(), (int) $start));
                }
                break;
            case 'ksf_auction_end_date':
                $end = get_post_meta($productId, '_yith_auction_to', true);
                if ($end) {
                    echo esc_html(date(wc_date_format() . ' ' . wc_time_format(), (int) $end));
                }
                break;
            case 'ksf_auction_status':
                $status = method_exists($product, 'get_auction_status') ? $product->get_auction_status() : '';
                echo '<span class="ksf-wcact-auction-status ksf-auction-' . esc_attr($status) . '">' . esc_html($status) . '</span>';
                do_action('ksf_wcact_render_product_columns_auction_status', $column, $status, $product);
                break;
        }
    }

    public function changeFreePriceProduct($price, $product)
    {
        if ($product && 'auction' === $product->get_type()) {
            $price = wc_price(0);
        }

        return $price;
    }

    public function renderBidIncrementRangesField(array $value): void
    {
        $ranges = $this->incrementRepository->getRanges(0);
        echo '<tr valign="top"><th scope="row" class="titledesc"><label for="' . esc_attr($value['id']) . '">' . esc_html($value['title']) . '</label></th><td class="forminp">';
        echo '<table class="widefat ksf-wcact-bid-increment-table" id="ksf-wcact-global-bid-increments"><thead><tr><th>'
            . esc_html__('From Price', 'yith-auctions-for-woocommerce') . '</th><th>'
            . esc_html__('Increment', 'yith-auctions-for-woocommerce') . '</th><th>&nbsp;</th></tr></thead><tbody>';

        if (empty($ranges)) {
            $ranges = array((object) array('from_price' => '0.00', 'increment' => '1.00'));
        }
        foreach ($ranges as $range) {
            echo '<tr><td><input type="number" step="0.01" min="0" name="_yith_global_bid_increment_from_price[]" value="' . esc_attr($range->from_price) . '" /></td>';
            echo '<td><input type="number" step="0.01" min="0.01" name="_yith_global_bid_increment_amount[]" value="' . esc_attr($range->increment) . '" /></td>';
            echo '<td><button type="button" class="button ksf-wcact-remove-row">' . esc_html__('Remove', 'yith-auctions-for-woocommerce') . '</button></td></tr>';
        }
        echo '</tbody><tfoot><tr><td colspan="3"><button type="button" class="button button-primary ksf-wcact-add-row">'
            . esc_html__('Add Range', 'yith-auctions-for-woocommerce') . '</button></td></tr></tfoot></table></td></tr>';
    }

    public function saveGlobalBidIncrementRanges(): void
    {
        if (!isset($_POST['_yith_global_bid_increment_from_price']) || !current_user_can('manage_options')) {
            return;
        }

        $fromPrices = array_map('floatval', (array) wp_unslash($_POST['_yith_global_bid_increment_from_price']));
        $amounts = isset($_POST['_yith_global_bid_increment_amount'])
            ? array_map('floatval', (array) wp_unslash($_POST['_yith_global_bid_increment_amount']))
            : array();
        $ranges = array();
        foreach ($fromPrices as $i => $fromPrice) {
            $ranges[] = array(
                'from_price' => $fromPrice,
                'increment'  => isset($amounts[$i]) ? $amounts[$i] : 1.0,
            );
        }
        $this->incrementRepository->saveRanges(0, $ranges);
    }

    public function ajaxCopyGlobalIncrements(): void
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $productId = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        if ($productId <= 0) {
            wp_send_json_error('Invalid product ID');
        }

        $this->incrementRepository->copyGlobalToProduct($productId);
        $this->incrementRepository->setProductUsesGlobal($productId, false);
        wp_send_json_success($this->incrementRepository->getRanges($productId));
    }

    private function getPluginUrl(): string
    {
        return defined('KSF_WCACT_URL') ? KSF_WCACT_URL : plugin_dir_url(KSF_WCACT_FILE);
    }
}
