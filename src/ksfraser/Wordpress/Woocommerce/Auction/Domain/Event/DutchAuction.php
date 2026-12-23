<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Event;

/**
 * Dutch Auction domain object.
 *
 * Dutch auction: price starts high and decreases over time.
 * Bidders place max bids; when price drops to their max, they win at that price.
 * First bidder at a given price wins ties.
 *
 * @requirement FR-406
 * @babok FR-406
 */
final class DutchAuction
{
    /** @var int */
    private $eventId;

    /** @var float */
    private $startPrice;

    /** @var float */
    private $decrementAmount;

    /** @var int */
    private $decrementIntervalSeconds;

    /** @var float */
    private $floorPrice;

    /** @var \DateTimeInterface */
    private $startTime;

    /** @var DutchBid[] */
    private $bids;

    /**
     * @param int $eventId
     * @param float $startPrice
     * @param float $decrementAmount
     * @param int $decrementIntervalSeconds
     * @param float $floorPrice
     * @param \DateTimeInterface $startTime
     * @babok FR-406
     * @requirement FR-406
     */
    public function __construct(
        int $eventId,
        float $startPrice,
        float $decrementAmount,
        int $decrementIntervalSeconds,
        float $floorPrice,
        \DateTimeInterface $startTime
    ) {
        if ($startPrice < 0) {
            throw new \InvalidArgumentException('Start price cannot be negative');
        }
        if ($decrementAmount <= 0) {
            throw new \InvalidArgumentException('Decrement amount must be positive');
        }
        if ($decrementIntervalSeconds <= 0) {
            throw new \InvalidArgumentException('Decrement interval must be positive');
        }
        if ($floorPrice < 0) {
            throw new \InvalidArgumentException('Floor price cannot be negative');
        }

        $this->eventId = $eventId;
        $this->startPrice = $startPrice;
        $this->decrementAmount = $decrementAmount;
        $this->decrementIntervalSeconds = $decrementIntervalSeconds;
        $this->floorPrice = $floorPrice;
        $this->startTime = $startTime;
        $this->bids = [];
    }

    /**
     * @return int
     * @babok FR-406
     * @requirement FR-406
     */
    public function eventId(): int
    {
        return $this->eventId;
    }

    /**
     * @return float
     * @babok FR-406
     * @requirement FR-406
     */
    public function startPrice(): float
    {
        return $this->startPrice;
    }

    /**
     * @return float
     * @babok FR-406
     * @requirement FR-406
     */
    public function decrementAmount(): float
    {
        return $this->decrementAmount;
    }

    /**
     * @return int
     * @babok FR-406
     * @requirement FR-406
     */
    public function decrementIntervalSeconds(): int
    {
        return $this->decrementIntervalSeconds;
    }

    /**
     * @return float
     * @babok FR-406
     * @requirement FR-406
     */
    public function floorPrice(): float
    {
        return $this->floorPrice;
    }

    /**
     * @return \DateTimeInterface
     * @babok FR-406
     * @requirement FR-406
     */
    public function startTime(): \DateTimeInterface
    {
        return $this->startTime;
    }

    /**
     * @return DutchBid[]
     * @babok FR-406
     * @requirement FR-406
     */
    public function bids(): array
    {
        return $this->bids;
    }

    /**
     * @param DutchBid $bid
     * @return void
     * @babok FR-406
     * @requirement FR-406
     */
    public function addBid(DutchBid $bid): void
    {
        $this->bids[] = $bid;
    }
}
