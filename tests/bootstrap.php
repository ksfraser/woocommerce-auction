<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../');
}

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoload)) {
    fwrite(STDERR, "Run composer install first.\n");
    exit(1);
}
require_once $autoload;

// Bridge for local migration before Packagist publishes sibling packages.
// Remove once ksfraser/wordpress and ksfraser/woocommerce ^0.1.0 are installed via Composer.
spl_autoload_register(static function (string $class): void {
    $prefixes = array(
        'ksfraser\\Wordpress\\Woocommerce\\' => __DIR__ . '/../../ksf_Woocommerce/src/',
        'ksfraser\\Wordpress\\' => __DIR__ . '/../../ksf_Wordpress/src/',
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
