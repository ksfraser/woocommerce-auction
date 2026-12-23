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

    /**
     * @return self
     * @babok FR-400
     * @requirement FR-400
     */
    public static function open(): self
    {
        return new self(self::OPEN);
    }

    /**
     * @return self
     * @babok FR-400
     * @requirement FR-400
     */
    public static function general(): self
    {
        return new self(self::GENERAL);
    }

    /**
     * @return self
     * @babok FR-400
     * @requirement FR-400
     */
    public static function assigned(): self
    {
        return new self(self::ASSIGNED);
    }

    /**
     * @return bool
     * @babok FR-400
     * @requirement FR-400
     */
    public function isOpen(): bool
    {
        return $this->type === self::OPEN;
    }

    /**
     * @return bool
     * @babok FR-400
     * @requirement FR-400
     */
    public function isGeneral(): bool
    {
        return $this->type === self::GENERAL;
    }

    /**
     * @return bool
     * @babok FR-400
     * @requirement FR-400
     */
    public function isAssigned(): bool
    {
        return $this->type === self::ASSIGNED;
    }

    /**
     * @return string
     * @babok FR-400
     * @requirement FR-400
     */
    public function __toString(): string
    {
        return $this->type;
    }
}
