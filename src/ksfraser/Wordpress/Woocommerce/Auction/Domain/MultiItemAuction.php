<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Multi-item auction: N identical items sold sequentially via per-item escalating
 * (English) auctions. Each item is sold to the active bidder with the highest max
 * bid at their max bid price (or starting price if only one active bidder).
 * Bidders drop out after reaching their max quantity. Every item won is tracked
 * individually (item number) for auditability.
 *
 * Allocation policy:
 *   1. Items sold sequentially 1..N.
 *   2. For each item, active bidders (remaining qty > 0) participate.
 *   3. Winner = active bidder with highest max bid.
 *   4. Price = winner's max bid if ≥2 active bidders, else starting price.
 *   5. Winner's remaining qty decrements by 1.
 *
 * Every bidder pays their max bid × quantity won.
 *
 * @requirement FR-300
 * @requirement FR-301
 * @requirement FR-302
 * @babok FR-300
 * @babok FR-301
 * @babok FR-302
 *
 * Class Relationships:
 *   MultiItemAuction --uses--> BidderBid
 *   MultiItemAuction --creates--> MultiItemOutcome, MultiItemWinner
 */
final class MultiItemAuction
{
    /** @var int */
    private $totalItems;

    /** @var float */
    private $startingPrice;

    /** @var array<int, BidderBid> */
    private $bidders = [];

    /** @var array<int, int> */
    private $remainingQty = [];

    /**
     * @param int $totalItems
     * @param float $startingPrice
     * @babok FR-300
     * @babok FR-301
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-301
     * @requirement FR-302
     */
    public function __construct(int $totalItems, float $startingPrice)
    {
        if ($totalItems < 0) {
            throw new \InvalidArgumentException('Total items cannot be negative');
        }
        if ($startingPrice < 0) {
            throw new \InvalidArgumentException('Starting price cannot be negative');
        }

        $this->totalItems = $totalItems;
        $this->startingPrice = $startingPrice;
    }

    /**
     * @param BidderBid $bid
     * @return void
     * @babok FR-300
     * @babok FR-301
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-301
     * @requirement FR-302
     */
    public function addBidderBid(BidderBid $bid): void
    {
        if ($bid->maxQuantity() === 0) {
            return; // zero-quantity bidders are ignored
        }

        $this->bidders[$bid->userId()] = $bid;
        $this->remainingQty[$bid->userId()] = $bid->maxQuantity();
    }

    /**
     * @return MultiItemOutcome
     * @babok FR-300
     * @babok FR-301
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-301
     * @requirement FR-302
     */
    public function determineOutcome(): MultiItemOutcome
    {
        $winners = [];
        $remainingItems = $this->totalItems;
        $nextItem = 1;

        for ($item = 1; $item <= $this->totalItems && $remainingItems > 0; $item++) {
            // Find active bidders (remaining qty > 0)
            $active = [];
            foreach ($this->bidders as $userId => $bid) {
                if ($this->remainingQty[$userId] > 0) {
                    $active[$userId] = $bid;
                }
            }

            if (empty($active)) {
                break; // no one left to bid
            }

            // Find highest max bid among active bidders
            $winnerUserId = null;
            $winnerMaxBid = -1.0;
            foreach ($active as $userId => $bid) {
                if ($bid->maxBid() > $winnerMaxBid) {
                    $winnerMaxBid = $bid->maxBid();
                    $winnerUserId = $userId;
                }
            }

            // Price: winner's max bid if multiple active bidders, else starting price
            $price = count($active) > 1 ? $winnerMaxBid : $this->startingPrice;

            $this->remainingQty[$winnerUserId]--;
            $remainingItems--;

            // Record item number for this winner
            if (!isset($winners[$winnerUserId])) {
                $winners[$winnerUserId] = new MultiItemWinner(
                    $winnerUserId,
                    $price,
                    0,
                    []
                );
            }

            // Rebuild immutable winner with incremented quantity and new item number
            $existing = $winners[$winnerUserId];
            $itemNumbers = $existing->itemNumbers();
            $itemNumbers[] = $item;
            $winners[$winnerUserId] = new MultiItemWinner(
                $existing->userId(),
                $existing->amount(),
                $existing->quantityWon() + 1,
                $itemNumbers
            );
        }

        $itemsAllocated = $this->totalItems - $remainingItems;

        return new MultiItemOutcome(
            array_values($winners),
            $itemsAllocated,
            $remainingItems,
            $itemsAllocated > 0
        );
    }

    /**
     * @return int
     * @babok FR-300
     * @babok FR-301
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-301
     * @requirement FR-302
     */
    public function totalItems(): int
    {
        return $this->totalItems;
    }

    /**
     * @return float
     * @babok FR-300
     * @babok FR-301
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-301
     * @requirement FR-302
     */
    public function startingPrice(): float
    {
        return $this->startingPrice;
    }
}
