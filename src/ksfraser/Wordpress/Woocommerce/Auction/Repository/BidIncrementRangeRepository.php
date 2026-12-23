<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Repository;

/**
 * Manages banded bid increment ranges for global and per-product auctions.
 *
 * @requirement FR-002
 * @babok FR-002
 */
final class BidIncrementRangeRepository
{
    /** @var object */
    private $wpdb;

    /** @var string */
    private $table;

    public function __construct($wpdb = null, string $table = '')
    {
        $this->wpdb = $wpdb ?: $GLOBALS['wpdb'];
        $this->table = $table !== '' ? $table : $this->wpdb->prefix . 'yith_wcact_bid_increment';
    }

    public function getIncrementForPrice(float $currentPrice, int $productId = 0): float
    {
        $ranges = array();

        if ($productId > 0 && !$this->productUsesGlobal($productId)) {
            $ranges = $this->getRanges($productId);
        }

        if (empty($ranges)) {
            $ranges = $this->getRanges(0);
        }

        usort($ranges, function ($a, $b) {
            return (float) $a->from_price - (float) $b->from_price;
        });

        $increment = 1.0;
        foreach ($ranges as $range) {
            if ($currentPrice >= (float) $range->from_price) {
                $increment = (float) $range->increment;
            }
        }

        return (float) apply_filters('ksf_wcact_bid_increment', $increment, $currentPrice, $productId);
    }

    public function getRanges(int $productId = 0): array
    {
        $query = $this->wpdb->prepare(
            "SELECT id, product_id, from_price, increment FROM {$this->table} WHERE product_id = %d ORDER BY from_price ASC",
            absint($productId)
        );

        $results = $this->wpdb->get_results($query);

        return is_array($results) ? $results : array();
    }

    public function saveRanges(int $productId, array $ranges): bool
    {
        $productId = absint($productId);
        $this->deleteRanges($productId);

        foreach ($ranges as $range) {
            $fromPrice = isset($range['from_price']) ? (float) $range['from_price'] : 0.0;
            $increment = isset($range['increment']) ? (float) $range['increment'] : 1.0;
            if ($increment <= 0) {
                $increment = 1.0;
            }

            $this->wpdb->insert(
                $this->table,
                array(
                    'product_id' => $productId,
                    'from_price' => $fromPrice,
                    'increment'  => $increment,
                ),
                array('%d', '%f', '%f')
            );
        }

        return true;
    }

    public function deleteRanges(int $productId): bool
    {
        $this->wpdb->delete(
            $this->table,
            array('product_id' => absint($productId)),
            array('%d')
        );

        return true;
    }

    public function copyGlobalToProduct(int $productId): bool
    {
        if ($productId <= 0) {
            return false;
        }

        $ranges = array();
        foreach ($this->getRanges(0) as $range) {
            $ranges[] = array(
                'from_price' => $range->from_price,
                'increment'  => $range->increment,
            );
        }

        return $this->saveRanges($productId, $ranges);
    }

    public function productUsesGlobal(int $productId): bool
    {
        $useGlobal = get_post_meta(absint($productId), '_yith_auction_bid_increment_use_global', true);

        return '' === $useGlobal || 'yes' === $useGlobal;
    }

    public function setProductUsesGlobal(int $productId, bool $useGlobal): void
    {
        update_post_meta(absint($productId), '_yith_auction_bid_increment_use_global', $useGlobal ? 'yes' : 'no');
    }
}
