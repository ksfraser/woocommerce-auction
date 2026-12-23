<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration\Plugin;

/**
 * Enqueues JavaScript assets for the auction plugin frontend and admin.
 *
 * @requirement FR-001
 * @babok FR-001
 *
 * Class Relationships:
 *   JsBootstrap --enqueues--> AuctionBid JS
 *   JsBootstrap --enqueues--> CheckInScanner JS
 *   JsBootstrap --enqueues--> AuctionCloneAdmin JS
 */
final class JsBootstrap
{
    /** @var string */
    private $pluginUrl;

    /** @var string */
    private $pluginFile;

    /**
     * @babok FR-001
     * @requirement FR-001
     */
    public function __construct()
    {
        $this->pluginFile = __FILE__;
        $this->pluginUrl = function_exists('plugins_url')
            ? plugins_url('', $this->pluginFile)
            : '';
    }

    /**
     * @return void
     * @babok FR-001
     * @requirement FR-001
     */
    public function register(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueueFrontendScripts']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminScripts']);
    }

    /**
     * @return void
     * @babok FR-001
     * @requirement FR-001
     */
    public function enqueueFrontendScripts(): void
    {
        global $pagenow;

        // Only enqueue on product edit/admin pages where bid forms exist
        if (!in_array($pagenow, ['post.php', 'post-new.php'], true)) {
            return;
        }

        global $post;
        if (!$post || $post->post_type !== 'product') {
            return;
        }

        wp_enqueue_script(
            'ksf-auction-bid',
            $this->pluginUrl . '/src/ksfraser/Wordpress/Woocommerce/Auction/Integration/js/auction-bid.js',
            ['jquery'],
            '1.0.0',
            true
        );

        wp_localize_script('ksf-auction-bid', 'ksfAuctionConfig', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('ksf_wcact_bid'),
            'textBidAmount'      => __('Starting Bid', 'woocommerce-auction'),
            'textBidQuantity'    => __('Quantity', 'woocommerce-auction'),
            'textTotalPayable'   => __('Total Payable', 'woocommerce-auction'),
            'textConfirmBid'     => __('Confirm Bid', 'woocommerce-auction'),
            'textCancel'         => __('Cancel', 'woocommerce-auction'),
            'textClose'          => __('Close', 'woocommerce-auction'),
        ]);
    }

    /**
     * @return void
     * @babok FR-001
     * @requirement FR-001
     */
    public function enqueueAdminScripts(): void
    {
        global $pagenow;

        // Admin clone page
        if ($pagenow === 'admin.php' && isset($_GET['page']) && $_GET['page'] === 'ksf-wcact-clone-auction') {
            wp_enqueue_script(
                'ksf-auction-clone-admin',
                $this->pluginUrl . '/src/ksfraser/Wordpress/Woocommerce/Auction/Integration/js/admin-clone.js',
                ['jquery'],
                '1.0.0',
                true
            );

            wp_localize_script('ksf-auction-clone-admin', 'ksfAuctionCloneConfig', [
                'ajaxUrl'       => admin_url('admin-ajax.php'),
                'nonce'         => wp_create_nonce('ksf_wcact_clone'),
                'textCloning'   => __('Cloning...', 'woocommerce-auction'),
            ]);
        }

        // Check-in page
        if ($pagenow === 'admin.php' && isset($_GET['page']) && $_GET['page'] === 'ksf-wcact-checkin') {
            wp_enqueue_script(
                'ksf-auction-checkin-scan',
                $this->pluginUrl . '/src/ksfraser/Wordpress/Woocommerce/Auction/Integration/js/checkin-scan.js',
                ['jquery'],
                '1.0.0',
                true
            );

            wp_localize_script('ksf-auction-checkin-scan', 'ksfAuctionCheckInConfig', [
                'ajaxUrl'   => admin_url('admin-ajax.php'),
                'nonce'     => wp_create_nonce('ksf_wcact_checkin'),
                'textCloning' => __('Checking in...', 'woocommerce-auction'),
            ]);
        }
    }
}
