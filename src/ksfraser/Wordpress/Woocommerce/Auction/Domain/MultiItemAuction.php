<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Multi-item auction: N identical items available, bidders bid a max amount
 * for a quantity. The highest bids win items up to available stock; the top X
 * bids apply against the X items. A bidder may bid on fewer items than the
 * total. Each item is tracked individually for auditability.
 *
 * Allocation policy (matches specified examples):
 *   1. Sort bids by max amount DESC, then placement order ASC (first bidder at
 *      a given price wins ties).
 *   2. Walk the sorted list; each bidder receives up to their requested
 *      quantity, capped at remaining stock.
 *   3. Item numbers are assigned sequentially (1, 2, 3, ...) so every winner's
 *      specific items are known for audit.
 *
 * Every bidder pays their max bid amount × quantity won.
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

    /** @var array<int, array{bid: MultiBid, order: int}> */
    private $bids = [];

    /** @var int */
    private $nextOrder = 1;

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
            $this->bids[] = array('bid' => $bid, 'order' => $this->nextOrder++);
        }
    }

    public function determineOutcome(): MultiItemOutcome
    {
        $winners = [];
        $remaining = $this->totalItems;
        $nextItem = 1;

        // Sort by amount DESC, then order ASC (first bid at price wins ties).
        $sorted = $this->bids;
        usort(
            $sorted,
            function (array $a, array $b): int {
                if ($a['bid']->amount() !== $b['bid']->amount()) {
                    return $b['bid']->amount() <=> $a['bid']->amount();
                }

                return $a['order'] <=> $b['order'];
            }
        );

        foreach ($sorted as $entry) {
            if ($remaining <= 0) {
                break;
            }

            $bid = $entry['bid'];
            $quantityWon = min($bid->quantity(), $remaining);
            if ($quantityWon > 0) {
                $itemNumbers = range($nextItem, $nextItem + $quantityWon - 1);
                $nextItem += $quantityWon;

                $winners[] = new MultiItemWinner(
                    $bid->userId(),
                    $bid->amount(),
                    $quantityWon,
                    $itemNumbers
                );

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
