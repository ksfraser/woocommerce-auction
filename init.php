<?php
/*
Plugin Name: KSF Auctions for WooCommerce
Plugin URI: https://github.com/ksfraser/woocommerce-auction
Description: WooCommerce auctions (forked/refactored from YITH Auctions) with PSR-4 architecture, dependency-injected services, and event/ticket/check-in capabilities.
Author: KSFraser
Text Domain: yith-auctions-for-woocommerce
Version: 1.2.4
Author URI: https://github.com/ksfraser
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
        // In-plugin PSR-4 classes (e.g. ksfraser\\Wordpress\\Woocommerce\\Auction\\...).
        'ksfraser\\' => __DIR__ . '/src/ksfraser/',
        // Sibling package fallbacks for local monorepo dev.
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

/**
 * Initialize encryption during plugin setup
 *
 * Generates encryption keys on first activation and ensures
 * the encryption service is available for secure operations.
 *
 * @requirement REQ-4D-045: Initialize encryption on plugin install
 * @requirement SEC-002: Set up encryption key management
 */
if (!function_exists('yith_wcact_init_encryption')) {
    function yith_wcact_init_encryption()
    {
        require_once YITH_WCACT_PATH . 'includes/services/EncryptionInstaller.php';
        \WC\Auction\Services\EncryptionInstaller::install();
    }
    add_action('yith_wcact_init', 'yith_wcact_init_encryption', 5);
}
