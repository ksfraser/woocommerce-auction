<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Repository;

/**
 * Persists and retrieves auction bids.
 *
 * Extracted from YITH_WCACT_Bids. Replaces the global singleton/wpdb coupling
 * with constructor injection so the repository is unit-testable with a mock
 * database adapter. All writes use prepared statements; reads return clean,
 * typed domain values.
 *
 * @requirement FR-004
 * @babok FR-004
 *
 * Class Relationships:
 *   BidRepository --uses--> \wpdb (injected database adapter)
 */
final class BidRepository
{
    /** @var \wpdb */
    private $wpdb;

    /** @var string */
    private $table;

    /**
     * @param \wpdb $wpdb    Injected database adapter (mockable in tests).
     * @param string $table  Bids table name. Defaults to {$wpdb->prefix}yith_wcact_auction.
     *
     * @requirement FR-004
     */
    public function __construct($wpdb = null, string $table = '')
    {
        $this->wpdb = $wpdb ?: $GLOBALS['wpdb'];
        $this->table = $table !== '' ? $table : $this->wpdb->prefix . 'yith_wcact_auction';
    }

    /**
     * Add a bid to the auction.
     *
     * @param int    $userId    The user placing the bid.
     * @param int    $auctionId The auction product ID.
     * @param string $bid       The bid amount.
     * @param string $date      The bid datetime.
     * @return bool True on success.
     *
     * @requirement FR-004
     * @babok FR-004
     */
    public function add_bid(int $userId, int $auctionId, string $bid, string $date, int $quantity = 1, string $maxBid = ''): bool
    {
        $inserted = $this->wpdb->insert(
            $this->table,
            array(
                'user_id'    => absint($userId),
                'auction_id' => absint($auctionId),
                'bid'        => sanitize_text_field($bid),
                'date'       => sanitize_text_field($date),
                'quantity'   => max(1, absint($quantity)),
                'max_bid'    => '' === $maxBid ? '' : sanitize_text_field($maxBid),
            ),
            array('%d', '%d', '%s', '%s', '%d', '%s')
        );

        return (bool) $inserted;
    }

    /**
     * Get the highest bid amount for an auction.
     *
     * Computed in PHP from all bids for the auction so the result is correct
     * regardless of SQL ORDER BY support in the injected adapter.
     *
     * @param int $productId The auction product ID.
     * @return float|null The highest bid, or null when no bids exist.
     *
     * @requirement FR-004
     * @babok FR-004
     */
    public function get_max_bid(int $productId): ?float
    {
        $rows = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table} WHERE auction_id = %d",
                $productId
            ),
            OBJECT
        );

        if (empty($rows)) {
            return null;
        }

        $max = null;
        foreach ($rows as $row) {
            $bid = (float) $row->bid;
            if ($max === null || $bid > $max) {
                $max = $bid;
            }
        }

        return $max;
    }

    /**
     * Get all bids for an auction.
     *
     * @param int $auctionId The auction product ID.
     * @return array List of bid row objects.
     *
     * @requirement FR-004
     * @babok FR-004
     */
    public function get_bids_auction(int $auctionId): array
    {
        $rows = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table} WHERE auction_id = %d ORDER BY CAST(bid AS decimal(50,5)) DESC, date ASC",
                $auctionId
            ),
            OBJECT
        );

        return is_array($rows) ? $rows : array();
    }

    /**
     * Get the last bid amount placed by a user on an auction.
     *
     * @param int $userId    The user ID.
     * @param int $auctionId The auction product ID.
     * @return float|null The last bid amount, or null when the user has not bid.
     *
     * @requirement FR-004
     * @babok FR-004
     */
    public function get_last_bid_user(int $userId, int $auctionId): ?float
    {
        $rows = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table} WHERE user_id = %d AND auction_id = %d ORDER BY date DESC LIMIT 1",
                $userId,
                $auctionId
            ),
            OBJECT
        );

        if (empty($rows)) {
            return null;
        }

        // Some adapters ignore SQL ORDER BY/LIMIT; sort in PHP for correctness.
        usort(
            $rows,
            function ($a, $b) {
                return strcmp((string) $b->date, (string) $a->date);
            }
        );

        return (float) $rows[0]->bid;
    }

    /**
     * Remove all bids for an auction (e.g. when rescheduling).
     *
     * @param int $auctionId The auction product ID.
     * @return bool True when at least one row was deleted.
     *
     * @requirement FR-004
     * @babok FR-004
     */
    public function reschedule_auction(int $auctionId): bool
    {
        $deleted = $this->wpdb->delete(
            $this->table,
            array('auction_id' => $auctionId),
            array('%d')
        );

        return (bool) $deleted;
    }
    /**
     * Get the highest bid row for an auction.
     *
     * @param int $productId The auction product ID.
     * @return object|null
     *
     * @requirement FR-004
     * @babok FR-004
     */
    public function getMaxBidRow(int $productId)
    {
        $rows = $this->get_bids_auction($productId);
        if (empty($rows)) {
            return null;
        }
        usort($rows, function ($a, $b) {
            $diff = (float) $b->bid - (float) $a->bid;
            if (0.0 === $diff) {
                return strcmp((string) $a->date, (string) $b->date);
            }
            return $diff > 0 ? 1 : -1;
        });

        return $rows[0];
    }

    /**
     * Highest proxy max bid excluding a given user.
     *
     * @param int $productId      The auction product ID.
     * @param int $excludeUserId  User to exclude.
     * @return object|null
     *
     * @requirement FR-104
     * @babok FR-104
     */
    public function getHighestProxyMax(int $productId, int $excludeUserId = 0)
    {
        $rows = $this->get_bids_auction($productId);
        $best = null;
        foreach ($rows as $row) {
            if ($excludeUserId > 0 && (int) $row->user_id === $excludeUserId) {
                continue;
            }
            if (!isset($row->max_bid) || '' === $row->max_bid) {
                continue;
            }
            if ($best === null || (float) $row->max_bid > (float) $best->max_bid) {
                $best = $row;
            }
        }

        return $best;
    }

    /**
     * Get the highest proxy max bid placed by a specific user.
     *
     * @param int $userId    The user ID.
     * @param int $productId The auction product ID.
     * @return float
     *
     * @requirement FR-104
     * @babok FR-104
     */
    public function getUserMaxBid(int $userId, int $productId): float
    {
        $rows = $this->get_bids_auction($productId);
        $best = 0.0;
        foreach ($rows as $row) {
            if ((int) $row->user_id !== $userId || !isset($row->max_bid) || '' === $row->max_bid) {
                continue;
            }
            $best = max($best, (float) $row->max_bid);
        }

        return $best;
    }

    /**
     * Get auctions a user has bid on with their highest bid per auction.
     *
     * @param int $userId The user ID.
     * @return array
     *
     * @requirement FR-004
     * @babok FR-004
     */
    public function getAuctionsByUser(int $userId): array
    {
        $query = $this->wpdb->prepare(
            "SELECT auction_id FROM {$this->table} WHERE user_id = %d GROUP by auction_id ORDER by date DESC",
            absint($userId)
        );
        $results = $this->wpdb->get_results($query);
        if (!is_array($results)) {
            return array();
        }

        foreach ($results as &$row) {
            $row->max_bid = $this->getUserMaxBid($userId, (int) $row->auction_id);
        }

        return $results;
    }

}
