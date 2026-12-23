<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Decides whether inventory should be held before auction activation.
 *
 * Regular stock is held (cannot be sold elsewhere while the auction is pending).
 * Clearance stock is not held (may never sell at auction, stays sellable).
 *
 * @requirement FR-304
 * @babok FR-304
 */
interface InventoryHoldPolicy
{
    /**
     * @param StockType $stockType
     * @return InventoryHoldDecision
     * @babok FR-304
     */
    public function shouldHold(StockType $stockType): InventoryHoldDecision;
}
