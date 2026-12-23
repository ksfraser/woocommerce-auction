<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Database;

/**
 * Installs and upgrades the auction database tables.
 *
 * @requirement FR-001
 * @babok FR-001
 */
final class AuctionSchemaInstaller
{
    public const VERSION = '1.2.0';

    public const BIDS_TABLE = 'yith_wcact_auction';

    public const INCREMENT_TABLE = 'yith_wcact_bid_increment';

    public const VERSION_OPTION = 'ksf_wcact_db_version';

    /** @var object */
    private $wpdb;

    /** @var string */
    private $bidsTable;

    /** @var string */
    private $incrementTable;

    public function __construct($wpdb = null)
    {
        $this->wpdb = $wpdb ?: $GLOBALS['wpdb'];
        $this->bidsTable = $this->wpdb->prefix . self::BIDS_TABLE;
        $this->incrementTable = $this->wpdb->prefix . self::INCREMENT_TABLE;
    }

    public function getBidsTable(): string
    {
        return $this->bidsTable;
    }

    public function getIncrementTable(): string
    {
        return $this->incrementTable;
    }

    public function install(bool $force = false): void
    {
        $currentVersion = get_option(self::VERSION_OPTION);

        if (!$force && $currentVersion === self::VERSION) {
            return;
        }

        $this->wpdb->hide_errors();
        $charsetCollate = $this->wpdb->get_charset_collate();

        if (!function_exists('dbDelta')) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        }

        $bidsSql = "CREATE TABLE {$this->bidsTable} (
            `id` bigint(20) NOT NULL AUTO_INCREMENT,
            `user_id` bigint(20) NOT NULL,
            `auction_id` bigint(20) NOT NULL,
            `bid` varchar(255) NOT NULL,
            `date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `quantity` int(11) NOT NULL DEFAULT 1,
            `max_bid` varchar(255) NOT NULL DEFAULT '',
            PRIMARY KEY (id)
            ) {$charsetCollate};";
        dbDelta($bidsSql);

        $incrementSql = "CREATE TABLE {$this->incrementTable} (
            `id` bigint(20) NOT NULL AUTO_INCREMENT,
            `product_id` bigint(20) NOT NULL DEFAULT 0,
            `from_price` decimal(10,2) NOT NULL DEFAULT 0.00,
            `increment` decimal(10,2) NOT NULL DEFAULT 1.00,
            PRIMARY KEY (id),
            KEY `product_id` (`product_id`),
            KEY `from_price` (`from_price`)
            ) {$charsetCollate};";
        dbDelta($incrementSql);

        $columns = $this->wpdb->get_col("DESC {$this->bidsTable}", 0);
        if (is_array($columns)) {
            if (!in_array('quantity', $columns, true)) {
                $this->wpdb->query("ALTER TABLE {$this->bidsTable} ADD COLUMN quantity int(11) NOT NULL DEFAULT 1");
            }
            if (!in_array('max_bid', $columns, true)) {
                $this->wpdb->query("ALTER TABLE {$this->bidsTable} ADD COLUMN max_bid varchar(255) NOT NULL DEFAULT ''");
            }
        }

        update_option(self::VERSION_OPTION, self::VERSION);
    }
}
