<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Event;

/**
 * Seating type for an event product.
 *
 * Open seating: first-come, first-served, no assigned seats.
 * General seating: general admission area, no specific seat assignment.
 * Assigned seating: specific seat numbers assigned per ticket.
 *
 * @requirement FR-400
 * @babok FR-400
 */
final class SeatingType
{
    /** @var string */
    private $type;

    private const OPEN = 'open';
    private const GENERAL = 'general';
    private const ASSIGNED = 'assigned';

    private function __construct(string $type)
    {
        $this->type = $type;
    }

    public static function open(): self
    {
        return new self(self::OPEN);
    }

    public static function general(): self
    {
        return new self(self::GENERAL);
    }

    public static function assigned(): self
    {
        return new self(self::ASSIGNED);
    }

    public function isOpen(): bool
    {
        return $this->type === self::OPEN;
    }

    public function isGeneral(): bool
    {
        return $this->type === self::GENERAL;
    }

    public function isAssigned(): bool
    {
        return $this->type === self::ASSIGNED;
    }

    public function __toString(): string
    {
        return $this->type;
    }
}
