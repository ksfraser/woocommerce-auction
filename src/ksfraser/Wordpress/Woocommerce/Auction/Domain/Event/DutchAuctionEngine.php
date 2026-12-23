<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Event;

/**
 * Dutch auction engine: determines auction outcome at any point in time.
 *
 * Auction logic:
 *   1. Current price = startPrice - floor((now - startTime) / interval) * decrementAmount
   *    Price never goes below floorPrice
 *  2. Sort bidders by maxBid DESC, then placedAt ASC (first at price wins ties)
   3. First bidder whose maxBid >= currentPrice wins at currentPrice
   4. If price <= floorPrice and no winner, auction ends unsold
   5. Otherwise auction is still ongoing
 *
 * @requirement FR-406
 * @babok FR-406
 */
/* Class Relationships:
 *   DutchAuctionEngine --uses--> DutchAuction
 *   DutchAuctionEngine --uses--> DutchBid[]
 *   DutchAuctionEngine --creates--> DutchAuctionOutcome
 */
final class DutchAuctionEngine
{
    /**
     * Determine Dutch auction outcome at a point in time.
     *
     * @param DutchAuction $auction The Dutch auction
     * @param array $bids Array of DutchBid objects
     * @param \DateTimeInterface $now Current time
     * @return DutchAuctionOutcome
     * @babok FR-406
     * @requirement FR-406
     */
    public function determineOutcome(DutchAuction $auction, array $bids, \DateTimeInterface $now): DutchAuctionOutcome
    {
        $currentPrice = $this->calculateCurrentPrice($auction, $now);

        // Sort bidders: highest maxBid first, then placedAt ASC (first at price wins ties)
        usort($bids, function (DutchBid $a, DutchBid $b): int {
            if ($a->maxBid() !== $b->maxBid()) {
                return $b->maxBid() <=> $a->maxBid(); // DESC by maxBid
            }
            return $a->placedAt() <=> $b->placedAt(); // ASC by placedAt
        });

        // Find first bidder whose maxBid >= currentPrice
        foreach ($bids as $bid) {
            if ($bid->maxBid() >= $currentPrice) {
                return DutchAuctionOutcome::won(
                    winnerUserId: $bid->userId(),
                    winningBid: $currentPrice,
                    currentPrice: $currentPrice,
                    reserveMet: true
                );
            }
        }

        // No bidder's max bid >= current price
        if ($currentPrice <= $auction->floorPrice()) {
            // Price hit floor with no winner
            return DutchAuctionOutcome::endedNoWinner(
                currentPrice: $currentPrice,
                reserveMet: false
            );
        }

        // Price hasn't reached floor yet, auction still ongoing
        return DutchAuctionOutcome::ongoing(
            currentPrice: $currentPrice,
            reserveMet: false
        );
    }

    /**
     * Calculate current price based on time elapsed since start.
     *
     * @param DutchAuction $auction The Dutch auction
     * @param \DateTimeInterface $now Current time
     * @return float
     * @babok FR-406
     * @requirement FR-406
     */
    private function calculateCurrentPrice(DutchAuction $auction, \DateTimeInterface $now): float
    {
        $intervalSeconds = $auction->decrementIntervalSeconds();
        $decrementAmount = $auction->decrementAmount();

        $elapsedSeconds = $now->getTimestamp() - $auction->startTime()->getTimestamp();
        if ($elapsedSeconds < 0) {
            return $auction->startPrice();
        }

        $decrementCount = (int) floor($elapsedSeconds / $intervalSeconds);
        $decrementTotal = $decrementCount * $decrementAmount;

        $currentPrice = $auction->startPrice() - $decrementTotal;

        return max($currentPrice, $auction->floorPrice());
    }
}
