<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

/**
 * Registers the My Auctions WooCommerce account endpoint.
 *
 * Replaces legacy YITH_Auctions_My_Auctions.
 *
 * @requirement FR-006
 * @babok FR-006
 */
final class MyAuctionsIntegration
{
    public const ENDPOINT = 'my-auction';

    public function register(): void
    {
        add_action('init', array($this, 'addEndpoints'));
        add_filter('query_vars', array($this, 'addQueryVars'), 0);
        add_filter('the_title', array($this, 'endpointTitle'));
        add_filter('woocommerce_account_menu_items', array($this, 'newMenuItems'));
        add_action('woocommerce_account_' . self::ENDPOINT . '_endpoint', array($this, 'endpointContent'));
    }

    public function addEndpoints(): void
    {
        add_rewrite_endpoint(self::ENDPOINT, EP_ROOT | EP_PAGES);
    }

    public function addQueryVars(array $vars): array
    {
        $vars[] = self::ENDPOINT;

        return $vars;
    }

    public function endpointTitle(string $title): string
    {
        global $wp_query;

        if (isset($wp_query->query_vars[self::ENDPOINT]) && !is_admin() && is_main_query() && in_the_loop() && is_account_page()) {
            $title = __('My auctions', 'yith-auctions-for-woocommerce');
            remove_filter('the_title', array($this, 'endpointTitle'));
        }

        return $title;
    }

    public function newMenuItems(array $items): array
    {
        $logout = $items['customer-logout'] ?? null;
        unset($items['customer-logout']);
        $items[self::ENDPOINT] = __('My auctions', 'yith-auctions-for-woocommerce');
        if (null !== $logout) {
            $items['customer-logout'] = $logout;
        }

        return $items;
    }

    public function endpointContent(): void
    {
        wc_get_template('my-account-my-auction.php', array(), '', KSF_WCACT_TEMPLATE_PATH . 'frontend/');
    }
}
