<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Event;

/**
 * A ticket for an event auction product.
 *
 * Each ticket represents a purchased seat (or general admission spot)
 * for a specific event. Tickets have a unique barcode for check-in,
 * track check-in status, and support terms and conditions acceptance.
 *
 * @requirement FR-401
 * @babok FR-401
 *
 * Class Relationships:
 *   Ticket --uses--> TicketBarcode
 *   Ticket --uses--> TicketStatus
 */
final class Ticket
{
    /** @var int */
    private $ticketId;

    /** @var int */
    private $eventId;

    /** @var int */
    private $bidderUserId;

    /** @var string|null */
    private $seatNumber;

    /** @var string|null */
    private $seatingClass;

    /** @var float */
    private $ticketPrice;

    /** @var TicketBarcode */
    private $barcode;

    /** @var string */
    private $guestName;

    /** @var string */
    private $guestEmail;

    /** @var TicketStatus */
    private $status;

    /** @var string|null */
    private $checkedInAt;

    /** @var string|null */
    private $scannedBy;

    /** @var string|null */
    private $cancelledAt;

    /** @var string */
    private $purchasedAt;

    /** @var bool */
    private $termsAccepted;

    /** @var string|null */
    private $termsAcceptedAt;

    /**
     * @param int $ticketId
     * @param int $eventId
     * @param int $bidderUserId
     * @param ?string $seatNumber
     * @param ?string $seatingClass
     * @param float $ticketPrice
     * @param TicketBarcode $barcode
     * @param string $guestName
     * @param string $guestEmail
     * @babok FR-401
     * @requirement FR-401
     */
    private function __construct(
        int $ticketId,
        int $eventId,
        int $bidderUserId,
        ?string $seatNumber,
        ?string $seatingClass,
        float $ticketPrice,
        TicketBarcode $barcode,
        string $guestName,
        string $guestEmail
    ) {
        if ($ticketId <= 0) {
            throw new \InvalidArgumentException('Ticket ID must be positive');
        }
        if ($eventId <= 0) {
            throw new \InvalidArgumentException('Event ID must be positive');
        }
        if ($bidderUserId <= 0) {
            throw new \InvalidArgumentException('Bidder user ID must be positive');
        }
        if ($ticketPrice < 0) {
            throw new \InvalidArgumentException('Ticket price cannot be negative');
        }
        if ($guestName === '') {
            throw new \InvalidArgumentException('Guest name cannot be empty');
        }
        if ($guestEmail === '') {
            throw new \InvalidArgumentException('Guest email cannot be empty');
        }

        // Assigned seating requires both seat number and seating class
        if ($seatNumber !== null && $seatingClass === null) {
            throw new \InvalidArgumentException('Assigned seating ticket requires a seating class');
        }
        if ($seatNumber === null && $seatingClass !== null) {
            throw new \InvalidArgumentException('Assigned seating ticket requires a seat number');
        }

        $this->ticketId = $ticketId;
        $this->eventId = $eventId;
        $this->bidderUserId = $bidderUserId;
        $this->seatNumber = $seatNumber;
        $this->seatingClass = $seatingClass;
        $this->ticketPrice = $ticketPrice;
        $this->barcode = $barcode;
        $this->guestName = $guestName;
        $this->guestEmail = $guestEmail;
        $this->status = TicketStatus::pending();
        $this->checkedInAt = null;
        $this->scannedBy = null;
        $this->cancelledAt = null;
        $this->purchasedAt = date('Y-m-d H:i:s');
        $this->termsAccepted = false;
        $this->termsAcceptedAt = null;
    }

    /**
     * @param int $ticketId
     * @param int $eventId
     * @param int $bidderUserId
     * @param ?string $seatNumber
     * @param ?string $seatingClass
     * @param float $ticketPrice
     * @param TicketBarcode $barcode
     * @param string $guestName
     * @param string $guestEmail
     * @return self
     * @babok FR-401
     * @requirement FR-401
     */
    public static function create(
        int $ticketId,
        int $eventId,
        int $bidderUserId,
        ?string $seatNumber,
        ?string $seatingClass,
        float $ticketPrice,
        TicketBarcode $barcode,
        string $guestName,
        string $guestEmail
    ): self {
        return new self(
            $ticketId, $eventId, $bidderUserId,
            $seatNumber, $seatingClass,
            $ticketPrice, $barcode,
            $guestName, $guestEmail
        );
    }

    /**
     * @return int
     * @babok FR-401
     * @requirement FR-401
     */
    public function ticketId(): int
    {
        return $this->ticketId;
    }

    /**
     * @return int
     * @babok FR-401
     * @requirement FR-401
     */
    public function eventId(): int
    {
        return $this->eventId;
    }

    /**
     * @return int
     * @babok FR-401
     * @requirement FR-401
     */
    public function bidderUserId(): int
    {
        return $this->bidderUserId;
    }

    /**
     * @return ?string
     * @babok FR-401
     * @requirement FR-401
     */
    public function seatNumber(): ?string
    {
        return $this->seatNumber;
    }

    /**
     * @return ?string
     * @babok FR-401
     * @requirement FR-401
     */
    public function seatingClass(): ?string
    {
        return $this->seatingClass;
    }

    /**
     * @return float
     * @babok FR-401
     * @requirement FR-401
     */
    public function ticketPrice(): float
    {
        return $this->ticketPrice;
    }

    /**
     * @return TicketBarcode
     * @babok FR-401
     * @requirement FR-401
     */
    public function barcode(): TicketBarcode
    {
        return $this->barcode;
    }

    /**
     * @return string
     * @babok FR-401
     * @requirement FR-401
     */
    public function guestName(): string
    {
        return $this->guestName;
    }

    /**
     * @return string
     * @babok FR-401
     * @requirement FR-401
     */
    public function guestEmail(): string
    {
        return $this->guestEmail;
    }

    /**
     * @return TicketStatus
     * @babok FR-401
     * @requirement FR-401
     */
    public function status(): TicketStatus
    {
        return $this->status;
    }

    /**
     * @return ?string
     * @babok FR-401
     * @requirement FR-401
     */
    public function checkedInAt(): ?string
    {
        return $this->checkedInAt;
    }

    /**
     * @return ?string
     * @babok FR-401
     * @requirement FR-401
     */
    public function scannedBy(): ?string
    {
        return $this->scannedBy;
    }

    /**
     * @return ?string
     * @babok FR-401
     * @requirement FR-401
     */
    public function cancelledAt(): ?string
    {
        return $this->cancelledAt;
    }

    /**
     * @return string
     * @babok FR-401
     * @requirement FR-401
     */
    public function purchasedAt(): string
    {
        return $this->purchasedAt;
    }

    /**
     * @return bool
     * @babok FR-401
     * @requirement FR-401
     */
    public function termsAccepted(): bool
    {
        return $this->termsAccepted;
    }

    /**
     * @return ?string
     * @babok FR-401
     * @requirement FR-401
     */
    public function termsAcceptedAt(): ?string
    {
        return $this->termsAcceptedAt;
    }

    /**
     * @param string $scannerId
     * @return self
     * @babok FR-401
     * @requirement FR-401
     */
    public function checkIn(string $scannerId): self
    {
        if (!$this->status->isPending()) {
            throw new \LogicException('Cannot check in a ticket that is not pending');
        }

        $new = clone $this;
        $new->status = TicketStatus::checkedIn();
        $new->checkedInAt = date('Y-m-d H:i:s');
        $new->scannedBy = $scannerId;

        return $new;
    }

    /**
     * @return self
     * @babok FR-401
     * @requirement FR-401
     */
    public function cancel(): self
    {
        if (!$this->status->isPending()) {
            throw new \LogicException('Cannot cancel a ticket that is not pending');
        }

        $new = clone $this;
        $new->status = TicketStatus::cancelled();
        $new->cancelledAt = date('Y-m-d H:i:s');

        return $new;
    }

    /**
     * @param string $acceptedAt
     * @return self
     * @babok FR-401
     * @requirement FR-401
     */
    public function acceptTerms(string $acceptedAt): self
    {
        if ($this->termsAccepted) {
            throw new \LogicException('Terms have already been accepted');
        }

        $new = clone $this;
        $new->termsAccepted = true;
        $new->termsAcceptedAt = $acceptedAt;

        return $new;
    }
}
