<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Provides the configured entry fee for participating in an auction.
 *
 * @requirement FR-103
 * @babok FR-103
 */
final class EntryFeeCalculator
{
    /** @var float */
    private $entryFee;

    public function __construct(float $entryFee)
    {
        $this->entryFee = $entryFee;
    }

    /**
     * Get the configured entry fee.
     *
     * @return float Entry fee amount
     * @babok FR-103
     * @requirement FR-103
     */
    public function entry_fee(): float
    {
        return $this->entryFee;
    }
}
