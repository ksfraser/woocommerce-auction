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
     */
    public function __construct(array $winners, int $itemsAllocated, int $remainingItems, bool $resolved)
    {
        $this->winners = $winners;
        $this->itemsAllocated = $itemsAllocated;
        $this->remainingItems = $remainingItems;
        $this->resolved = $resolved;
    }

    public function isResolved(): bool
    {
        return $this->resolved;
    }

    public function itemsAllocated(): int
    {
        return $this->itemsAllocated;
    }

    public function remainingItems(): int
    {
        return $this->remainingItems;
    }

    /**
     * @return array<int, MultiItemWinner>
     */
    public function winners(): array
    {
        return $this->winners;
    }
}
