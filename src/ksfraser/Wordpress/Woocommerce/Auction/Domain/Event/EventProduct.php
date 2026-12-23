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
     * @param int $eventId
     * @param string $name
     * @param string $venue
     * @param string $eventDate
     * @param SeatingType $seatingType
     * @param int $totalTickets
     * @param float $startingBid
     * @param string $currency
     * @param bool $requiresTermsAcceptance
     * @param SeatingClass[] $seatingClasses
     * @babok FR-400
     * @requirement FR-400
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

    /**
     * @param int $eventId
     * @param string $name
     * @param string $venue
     * @param string $eventDate
     * @param int $totalTickets
     * @param float $startingBid
     * @param string $currency
     * @param bool $requiresTermsAcceptance
     * @param array $seatingClasses
     * @return self
     * @babok FR-400
     * @requirement FR-400
     */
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

    /**
     * @param int $eventId
     * @param string $name
     * @param string $venue
     * @param string $eventDate
     * @param int $totalTickets
     * @param float $startingBid
     * @param string $currency
     * @param bool $requiresTermsAcceptance
     * @param array $seatingClasses
     * @return self
     * @babok FR-400
     * @requirement FR-400
     */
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

    /**
     * @param int $eventId
     * @param string $name
     * @param string $venue
     * @param string $eventDate
     * @param int $totalTickets
     * @param float $startingBid
     * @param array $seatingClasses
     * @param string $currency
     * @param bool $requiresTermsAcceptance
     * @return self
     * @babok FR-400
     * @requirement FR-400
     */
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

    /**
     * @return int
     * @babok FR-400
     * @requirement FR-400
     */
    public function eventId(): int
    {
        return $this->eventId;
    }

    /**
     * @return string
     * @babok FR-400
     * @requirement FR-400
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * @return string
     * @babok FR-400
     * @requirement FR-400
     */
    public function venue(): string
    {
        return $this->venue;
    }

    /**
     * @return string
     * @babok FR-400
     * @requirement FR-400
     */
    public function eventDate(): string
    {
        return $this->eventDate;
    }

    /**
     * @return SeatingType
     * @babok FR-400
     * @requirement FR-400
     */
    public function seatingType(): SeatingType
    {
        return $this->seatingType;
    }

    /**
     * @return int
     * @babok FR-400
     * @requirement FR-400
     */
    public function totalTickets(): int
    {
        return $this->totalTickets;
    }

    /**
     * @return float
     * @babok FR-400
     * @requirement FR-400
     */
    public function startingBid(): float
    {
        return $this->startingBid;
    }

    /**
     * @return string
     * @babok FR-400
     * @requirement FR-400
     */
    public function currency(): string
    {
        return $this->currency;
    }

    /**
     * @return bool
     * @babok FR-400
     * @requirement FR-400
     */
    public function requiresTermsAcceptance(): bool
    {
        return $this->requiresTermsAcceptance;
    }

    /**
     * @return SeatingClass[]
     * @babok FR-400
     * @requirement FR-400
     */
    public function seatingClasses(): array
    {
        return $this->seatingClasses;
    }

    /**
     * Total seats across all seating classes (assigned seating only).
     *
     * @return int
     * @babok FR-400
     * @requirement FR-400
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
