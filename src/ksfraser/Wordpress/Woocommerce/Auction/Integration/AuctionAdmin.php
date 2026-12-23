<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidValidator;
use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository;

/**
 * Admin auction management - product metabox, settings, and admin UI.
 *
 * Replaces YITH_WCACT_Auction_Admin with PSR-4, dependency-injected class.
 *
 * @requirement FR-002
 * @babok FR-406
 *
 * Class Relationships:
 *   AuctionAdmin --uses--> BidValidator
 *   AuctionAdmin --uses--> BidRepository
 */
final class AuctionAdmin
{
    /** @var BidValidator */
    private $bidValidator;

    /** @var BidRepository */
    private $bidRepository;

    /**
     * @param BidValidator $bidValidator
     * @param BidRepository $bidRepository
     * @babok FR-406
     * @requirement FR-002
     */
    public function __construct(BidValidator $bidValidator, BidRepository $bidRepository)
    {
        $this->bidValidator = $bidValidator;
        $this->bidRepository = $bidRepository;
    }

    /**
     * Register admin hooks.
     *
     * @return void
     * @babok FR-406
     * @requirement FR-002
     */
    public function register(): void
    {
        add_action('admin_menu', [$this, 'addAdminMenu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        add_action('woocommerce_product_options_general_product_data', [$this, 'addProductFields']);
        add_action('woocommerce_process_product_meta_auction', [$this, 'saveAuctionData']);
    }

    /**
     * Add admin menu page for auction settings.
     *
     * @return void
     * @babok FR-406
     * @requirement FR-002
     */
    public function addAdminMenu(): void
    {
        add_menu_page(
            __('Auctions', 'woocommerce-auction'),
            __('Auctions', 'woocommerce-auction'),
            'manage_options',
            'woocommerce-auctions',
            [$this, 'renderAdminPage'],
            'dashicons-tag',
            55
        );
    }

    /**
     * Enqueue admin assets.
     *
     * @return void
     * @babok FR-406
     * @requirement FR-002
     */
    public function enqueueAssets(): void {
        wp_enqueue_style(
            'ksf-auction-admin',
            $this->pluginUrl . '/assets/css/admin.css',
            [],
            '1.0.0'
        );
    }

    /**
     * Render the auction admin page.
     *
     * @return void
     * @babok FR-406
     * @requirement FR-002
     */
    public function renderAdminPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'woocommerce-auction'));
        }

        ?>
        <div class="wrap">
            <h1><?php _e('Auctions', 'woocommerce-auction'); ?></h1>
            <p><?php _e('Manage your auction products and settings.', 'woocommerce-auction'); ?></p>
        </div>
        <?php
    }

    /**
     * Add auction fields to product admin metabox.
     *
     * @return void
     * @babok FR-406
     * @requirement FR-002
     */
    public function addProductFields(): void
    {
        woocommerce_wp_text_input(array(
            'id'          => '_yith_auction_start_price',
            'label'       => __('Starting Price', 'woocommerce-auction'),
            'placeholder' => '0.00',
            'desc_tip'    => 'yes',
            'description' => __('The starting bid price for the auction.', 'woocommerce-auction'),
            'type'        => 'number',
            'step'        => '0.01',
            'min'         => '0',
        ));

        woocommerce_wp_text_input(array(
            'id'          => '_yith_auction_reserve_price',
            'label'       => __('Reserve Price', 'woocommerce-auction'),
            'placeholder' => '0.00',
            'desc_tip'    => 'yes',
            'description' => __('Minimum price required for the auction to be valid. Leave empty for no reserve.', 'woocommerce-auction'),
            'type'        => 'number',
            'step'        => '0.01',
            'min'         => '0',
        ));
    }

    /**
     * Save auction product meta on save.
     *
     * @param int $product_id
     * @return void
     * @babok FR-406
     * @requirement FR-002
     */
    public function saveAuctionData(int $product_id): void
    {
        if (!isset($_POST['_yith_auction_start_price'])) {
            return;
        }

        $start_price = sanitize_text_field($_POST['_yith_auction_start_price']);
        $reserve_price = sanitize_text_field($_POST['_yith_auction_reserve_price']);

        update_post_meta($product_id, '_yith_auction_start_price', sanitize_text_field($start_price));
        update_post_meta($product_id, '_yith_auction_reserve_price', sanitize_text_field($reserve_price));
    }

    /**
     * Get plugin URL for assets.
     *
     * @return string
     * @babok FR-406
     * @requirement FR-002
     */
    private function getPluginUrl(): string
    {
        return plugin_dir_url(__DIR__ . '/../../..');
    }
}
