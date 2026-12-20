<?php
/*
 * Legacy YITH bootstrap (moved from init.php).
 * @modified-by ksfraser 2026-03-22 extracted from init.php to allow PSR-4 bootstrap wrapper
 */

if (!defined('ABSPATH')) {
    exit;
}

/* === DEFINE === */
!defined('YITH_WCACT_VERSION') && define('YITH_WCACT_VERSION', '1.2.4');
!defined('YITH_WCACT_FREE_INIT') && define('YITH_WCACT_FREE_INIT', plugin_basename(YITH_WCACT_FILE));
!defined('YITH_WCACT_SLUG') && define('YITH_WCACT_SLUG', 'yith-woocommerce-auctions');
!defined('YITH_WCACT_PATH') && define('YITH_WCACT_PATH', plugin_dir_path(YITH_WCACT_FILE));
!defined('YITH_WCACT_URL') && define('YITH_WCACT_URL', plugins_url('/', YITH_WCACT_FILE));
!defined('YITH_WCACT_ASSETS_URL') && define('YITH_WCACT_ASSETS_URL', YITH_WCACT_URL . 'assets/');
!defined('YITH_WCACT_TEMPLATE_PATH') && define('YITH_WCACT_TEMPLATE_PATH', YITH_WCACT_PATH . 'templates/');
!defined('YITH_WCACT_WC_TEMPLATE_PATH') && define('YITH_WCACT_WC_TEMPLATE_PATH', YITH_WCACT_PATH . 'templates/woocommerce/');
!defined('YITH_WCACT_OPTIONS_PATH') && define('YITH_WCACT_OPTIONS_PATH', YITH_WCACT_PATH . 'panel');

/* Plugin Framework Version Check */
if (!function_exists('yit_maybe_plugin_fw_loader') && file_exists(YITH_WCACT_PATH . 'plugin-fw/init.php')) {
    require_once(YITH_WCACT_PATH . 'plugin-fw/init.php');
}
yit_maybe_plugin_fw_loader(YITH_WCACT_PATH);

if (!function_exists('yith_wcact_init')) {
    function yith_wcact_init()
    {
        load_plugin_textdomain('yith-auctions-for-woocommerce', false, dirname(plugin_basename(YITH_WCACT_FILE)) . '/languages/');

        if (!function_exists('YITH_Auctions')) {
            /**
             * Unique access to instance of YITH_Auction class
             *
             * @return YITH_Auctions
             * @since 1.0.0
             */
            function YITH_Auctions()
            {
                // Load required classes and functions

                if (defined('YITH_WCACT_PREMIUM') && file_exists(YITH_WCACT_PATH . 'includes/class.yith-wcact-auction-premium.php')) {
                    require_once(YITH_WCACT_PATH . 'includes/class.yith-wcact-auction-premium.php');
                    return YITH_Auctions_Premium::instance();
                }
                require_once(YITH_WCACT_PATH . 'includes/class.yith-wcact-auction.php');
                return YITH_Auctions::instance();
            }
        }

        // Let's start the game!
        YITH_Auctions();
    }
}

add_action('yith_wcact_init', 'yith_wcact_init');
do_action('yith_wcact_init');
YITH_WCACT_DB::install();
