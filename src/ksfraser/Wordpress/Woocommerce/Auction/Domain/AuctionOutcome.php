<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Immutable outcome of an ended auction.
 *
 * @requirement FR-105
 * @babok FR-105
 */
final class AuctionOutcome
{
    /** @var int|null */
    private $winnerUserId;

    /** @var float|null */
    private $winningBid;

    /** @var bool */
    private $reserveMet;

    /** @var bool */
    private $auctionEnded;

    public function __construct(
        ?int $winnerUserId,
        ?float $winningBid,
        bool $reserveMet,
        bool $auctionEnded
    ) {
        $this->winnerUserId = $winnerUserId;
        $this->winningBid = $winningBid;
        $this->reserveMet = $reserveMet;
        $this->auctionEnded = $auctionEnded;
    }

    public function is_reserve_met(): bool
    {
        return $this->reserveMet;
    }

    public function winner_user_id(): ?int
    {
        return $this->winnerUserId;
    }

    public function winning_bid(): ?float
    {
        return $this->winningBid;
    }

    public function is_auction_ended(): bool
    {
        return $this->auctionEnded;
    }

    public function has_winner(): bool
    {
        return $this->winnerUserId !== null;
    }
}
