<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Service;

/**
 * Adapter interface for WC product stock operations.
 *
 * Wraps WC_Product stock methods so InventoryHoldManager can be unit-tested
 * without a WordPress/WooCommerce runtime.
 *
 * @requirement FR-304
 * @babok FR-304
 */
interface StockAdapter
{
    public function getId(): int;
    public function getStockQuantity(): int;
    public function setStockQuantity(int $quantity): void;
    public function getStockStatus(): string;
    public function setStockStatus(string $status): void;
    public function updateMetaData(string $key, $value): void;
    public function deleteMetaData(string $key): void;
    public function save(): void;
}
