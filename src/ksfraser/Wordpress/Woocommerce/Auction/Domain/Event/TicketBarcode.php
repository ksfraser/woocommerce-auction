<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Event;

/**
 * A unique barcode identifier for an e-ticket.
 *
 * Each ticket has a unique barcode that can be scanned at check-in to
 * verify validity and mark the ticket as used.
 *
 * @requirement FR-401
 * @babok FR-401
 */
final class TicketBarcode
{
    /** @var string */
    private $barcodeId;

    /** @var string */
    private $eventId;

    /** @var string */
    private $value;

    private function __construct(string $barcodeId, string $eventId, string $value)
    {
        if ($barcodeId === '') {
            throw new \InvalidArgumentException('Barcode ID cannot be empty');
        }
        if ($eventId === '') {
            throw new \InvalidArgumentException('Event ID cannot be empty');
        }
        if ($value === '') {
            throw new \InvalidArgumentException('Barcode value cannot be empty');
        }

        $this->barcodeId = $barcodeId;
        $this->eventId = $eventId;
        $this->value = $value;
    }

    /**
     * @param string $ticketReference
     * @param string $eventId
     * @return self
     * @babok FR-401
     * @requirement FR-401
     */
    public static function generate(string $ticketReference, string $eventId): self
    {
        $barcodeId = 'TB-' . $ticketReference;
        $value = $eventId . '|' . $ticketReference . '|' . uniqid('', true);

        return new self($barcodeId, $eventId, $value);
    }

    /**
     * @param string $value
     * @return self
     * @babok FR-401
     * @requirement FR-401
     */
    public static function fromValue(string $value): self
    {
        // Parse: EVENT_ID|TICKET_REF|UNIQUE_SUFFIX
        $parts = explode('|', $value, 3);
        if (count($parts) !== 3) {
            throw new \InvalidArgumentException('Invalid barcode value format');
        }

        return new self(
            'TB-' . $parts[1],
            $parts[0],
            $value
        );
    }

    /**
     * @return string
     * @babok FR-401
     * @requirement FR-401
     */
    public function barcodeId(): string
    {
        return $this->barcodeId;
    }

    /**
     * @return string
     * @babok FR-401
     * @requirement FR-401
     */
    public function eventId(): string
    {
        return $this->eventId;
    }

    /**
     * @return string
     * @babok FR-401
     * @requirement FR-401
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * @return string
     * @babok FR-401
     * @requirement FR-401
     */
    public function __toString(): string
    {
        return $this->value;
    }
}
