<?php
/*
Plugin Name: YITH Auctions for WooCommerce
Plugin URI: https://yithemes.com/themes/plugins/yith-auctions-for-woocommerce/
Description: With<code><strong> YITH Auctions for WooCommerce</strong></code>, your customers can purchase products at the best price ever taking full advantage of the online auction system as the most popular portals, such as eBay, can do. <a href="https://yithemes.com/" target="_blank">Get more plugins for your e-commerce on <strong>YITH</strong></a>.
Author: YITH
Text Domain: yith-auctions-for-woocommerce
Version: 1.2.4
Author URI: https://yithemes.com/
WC requires at least: 3.0.0
WC tested up to: 3.4.2
*/

/*
 * This source file is subject to the GNU GENERAL PUBLIC LICENSE (GPL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://www.gnu.org/licenses/gpl-3.0.txt
 */

if (!defined('ABSPATH')) {
    exit;
}

// @modified-by ksfraser 2026-03-22 PSR-4 bootstrap wrapper; original logic moved to includes/legacy-bootstrap.php
if (!defined('YITH_WCACT_FILE')) {
    define('YITH_WCACT_FILE', __FILE__);
}

$ksfAutoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($ksfAutoload)) {
    require_once $ksfAutoload;
}

// Local dev fallback before sibling packages are published.
spl_autoload_register(static function (string $class): void {
    $prefixes = array(
        'ksfraser\\Wordpress\\Woocommerce\\' => __DIR__ . '/../ksf_Woocommerce/src/',
        'ksfraser\\Wordpress\\' => __DIR__ . '/../ksf_Wordpress/src/',
    );

    foreach ($prefixes as $prefix => $baseDir) {
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            continue;
        }

        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $file = $baseDir . $relative . '.php';
        if (is_file($file)) {
            require_once $file;
        }

        return;
    }
});

if (class_exists(\ksfraser\Wordpress\Woocommerce\Auction\Integration\Plugin::class)) {
    \ksfraser\Wordpress\Woocommerce\Auction\Integration\Plugin::boot(__FILE__);
    return;
}

require_once __DIR__ . '/includes/legacy-bootstrap.php';
