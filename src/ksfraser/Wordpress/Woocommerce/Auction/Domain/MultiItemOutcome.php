<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Immutable outcome of a multi-item auction: which bidders win how many items,
 * and which specific item numbers each winner received.
 *
 * @requirement FR-300
 * @requirement FR-302
 * @babok FR-300
 * @babok FR-302
 */
final class MultiItemOutcome
{
    /** @var array<int, MultiItemWinner> */
    private $winners;

    /** @var int */
    private $itemsAllocated;

    /** @var int */
    private $remainingItems;

    /** @var bool */
    private $resolved;

    /**
     * @param array<int, MultiItemWinner> $winners
     * @param int $itemsAllocated
     * @param int $remainingItems
     * @param bool $resolved
     * @babok FR-300
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-302
     */
    public function __construct(array $winners, int $itemsAllocated, int $remainingItems, bool $resolved)
    {
        $this->winners = $winners;
        $this->itemsAllocated = $itemsAllocated;
        $this->remainingItems = $remainingItems;
        $this->resolved = $resolved;
    }

    /**
     * @return bool
     * @babok FR-300
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-302
     */
    public function isResolved(): bool
    {
        return $this->resolved;
    }

    /**
     * @return int
     * @babok FR-300
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-302
     */
    public function itemsAllocated(): int
    {
        return $this->itemsAllocated;
    }

    /**
     * @return int
     * @babok FR-300
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-302
     */
    public function remainingItems(): int
    {
        return $this->remainingItems;
    }

    /**
     * @return array<int, MultiItemWinner>
     * @babok FR-300
     * @babok FR-302
     * @requirement FR-300
     * @requirement FR-302
     */
    public function winners(): array
    {
        return $this->winners;
    }
}
