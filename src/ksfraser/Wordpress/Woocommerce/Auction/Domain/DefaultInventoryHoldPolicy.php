<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Default inventory hold policy: regular stock is held; clearance is not.
 *
 * @requirement FR-304
 * @babok FR-304
 */
final class DefaultInventoryHoldPolicy implements InventoryHoldPolicy
{
    /**
     * @param StockType $stockType
     * @return InventoryHoldDecision
     * @babok FR-304
     * @requirement FR-304
     */
    public function shouldHold(StockType $stockType): InventoryHoldDecision
    {
        if ($stockType->isRegular()) {
            return new InventoryHoldDecision(
                true,
                $stockType,
                'hold: regular stock reserved for auction'
            );
        }

        return new InventoryHoldDecision(
            false,
            $stockType,
            'no hold: clearance stock remains sellable'
        );
    }
}
