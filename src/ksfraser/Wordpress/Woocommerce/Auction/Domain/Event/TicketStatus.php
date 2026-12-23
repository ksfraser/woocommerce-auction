<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Event;

/**
 * Ticket status tracks the lifecycle of a ticket.
 *
 * Pending: ticket purchased but not yet checked in
 * CheckedIn: ticket has been scanned at the door
 * Cancelled: ticket was cancelled before the event
 *
 * @requirement FR-401
 * @babok FR-401
 */
final class TicketStatus
{
    /** @var string */
    private $status;

    private const PENDING = 'pending';
    private const CHECKED_IN = 'checked_in';
    private const CANCELLED = 'cancelled';

    private function __construct(string $status)
    {
        $this->status = $status;
    }

    /**
     * @return self
     * @babok FR-401
     * @requirement FR-401
     */
    public static function pending(): self
    {
        return new self(self::PENDING);
    }

    /**
     * @return self
     * @babok FR-401
     * @requirement FR-401
     */
    public static function checkedIn(): self
    {
        return new self(self::CHECKED_IN);
    }

    /**
     * @return self
     * @babok FR-401
     * @requirement FR-401
     */
    public static function cancelled(): self
    {
        return new self(self::CANCELLED);
    }

    /**
     * @return bool
     * @babok FR-401
     * @requirement FR-401
     */
    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    /**
     * @return bool
     * @babok FR-401
     * @requirement FR-401
     */
    public function isCheckedIn(): bool
    {
        return $this->status === self::CHECKED_IN;
    }

    /**
     * @return bool
     * @babok FR-401
     * @requirement FR-401
     */
    public function isCancelled(): bool
    {
        return $this->status === self::CANCELLED;
    }

    /**
     * @return string
     * @babok FR-401
     * @requirement FR-401
     */
    public function __toString(): string
    {
        return $this->status;
    }
}
