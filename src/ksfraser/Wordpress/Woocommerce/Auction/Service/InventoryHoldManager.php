<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Service;

use ksfraser\Wordpress\Woocommerce\Auction\Domain\DefaultInventoryHoldPolicy;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\InventoryHoldDecision;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\InventoryHoldPolicy;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\StockType;

/**
 * Manages inventory holds for auction products.
 *
 * Before auction activation, stock can be "held" (reduced) so it cannot be
 * sold elsewhere while the auction is pending. Regular stock is held;
 * clearance stock is not (stays sellable). At activation, the hold is
 * committed (stock stays reduced). If the auction doesn't sell, the hold is
 * released (stock restored).
 *
 * @requirement FR-304
 * @babok FR-304
 *
 * Class Relationships:
 *   InventoryHoldManager --uses--> StockAdapter (injected)
 *   InventoryHoldManager --uses--> InventoryHoldPolicy (injected)
 */
final class InventoryHoldManager
{
    /** @var StockAdapter */
    private $stock;

    /** @var InventoryHoldPolicy */
    private $policy;

    /** @var bool */
    private $holding = false;

    /** @var int|null */
    private $originalQuantity = null;

    /** @var int */
    private $holdQuantity = 0;

    /**
     * @param StockAdapter           $stock    WC product stock adapter (mockable)
     * @param InventoryHoldPolicy|null $policy Hold policy (defaults to DefaultInventoryHoldPolicy)
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function __construct(StockAdapter $stock, ?InventoryHoldPolicy $policy = null)
    {
        $this->stock = $stock;
        $this->policy = $policy ?? new DefaultInventoryHoldPolicy();
    }

    /**
     * Place an inventory hold before auction activation.
     *
     * Regular stock: quantity reduced by $quantity, original saved in meta.
     * Clearance stock: no change (stays sellable).
     *
     * @param StockType $stockType  Regular or clearance stock
     * @param int       $quantity   Number of items to hold
     * @return void
     * @throws \InvalidArgumentException if $quantity exceeds available stock
     * @throws \LogicException if a hold is already active
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function placeHold(StockType $stockType, int $quantity): void
    {
        if ($this->holding) {
            throw new \LogicException('Inventory hold is already active');
        }

        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Hold quantity must be positive');
        }

        $decision = $this->policy->shouldHold($stockType);

        if (! $decision->shouldHold()) {
            // Clearance: no hold, nothing to do
            return;
        }

        $currentQty = $this->stock->getStockQuantity();
        if ($quantity > $currentQty) {
            throw new \InvalidArgumentException(
                sprintf('Hold quantity %d exceeds available stock %d', $quantity, $currentQty)
            );
        }

        $this->stock->updateMetaData('_yith_auction_hold_original_qty', $currentQty);
        $this->stock->setStockQuantity($currentQty - $quantity);
        $this->stock->save();

        $this->holding = true;
        $this->originalQuantity = $currentQty;
        $this->holdQuantity = $quantity;
    }

    /**
     * Commit the hold at auction activation.
     *
     * Clears the hold meta (stock stays reduced). No-op if no hold is active.
     *
     * @return void
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function commitHold(): void
    {
        if (! $this->holding) {
            return;
        }

        $this->stock->deleteMetaData('_yith_auction_hold_original_qty');
        $this->stock->save();

        $this->holding = false;
        $this->originalQuantity = null;
        $this->holdQuantity = 0;
    }

    /**
     * Release the hold if the auction doesn't sell.
     *
     * Restores stock to the original quantity and clears meta.
     * No-op if no hold is active.
     *
     * @return void
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function releaseHold(): void
    {
        if (! $this->holding) {
            return;
        }

        $this->stock->setStockQuantity($this->originalQuantity);
        $this->stock->deleteMetaData('_yith_auction_hold_original_qty');
        $this->stock->save();

        $this->holding = false;
        $this->originalQuantity = null;
        $this->holdQuantity = 0;
    }

    /**
     * Check whether a hold is currently active.
     *
     * @return bool
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function isHolding(): bool
    {
        return $this->holding;
    }

    /**
     * Get the quantity currently held.
     *
     * @return int
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function getHoldQuantity(): int
    {
        return $this->holdQuantity;
    }
}
