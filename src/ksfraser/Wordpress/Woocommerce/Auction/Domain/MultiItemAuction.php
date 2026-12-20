<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Multi-item auction: N identical items available, bidders bid on a quantity.
 * The highest bids win items up to available stock; the top X bids apply
 * against the X items. A bidder may bid on fewer items than the total.
 *
 * @requirement FR-300
 * @requirement FR-301
 * @requirement FR-302
 * @babok FR-300
 * @babok FR-301
 * @babok FR-302
 *
 * Class Relationships:
 *   MultiItemAuction --uses--> MultiBid
 *   MultiItemAuction --creates--> MultiItemOutcome, MultiItemWinner
 */
final class MultiItemAuction
{
    /** @var int */
    private $totalItems;

    /** @var array<int, MultiBid> */
    private $bids = [];

    public function __construct(int $totalItems)
    {
        if ($totalItems < 0) {
            throw new \InvalidArgumentException('Total items cannot be negative');
        }

        $this->totalItems = $totalItems;
    }

    public function placeBid(MultiBid $bid): void
    {
        if ($bid->quantity() > 0) {
            $this->bids[] = $bid;
        }
    }

    public function determineOutcome(): MultiItemOutcome
    {
        $winners = [];
        $remaining = $this->totalItems;

        // Highest bid amount wins first (uniform price per bidder's own amount).
        $sorted = $this->bids;
        usort(
            $sorted,
            function (MultiBid $a, MultiBid $b) {
                return $b->amount() <=> $a->amount();
            }
        );

        foreach ($sorted as $bid) {
            if ($remaining <= 0) {
                break;
            }

            $quantityWon = min($bid->quantity(), $remaining);
            if ($quantityWon > 0) {
                $winners[] = new MultiItemWinner($bid->userId(), $bid->amount(), $quantityWon);
                $remaining -= $quantityWon;
            }
        }

        $itemsAllocated = $this->totalItems - $remaining;

        return new MultiItemOutcome(
            $winners,
            $itemsAllocated,
            $remaining,
            count($winners) > 0
        );
    }

    public function totalItems(): int
    {
        return $this->totalItems;
    }
}
