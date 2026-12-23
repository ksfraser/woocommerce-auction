<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Event;

/**
 * Dutch auction outcome.
 *
 * @requirement FR-406
 * @babok FR-406
 */
final class DutchAuctionOutcome
{
    /** @var bool */
    private $resolved;

    /** @var int|null */
    private $winnerUserId;

    /** @var float|null */
    private $winningBid;

    /** @var float */
    private $currentPrice;

    /** @var bool */
    private $reserveMet;

    /** @var bool */
    private $auctionEnded;

    private function __construct(
        bool $resolved,
        ?int $winnerUserId,
        ?float $winningBid,
        float $currentPrice,
        bool $reserveMet,
        bool $auctionEnded
    ) {
        $this->winnerUserId = $winnerUserId;
        $this->winningBid = $winningBid;
        $this->currentPrice = $currentPrice;
        $this->reserveMet = $reserveMet;
        $this->auctionEnded = $auctionEnded;
        $this->resolved = $resolved;
    }

    /**
     * @param int $winnerUserId
     * @param float $winningBid
     * @param float $currentPrice
     * @param bool $reserveMet
     * @return self
     * @babok FR-406
     * @requirement FR-406
     */
    public static function won(int $winnerUserId, float $winningBid, float $currentPrice, bool $reserveMet): self
    {
        return new self(true, $winnerUserId, $winningBid, $currentPrice, $reserveMet, true);
    }

    public static function ongoing(float $currentPrice, bool $reserveMet): self
    {
        return new self(false, null, null, $currentPrice, $reserveMet, true);
    }

    public static function endedNoWinner(float $currentPrice, bool $reserveMet): self
    {
        return new self(false, null, null, $currentPrice, $reserveMet, true);
    }

    /**
     * @return bool
     * @babok FR-406
     * @requirement FR-406
     */
    public function isResolved(): bool
    {
        return $this->resolved;
    }

    /**
     * @return ?int
     * @babok FR-406
     * @requirement FR-406
     */
    public function winnerUserId(): ?int
    {
        return $this->winnerUserId;
    }

    /**
     * @return ?float
     * @babok FR-406
     * @requirement FR-406
     */
    public function winningBid(): ?float
    {
        return $this->winningBid;
    }

    /**
     * @return float
     * @babok FR-406
     * @requirement FR-406
     */
    public function currentPrice(): float
    {
        return $this->currentPrice;
    }

    /**
     * @return bool
     * @babok FR-406
     * @requirement FR-406
     */
    public function isReserveMet(): bool
    {
        return $this->reserveMet;
    }

    /**
     * @return bool
     * @babok FR-406
     * @requirement FR-406
     */
    public function isAuctionEnded(): bool
    {
        return $this->auctionEnded;
    }
}
