<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Computes auction lifecycle state (started / closed / non-started).
 *
 * Pure domain logic: no WordPress globals. Time and product meta are injected
 * so the class is unit-testable without a WP/WC runtime.
 *
 * @requirement BR-003
 * @requirement FR-005
 * @babok BR-003
 * @babok FR-005
 */
final class AuctionLifecycle
{
    /** @var int */
    private $now;

    /** @var callable */
    private $getMeta;

    /**
     * @param int $now           Current unix timestamp (injected clock).
     * @param callable $getMeta  callable(string $key): ?string product meta reader.
     */
    public function __construct(int $now, callable $getMeta)
    {
        $this->now = $now;
        $this->getMeta = $getMeta;
    }

    public function is_start(): bool
    {
        $startTime = $this->meta('_yith_auction_for');

        if ($startTime === null || $startTime === '') {
            return true;
        }

        return (int) $startTime <= $this->now;
    }

    public function is_closed(): bool
    {
        $endTime = $this->meta('_yith_auction_to');

        if ($endTime === null || $endTime === '') {
            return true;
        }

        return (int) $endTime <= $this->now;
    }

    public function get_auction_status(): string
    {
        if ($this->is_start() && !$this->is_closed()) {
            return 'started';
        }

        if ($this->is_closed()) {
            return 'finished';
        }

        return 'non-started';
    }

    private function meta(string $key): ?string
    {
        return ($this->getMeta)($key);
    }
}
