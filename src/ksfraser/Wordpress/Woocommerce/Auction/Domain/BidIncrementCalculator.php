<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Calculates the next valid bid using configured increment ranges.
 *
 * @requirement FR-101
 * @babok FR-101
 */
final class BidIncrementCalculator
{
    /** @var array<int, array{0: float, 1: float|null, 2: float}> */
    private $ranges;

    /**
     * @param array<int, array{min: float, max: float|null, increment: float}> $ranges
     */
    public function __construct(array $ranges)
    {
        $this->ranges = array_map(
            static function (array $range): array {
                return [
                    (float) $range['min'],
                    $range['max'] === null ? null : (float) $range['max'],
                    (float) $range['increment'],
                ];
            },
            $ranges
        );
    }

    /**
     * Calculate the next valid bid using configured increment ranges.
     *
     * @param float $currentBid Current bid amount
     * @return float Next valid bid amount
     * @babok FR-101
     * @requirement FR-101
     */
    public function next_bid(float $currentBid): float
    {
        foreach ($this->ranges as [$min, $max, $increment]) {
            if ($currentBid >= $min && ($max === null || $currentBid < $max)) {
                return $currentBid + $increment;
            }
        }

        return $currentBid;
    }
}
