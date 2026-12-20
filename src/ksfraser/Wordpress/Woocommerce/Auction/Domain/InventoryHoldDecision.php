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

    public function __construct(bool $shouldHold, StockType $stockType, string $reason = '')
    {
        $this->shouldHold = $shouldHold;
        $this->stockType = $stockType;
        $this->reason = $reason;
    }

    public function shouldHold(): bool
    {
        return $this->shouldHold;
    }

    public function stockType(): StockType
    {
        return $this->stockType;
    }

    public function reason(): string
    {
        return $this->reason;
    }
}
