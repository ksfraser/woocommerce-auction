<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Service;

use ksfraser\Wordpress\Woocommerce\Auction\Domain\StockType;

/**
 * Clones an existing WooCommerce product into an auction product.
 *
 * Pure data-mapping logic: no WordPress/WooCommerce runtime calls. The actual
 * persistence (wp_insert_post, update_post_meta, etc.) is handled by
 * AdminCloneScreen which injects this cloner.
 *
 * @requirement FR-305
 * @babok FR-305
 *
 * Class Relationships:
 *   ProductCloner --used by--> AdminCloneScreen
 */
final class ProductCloner
{
    /**
     * Map source product fields to cloned product data array.
     *
     * @param array $source Source product data (from get_post + get_post_meta)
     * @param StockType $stockType Regular or clearance stock
     * @return array Mapped product data ready for wp_insert_post/update_post_meta
     *
     * @requirement FR-305
     * @babok FR-305
     */
    public function mapProductData(array $source, StockType $stockType): array
    {
        $data = [];

        // Core post fields
        $data['post_title'] = $source['post_title'] ?? '';
        $data['post_content'] = $source['post_content'] ?? '';
        $data['post_excerpt'] = $source['post_excerpt'] ?? '';
        $data['post_status'] = $source['post_status'] ?? 'draft';
        $data['post_type'] = 'product';

        // Product data (stored as meta)
        $data['_sku'] = $source['sku'] ?? '';
        $data['_regular_price'] = $source['regular_price'] ?? '';
        $data['_sale_price'] = $source['sale_price'] ?? '';
        $data['_weight'] = $source['weight'] ?? '';
        $data['_length'] = $source['length'] ?? '';
        $data['_width'] = $source['width'] ?? '';
        $data['_height'] = $source['height'] ?? '';

        // Stock
        $data['stock_quantity'] = $source['stock_quantity'] ?? 0;
        $data['_stock_status'] = $source['stock_status'] ?? 'instock';
        $data['_manage_stock'] = 'yes';

        // Stock type for hold decision
        $data['_yith_auction_stock_type'] = $stockType->isRegular() ? 'regular' : 'clearance';

        return $data;
    }

    /**
     * Set auction-specific meta on cloned product data.
     *
     * @param array $data Product data array (by reference)
     * @param string $startTime Auction start datetime (Y-m-d H:i:s)
     * @param string $endTime Auction end datetime (Y-m-d H:i:s)
     * @param float $startPrice Starting bid price
     * @param float|null $reservePrice Reserve price (optional)
     * @return array Updated product data
     *
     * @requirement FR-305
     * @babok FR-305
     */
    public function setAuctionMeta(
        array $data,
        string $startTime,
        string $endTime,
        float $startPrice,
        ?float $reservePrice = null
    ): array {
        $data['_yith_auction_type'] = 'auction';
        $data['_yith_auction_start'] = $startTime;
        $data['_yith_auction_end'] = $endTime;
        $data['_yith_auction_start_price'] = $startPrice;
        $data['_yith_auction_reserve_price'] = $reservePrice ?? 0.0;
        $data['_yith_auction_status'] = 'pending'; // not yet activated
        $data['_yith_auction_current_bid'] = 0.0;
        $data['_yith_auction_bid_count'] = 0;

        return $data;
    }

    /**
     * Prepare inventory hold: reduce stock_quantity for regular stock,
     * leave unchanged for clearance.
     *
     * @param array $data Product data array (by reference)
     * @param StockType $stockType Regular or clearance stock
     * @param int $holdQuantity Number of items to hold
     * @return array Updated product data
     * @throws \InvalidArgumentException if hold quantity exceeds available stock
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function prepareInventoryHold(array $data, StockType $stockType, int $holdQuantity): array
    {
        if ($holdQuantity <= 0) {
            throw new \InvalidArgumentException('Hold quantity must be positive');
        }

        $currentStock = (int) ($data['stock_quantity'] ?? 0);

        if ($holdQuantity > $currentStock) {
            throw new \InvalidArgumentException(
                sprintf('Hold quantity %d exceeds available stock %d', $holdQuantity, $currentStock)
            );
        }

        if ($stockType->isRegular()) {
            $data['stock_quantity'] = $currentStock - $holdQuantity;
            $data['_yith_auction_hold_original_qty'] = $currentStock;
            $data['_yith_auction_inventory_held'] = true;
        } else {
            // Clearance: no hold, stock stays as-is
            $data['_yith_auction_inventory_held'] = false;
        }

        return $data;
    }

    /**
     * Validate that a source product can be cloned.
     *
     * @param array $source Source product data
     * @return bool True if valid
     * @throws \InvalidArgumentException if source is not a product
     *
     * @requirement FR-305
     * @babok FR-305
     */
    public function validateSourceProduct(array $source): bool
    {
        if (empty($source['ID']) || !is_numeric($source['ID'])) {
            throw new \InvalidArgumentException('Source product ID is required');
        }

        if (($source['post_type'] ?? '') !== 'product') {
            throw new \InvalidArgumentException('Source must be a WooCommerce product');
        }

        return true;
    }
}
