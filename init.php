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

if (!defined('KSF_WCACT_VERSION')) {
    define('KSF_WCACT_VERSION', '1.2.5');
}

/**
 * Master encryption key for sealed bids (AES-256-GCM).
 *
 * Must be exactly 32 bytes (256 bits). Define in wp-config.php before the
 * plugin loads, e.g.:
 *   define('WCACT_SEALED_BID_ENCRYPTION_KEY', 'your-32-byte-secret-key-here');
 *
 * If not defined, sealed-bid submission/reveal will fail closed (secure default).
 */
if (!defined('WCACT_SEALED_BID_ENCRYPTION_KEY')) {
    define('WCACT_SEALED_BID_ENCRYPTION_KEY', '');
}
if (!defined('KSF_WCACT_FILE')) {
    define('KSF_WCACT_FILE', __FILE__);
}
if (!defined('KSF_WCACT_FREE_INIT')) {
    define('KSF_WCACT_FREE_INIT', plugin_basename(KSF_WCACT_FILE));
}
if (!defined('KSF_WCACT_SLUG')) {
    define('KSF_WCACT_SLUG', 'ksf-woocommerce-auctions');
}
if (!defined('KSF_WCACT_PATH')) {
    define('KSF_WCACT_PATH', plugin_dir_path(KSF_WCACT_FILE));
}
if (!defined('KSF_WCACT_URL')) {
    define('KSF_WCACT_URL', plugins_url('/', KSF_WCACT_FILE));
}
if (!defined('KSF_WCACT_ASSETS_URL')) {
    define('KSF_WCACT_ASSETS_URL', KSF_WCACT_URL . 'assets/');
}
if (!defined('KSF_WCACT_TEMPLATE_PATH')) {
    define('KSF_WCACT_TEMPLATE_PATH', KSF_WCACT_PATH . 'templates/');
}
if (!defined('KSF_WCACT_WC_TEMPLATE_PATH')) {
    define('KSF_WCACT_WC_TEMPLATE_PATH', KSF_WCACT_PATH . 'templates/woocommerce/');
}
if (!defined('KSF_WCACT_OPTIONS_PATH')) {
    define('KSF_WCACT_OPTIONS_PATH', KSF_WCACT_PATH . 'panel');
}

$ksfAutoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($ksfAutoload)) {
    require_once $ksfAutoload;
}

/**
 * Local autoloader for namespaces not covered by Composer:
 *  - WC\Auction\   -> src/  + includes/
 *  - Yith\Auctions\ -> src/
 *
 * ksfraser\* is resolved by Composer (vendor/autoload.php) via the
 * ksfraser/wordpress and ksfraser/woocommerce packages.
 */
spl_autoload_register(static function (string $class): void {
    $prefixes = array(
        'WC\\Auction\\'   => array(__DIR__ . '/src/', __DIR__ . '/includes/'),
        'Yith\\Auctions\\' => __DIR__ . '/src/',
    );

    foreach ($prefixes as $prefix => $baseDirs) {
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            continue;
        }

        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $dirs = is_array($baseDirs) ? $baseDirs : array($baseDirs);
        foreach ($dirs as $baseDir) {
            $file = $baseDir . $relative . '.php';
            if (is_file($file)) {
                require_once $file;
                return;
            }
        }

        return;
    }
});

\ksfraser\Wordpress\Woocommerce\Auction\Integration\Plugin::boot(KSF_WCACT_FILE);
