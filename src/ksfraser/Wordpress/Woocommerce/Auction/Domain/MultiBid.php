<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * A single bid for a quantity of identical items in a multi-item auction.
 *
 * One max bid per person (no split max bids); the max bid amount applies to
 * every item the bidder wins. The auction assigns a placement order for
 * tie-breaking at equal amounts.
 *
 * @requirement FR-300
 * @requirement FR-301
 * @babok FR-300
 * @babok FR-301
 */
final class MultiBid
{
    /** @var int */
    private $userId;

    /** @var float */
    private $amount;

    /** @var int */
    private $quantity;

    public function __construct(int $userId, float $amount, int $quantity)
    {
        if ($amount < 0) {
            throw new \InvalidArgumentException('Bid amount cannot be negative');
        }
        if ($quantity < 0) {
            throw new \InvalidArgumentException('Bid quantity cannot be negative');
        }

        $this->userId = $userId;
        $this->amount = $amount;
        $this->quantity = $quantity;
    }

    public function userId(): int
    {
        return $this->userId;
    }

    public function amount(): float
    {
        return $this->amount;
    }

    public function quantity(): int
    {
        return $this->quantity;
    }
}
