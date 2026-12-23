<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * A bidder's declaration in a multi-item auction: max bid amount and max quantity
 * of items they are willing to win. One max bid per person (no split max bids);
 * the max bid applies to every item the bidder wins.
 *
 * @requirement FR-300
 * @requirement FR-301
 * @babok FR-300
 * @babok FR-301
 */
final class BidderBid
{
    /** @var int */
    private $userId;

    /** @var float */
    private $maxBid;

    /** @var int */
    private $maxQuantity;

    /**
     * @param int $userId
     * @param float $maxBid
     * @param int $maxQuantity
     * @babok FR-300
     * @babok FR-301
     * @requirement FR-300
     * @requirement FR-301
     */
    public function __construct(int $userId, float $maxBid, int $maxQuantity)
    {
        if ($maxBid < 0) {
            throw new \InvalidArgumentException('Max bid cannot be negative');
        }
        if ($maxQuantity < 0) {
            throw new \InvalidArgumentException('Max quantity cannot be negative');
        }

        $this->userId = $userId;
        $this->maxBid = $maxBid;
        $this->maxQuantity = $maxQuantity;
    }

    /**
     * @return int
     * @babok FR-300
     * @babok FR-301
     * @requirement FR-300
     * @requirement FR-301
     */
    public function userId(): int
    {
        return $this->userId;
    }

    /**
     * @return float
     * @babok FR-300
     * @babok FR-301
     * @requirement FR-300
     * @requirement FR-301
     */
    public function maxBid(): float
    {
        return $this->maxBid;
    }

    /**
     * @return int
     * @babok FR-300
     * @babok FR-301
     * @requirement FR-300
     * @requirement FR-301
     */
    public function maxQuantity(): int
    {
        return $this->maxQuantity;
    }

    /**
     * @return int
     * @babok FR-300
     * @babok FR-301
     * @requirement FR-300
     * @requirement FR-301
     */
    public function remainingQuantity(): int
    {
        return $this->maxQuantity;
    }
}
