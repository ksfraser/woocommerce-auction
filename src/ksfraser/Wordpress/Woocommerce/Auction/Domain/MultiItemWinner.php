<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * A winning bidder in a multi-item auction: how many items they win, which
 * specific item numbers they won, and what they pay (max bid × quantity won).
 *
 * @requirement FR-300
 * @requirement FR-302
 * @babok FR-300
 * @babok FR-302
 *
 * Class Relationships:
 *   MultiItemWinner --created by--> MultiItemAuction
 */
final class MultiItemWinner
{
    /** @var int */
    private $userId;

    /** @var float */
    private $amount;

    /** @var int */
    private $quantityWon;

    /** @var int[] */
    private $itemNumbers;

    /**
     * @param int $userId
     * @param float $amount
     * @param int $quantityWon
     * @param int[] $itemNumbers
     * @babok FR-300
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-302
     */
    public function __construct(int $userId, float $amount, int $quantityWon, array $itemNumbers)
    {
        if ($quantityWon < 0) {
            throw new \InvalidArgumentException('Quantity won cannot be negative');
        }

        $this->userId = $userId;
        $this->amount = $amount;
        $this->quantityWon = $quantityWon;
        $this->itemNumbers = $itemNumbers;
    }

    /**
     * @return int
     * @babok FR-300
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-302
     */
    public function userId(): int
    {
        return $this->userId;
    }

    /**
     * @return float
     * @babok FR-300
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-302
     */
    public function amount(): float
    {
        return $this->amount;
    }

    /**
     * @return int
     * @babok FR-300
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-302
     */
    public function quantityWon(): int
    {
        return $this->quantityWon;
    }

    /**
     * @return int[]
     * @babok FR-300
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-302
     */
    public function itemNumbers(): array
    {
        return $this->itemNumbers;
    }

    /**
     * @return float
     * @babok FR-300
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-302
     */
    public function totalPayable(): float
    {
        return $this->amount * $this->quantityWon;
    }
}
