<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Event;

/**
 * An event product for auction-based ticket sales.
 *
 * Supports three seating types:
 *   - Open seating: first-come, first-served, no assigned seats
 *   - General seating: general admission area, no specific seat assignment
 *   - Assigned seating: specific seat numbers assigned per ticket, with
 *     seating classes (VIP, General, Budget, etc.)
 *
 * @requirement FR-400
 * @babok FR-400
 *
 * Class Relationships:
 *   EventProduct --uses--> SeatingType
 *   EventProduct --uses--> SeatingClass[] (assigned seating only)
 */
final class EventProduct
{
    /** @var int */
    private $eventId;

    /** @var string */
    private $name;

    /** @var string */
    private $venue;

    /** @var string */
    private $eventDate;

    /** @var SeatingType */
    private $seatingType;

    /** @var int */
    private $totalTickets;

    /** @var float */
    private $startingBid;

    /** @var string */
    private $currency;

    /** @var bool */
    private $requiresTermsAcceptance;

    /** @var SeatingClass[] */
    private $seatingClasses;

    /**
     * @param int           $eventId          Event product ID
     * @param string        $name             Event name
     * @param string        $venue            Venue name
     * @param string        $eventDate        Event date/time (Y-m-d H:i:s)
     * @param SeatingType   $seatingType      Seating type
     * @param int           $totalTickets     Total tickets available
     * @param float         $startingBid      Starting bid price
     * @param string        $currency         Currency code (e.g., USD)
     * @param bool          $requiresTermsAcceptance Whether T&C acceptance required
     * @param SeatingClass[] $seatingClasses   Seating classes (assigned seating only)
     */
    private function __construct(
        int $eventId,
        string $name,
        string $venue,
        string $eventDate,
        SeatingType $seatingType,
        int $totalTickets,
        float $startingBid,
        string $currency = 'USD',
        bool $requiresTermsAcceptance = false,
        array $seatingClasses = []
    ) {
        if ($eventId <= 0) {
            throw new \InvalidArgumentException('Event ID must be positive');
        }
        if ($name === '') {
            throw new \InvalidArgumentException('Event name cannot be empty');
        }
        if ($venue === '') {
            throw new \InvalidArgumentException('Venue cannot be empty');
        }
        if ($eventDate === '') {
            throw new \InvalidArgumentException('Event date cannot be empty');
        }
        if ($totalTickets < 0) {
            throw new \InvalidArgumentException('Total tickets cannot be negative');
        }
        if ($startingBid < 0) {
            throw new \InvalidArgumentException('Starting bid cannot be negative');
        }

        // Assigned seating requires seating classes; open/general seating ignores them
        if ($seatingType->isAssigned() && empty($seatingClasses)) {
            throw new \InvalidArgumentException('Assigned seating requires at least one seating class');
        }
        if (!$seatingType->isAssigned() && !empty($seatingClasses)) {
            // Seating classes are ignored for open/general seating
            $seatingClasses = [];
        }

        $this->eventId = $eventId;
        $this->name = $name;
        $this->venue = $venue;
        $this->eventDate = $eventDate;
        $this->seatingType = $seatingType;
        $this->totalTickets = $totalTickets;
        $this->startingBid = $startingBid;
        $this->currency = $currency;
        $this->requiresTermsAcceptance = $requiresTermsAcceptance;
        $this->seatingClasses = $seatingClasses;
    }

    public static function openSeating(
        int $eventId,
        string $name,
        string $venue,
        string $eventDate,
        int $totalTickets,
        float $startingBid,
        string $currency = 'USD',
        bool $requiresTermsAcceptance = false,
        array $seatingClasses = []
    ): self {
        return new self(
            $eventId, $name, $venue, $eventDate,
            SeatingType::open(),
            $totalTickets, $startingBid, $currency, $requiresTermsAcceptance, $seatingClasses
        );
    }

    public static function generalSeating(
        int $eventId,
        string $name,
        string $venue,
        string $eventDate,
        int $totalTickets,
        float $startingBid,
        string $currency = 'USD',
        bool $requiresTermsAcceptance = false,
        array $seatingClasses = []
    ): self {
        return new self(
            $eventId, $name, $venue, $eventDate,
            SeatingType::general(),
            $totalTickets, $startingBid, $currency, $requiresTermsAcceptance, $seatingClasses
        );
    }

    public static function assignedSeating(
        int $eventId,
        string $name,
        string $venue,
        string $eventDate,
        int $totalTickets,
        float $startingBid,
        array $seatingClasses,
        string $currency = 'USD',
        bool $requiresTermsAcceptance = false
    ): self {
        return new self(
            $eventId, $name, $venue, $eventDate,
            SeatingType::assigned(),
            $totalTickets, $startingBid, $currency, $requiresTermsAcceptance, $seatingClasses
        );
    }

    public function eventId(): int
    {
        return $this->eventId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function venue(): string
    {
        return $this->venue;
    }

    public function eventDate(): string
    {
        return $this->eventDate;
    }

    public function seatingType(): SeatingType
    {
        return $this->seatingType;
    }

    public function totalTickets(): int
    {
        return $this->totalTickets;
    }

    public function startingBid(): float
    {
        return $this->startingBid;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function requiresTermsAcceptance(): bool
    {
        return $this->requiresTermsAcceptance;
    }

    /**
     * @return SeatingClass[]
     */
    public function seatingClasses(): array
    {
        return $this->seatingClasses;
    }

    /**
     * Total seats across all seating classes (assigned seating only).
     *
     * @return int
     */
    public function seatingClassCapacity(): int
    {
        if (!$this->seatingType->isAssigned()) {
            return 0;
        }

        $total = 0;
        foreach ($this->seatingClasses as $class) {
            $total += $class->totalSeats();
        }

        return $total;
    }
}
