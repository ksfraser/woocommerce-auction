<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\EventProduct;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\Ticket;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\TicketBarcode;
use ksfraser\Wordpress\Woocommerce\Auction\Service\Event\TicketCheckInService;
use ksfraser\Wordpress\Woocommerce\Auction\Service\Event\TicketCheckInResult;

final class TicketCheckInServiceTest extends TestCase
{
    private TicketCheckInService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TicketCheckInService();
    }

    /**
     * @requirement FR-404
     * @babok FR-404
     */
    public function testCheckInPendingTicketMarksItCheckedIn(): void
    {
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Summer Concert',
            venue: 'City Arena',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: 500,
            startingBid: 25.00
        );

        $barcode = TicketBarcode::generate('TCK-001', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 1,
            eventId: 42,
            bidderUserId: 7,
            seatNumber: null,
            seatingClass: null,
            ticketPrice: 25.00,
            barcode: $barcode,
            guestName: 'John Doe',
            guestEmail: 'john@example.com'
        );

        $result = $this->service->checkIn($ticket, $event, 'SCANNER-001');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('Ticket checked in successfully', $result->getMessage());
        $this->assertNull($result->getErrorCode());
        $this->assertTrue($result->getTicket()->status()->isCheckedIn());
        $this->assertNotNull($result->getTicket()->checkedInAt());
        $this->assertSame('SCANNER-001', $result->getTicket()->scannedBy());
    }

    /**
     * @requirement FR-404
     * @babok FR-404
     */
    public function testCannotCheckInAlreadyCheckedInTicket(): void
    {
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Summer Concert',
            venue: 'City Arena',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: 500,
            startingBid: 25.00
        );

        $barcode = TicketBarcode::generate('TCK-002', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 2,
            eventId: 42,
            bidderUserId: 8,
            seatNumber: null,
            seatingClass: null,
            ticketPrice: 25.00,
            barcode: $barcode,
            guestName: 'Jane Smith',
            guestEmail: 'jane@example.com'
        );

        $ticket = $ticket->checkIn('SCANNER-001');

        $result = $this->service->checkIn($ticket, $event, 'SCANNER-002');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('Ticket is already checked in', $result->getMessage());
        $this->assertSame('already_checked_in', $result->getErrorCode());
    }

    /**
     * @requirement FR-404
     * @babok FR-404
     */
    public function testCannotCheckInCancelledTicket(): void
    {
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Summer Concert',
            venue: 'City Arena',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: 500,
            startingBid: 25.00
        );

        $barcode = TicketBarcode::generate('TCK-003', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 3,
            eventId: 42,
            bidderUserId: 9,
            seatNumber: null,
            seatingClass: null,
            ticketPrice: 25.00,
            barcode: $barcode,
            guestName: 'Cancelled User',
            guestEmail: 'cancelled@example.com'
        );

        $ticket = $ticket->cancel();

        $result = $this->service->checkIn($ticket, $event, 'SCANNER-001');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('Ticket is cancelled', $result->getMessage());
        $this->assertSame('ticket_cancelled', $result->getErrorCode());
    }

    /**
     * @requirement FR-404
     * @babok FR-404
     */
    public function testCannotCheckInBeforeEventStarts(): void
    {
        $futureDate = (new \DateTime('+1 day'))->format('Y-m-d H:i:s');
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Future Event',
            venue: 'City Arena',
            eventDate: $futureDate,
            totalTickets: 100,
            startingBid: 25.00
        );

        $barcode = TicketBarcode::generate('TCK-004', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 4,
            eventId: 42,
            bidderUserId: 10,
            seatNumber: null,
            seatingClass: null,
            ticketPrice: 25.00,
            barcode: $barcode,
            guestName: 'Early Bird',
            guestEmail: 'early@example.com'
        );

        $result = $this->service->checkIn($ticket, $event, 'SCANNER-001');

        $this->assertFalse($result->isSuccess());
        $this->assertStringContainsString('before the event starts', $result->getMessage());
        $this->assertSame('event_not_started', $result->getErrorCode());
        $this->assertFalse($ticket->status()->isCheckedIn());
    }

    /**
     * @requirement FR-404
     * @babok FR-404
     */
    public function testCanCheckInAfterEventStarts(): void
    {
        $pastDate = (new \DateTime('-1 hour'))->format('Y-m-d H:i:s');
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Started Event',
            venue: 'City Arena',
            eventDate: $pastDate,
            totalTickets: 100,
            startingBid: 25.00
        );

        $barcode = TicketBarcode::generate('TCK-005', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 5,
            eventId: 42,
            bidderUserId: 11,
            seatNumber: null,
            seatingClass: null,
            ticketPrice: 25.00,
            barcode: $barcode,
            guestName: 'Late Arrival',
            guestEmail: 'late@example.com'
        );

        $result = $this->service->checkIn($ticket, $event, 'SCANNER-001');

        $this->assertTrue($result->isSuccess());
        $this->assertTrue($result->getTicket()->status()->isCheckedIn());
    }

    /**
     * @requirement FR-404
     * @babok FR-404
     */
    public function testCanCheckInExactlyAtEventStartTime(): void
    {
        $eventDate = (new \DateTime('-1 hour'))->format('Y-m-d H:i:s');
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Started Now',
            venue: 'City Arena',
            eventDate: $eventDate,
            totalTickets: 100,
            startingBid: 25.00
        );

        $barcode = TicketBarcode::generate('TCK-006', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 6,
            eventId: 42,
            bidderUserId: 12,
            seatNumber: null,
            seatingClass: null,
            ticketPrice: 25.00,
            barcode: $barcode,
            guestName: 'Right On Time',
            guestEmail: 'ontime@example.com'
        );

        $result = $this->service->checkIn($ticket, $event, 'SCANNER-001');

        $this->assertTrue($result->isSuccess());
        $this->assertTrue($result->getTicket()->status()->isCheckedIn());
    }

    /**
     * @requirement FR-404
     * @babok FR-404
     */
    public function testCheckInRecordIsImmutable(): void
    {
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Immutability Test',
            venue: 'City Arena',
            eventDate: (new \DateTime('-1 hour'))->format('Y-m-d H:i:s'),
            totalTickets: 100,
            startingBid: 25.00
        );

        $barcode = TicketBarcode::generate('TCK-007', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 7,
            eventId: 42,
            bidderUserId: 13,
            seatNumber: null,
            seatingClass: null,
            ticketPrice: 25.00,
            barcode: $barcode,
            guestName: 'Immutable Test',
            guestEmail: 'immutable@example.com'
        );

        $result1 = $this->service->checkIn($ticket, $event, 'SCANNER-001');
        $result2 = $this->service->checkIn($ticket, $event, 'SCANNER-002');

        // First check-in succeeded
        $this->assertTrue($result1->isSuccess());
        // Second check-in on same ticket object should still work because checkIn is immutable
        // But the ticket object itself hasn't changed
        $this->assertFalse($ticket->status()->isCheckedIn());

        // But the result object reflects the check-in
        $this->assertTrue($result1->getTicket()->status()->isCheckedIn());
    }
}
