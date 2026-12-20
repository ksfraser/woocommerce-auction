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

    public function entry_fee(): float
    {
        return $this->entryFee;
    }
}
