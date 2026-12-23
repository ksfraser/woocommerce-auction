<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Immutable decision on whether to place an inventory hold before auction activation.
 *
 * @requirement FR-304
 * @babok FR-304
 */
final class InventoryHoldDecision
{
    /** @var bool */
    private $shouldHold;

    /** @var StockType */
    private $stockType;

    /** @var string */
    private $reason;

    /**
     * @param bool $shouldHold
     * @param StockType $stockType
     * @param string $reason
     * @babok FR-304
     * @requirement FR-304
     */
    public function __construct(bool $shouldHold, StockType $stockType, string $reason = '')
    {
        $this->shouldHold = $shouldHold;
        $this->stockType = $stockType;
        $this->reason = $reason;
    }

    /**
     * @return bool
     * @babok FR-304
     * @requirement FR-304
     */
    public function shouldHold(): bool
    {
        return $this->shouldHold;
    }

    /**
     * @return StockType
     * @babok FR-304
     * @requirement FR-304
     */
    public function stockType(): StockType
    {
        return $this->stockType;
    }

    /**
     * @return string
     * @babok FR-304
     * @requirement FR-304
     */
    public function reason(): string
    {
        return $this->reason;
    }
}
