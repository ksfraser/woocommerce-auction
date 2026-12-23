<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Event;

/**
 * A Dutch auction bid.
 *
 * Represents a bidder's maximum bid in a Dutch auction.
 * When price drops to their max, they win at that price.
 * First bidder at a given price wins ties.
 *
 * @requirement FR-406
 * @babok FR-406
 */
final class DutchBid
{
    /** @var int */
    private $userId;

    /** @var float */
    private $maxBid;

    /** @var \DateTimeInterface */
    private $placedAt;

    /**
     * @param int $userId
     * @param float $maxBid
     * @param \DateTimeInterface $placedAt
     * @babok FR-406
     * @requirement FR-406
     */
    public function __construct(int $userId, float $maxBid, \DateTimeInterface $placedAt)
    {
        if ($maxBid < 0) {
            throw new \InvalidArgumentException('Max bid cannot be negative');
        }

        $this->userId = $userId;
        $this->maxBid = $maxBid;
        $this->placedAt = $placedAt;
    }

    /**
     * @return int
     * @babok FR-406
     * @requirement FR-406
     */
    public function userId(): int
    {
        return $this->userId;
    }

    /**
     * @return float
     * @babok FR-406
     * @requirement FR-406
     */
    public function maxBid(): float
    {
        return $this->maxBid;
    }

    /**
     * @return \DateTimeInterface
     * @babok FR-406
     * @requirement FR-406
     */
    public function placedAt(): \DateTimeInterface
    {
        return $this->placedAt;
    }
}
