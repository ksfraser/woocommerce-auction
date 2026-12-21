<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\Ticket;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\TicketStatus;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\TicketBarcode;

final class TicketTest extends TestCase
{
    /**
     * @requirement FR-401
     * @babok FR-401
     */
    public function testCreatesAssignedSeatingTicket(): void
    {
        $barcode = TicketBarcode::generate('TCK-001', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 1,
            eventId: 42,
            bidderUserId: 7,
            seatNumber: 'A-101',
            seatingClass: 'VIP',
            ticketPrice: 150.00,
            barcode: $barcode,
            guestName: 'John Doe',
            guestEmail: 'john@example.com'
        );

        $this->assertSame(1, $ticket->ticketId());
        $this->assertSame(42, $ticket->eventId());
        $this->assertSame(7, $ticket->bidderUserId());
        $this->assertSame('A-101', $ticket->seatNumber());
        $this->assertSame('VIP', $ticket->seatingClass());
        $this->assertSame(150.00, $ticket->ticketPrice());
        $this->assertSame($barcode, $ticket->barcode());
        $this->assertSame('John Doe', $ticket->guestName());
        $this->assertSame('john@example.com', $ticket->guestEmail());
        $this->assertTrue($ticket->status()->isPending());
        $this->assertFalse($ticket->status()->isCheckedIn());
        $this->assertFalse($ticket->status()->isCancelled());
        $this->assertFalse($ticket->termsAccepted());
        $this->assertNull($ticket->checkedInAt());
        $this->assertNotNull($ticket->purchasedAt());
    }

    /**
     * @requirement FR-401
     * @babok FR-401
     */
    public function testCreatesOpenSeatingTicketWithoutSeatNumber(): void
    {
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

        $this->assertNull($ticket->seatNumber());
        $this->assertNull($ticket->seatingClass());
        $this->assertTrue($ticket->status()->isPending());
    }

    /**
     * @requirement FR-401
     * @babok FR-401
     */
    public function testCheckInMarksTicketAsCheckedIn(): void
    {
        $barcode = TicketBarcode::generate('TCK-003', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 3,
            eventId: 42,
            bidderUserId: 9,
            seatNumber: 'B-205',
            seatingClass: 'General',
            ticketPrice: 75.00,
            barcode: $barcode,
            guestName: 'Bob Wilson',
            guestEmail: 'bob@example.com'
        );

        $checkedInTicket = $ticket->checkIn('SCANNER-001');

        $this->assertTrue($checkedInTicket->status()->isCheckedIn());
        $this->assertFalse($checkedInTicket->status()->isPending());
        $this->assertNotNull($checkedInTicket->checkedInAt());
        $this->assertSame('SCANNER-001', $checkedInTicket->scannedBy());
    }

    /**
     * @requirement FR-401
     * @babok FR-401
     */
    public function testCannotCheckInAlreadyCheckedInTicket(): void
    {
        $barcode = TicketBarcode::generate('TCK-004', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 4,
            eventId: 42,
            bidderUserId: 10,
            seatNumber: null,
            seatingClass: null,
            ticketPrice: 25.00,
            barcode: $barcode,
            guestName: 'Alice',
            guestEmail: 'alice@example.com'
        );

        $checkedIn = $ticket->checkIn('SCANNER-001');

        $this->expectException(\LogicException::class);
        $checkedIn->checkIn('SCANNER-002');
    }

    /**
     * @requirement FR-401
     * @babok FR-401
     */
    public function testCannotCheckInCancelledTicket(): void
    {
        $barcode = TicketBarcode::generate('TCK-005', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 5,
            eventId: 42,
            bidderUserId: 11,
            seatNumber: null,
            seatingClass: null,
            ticketPrice: 25.00,
            barcode: $barcode,
            guestName: 'Cancelled User',
            guestEmail: 'cancelled@example.com'
        );

        $cancelled = $ticket->cancel();
        $this->assertTrue($cancelled->status()->isCancelled());

        $this->expectException(\LogicException::class);
        $cancelled->checkIn('SCANNER-001');
    }

    /**
     * @requirement FR-401
     * @babok FR-401
     */
    public function testCanCancelPendingTicket(): void
    {
        $barcode = TicketBarcode::generate('TCK-006', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 6,
            eventId: 42,
            bidderUserId: 12,
            seatNumber: 'C-301',
            seatingClass: 'VIP',
            ticketPrice: 150.00,
            barcode: $barcode,
            guestName: 'Cancel User',
            guestEmail: 'cancel@example.com'
        );

        $cancelled = $ticket->cancel();

        $this->assertTrue($cancelled->status()->isCancelled());
        $this->assertFalse($cancelled->status()->isPending());
        $this->assertNotNull($cancelled->cancelledAt());
    }

    /**
     * @requirement FR-401
     * @babok FR-401
     */
    public function testCannotCancelCheckedInTicket(): void
    {
        $barcode = TicketBarcode::generate('TCK-007', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 7,
            eventId: 42,
            bidderUserId: 13,
            seatNumber: null,
            seatingClass: null,
            ticketPrice: 25.00,
            barcode: $barcode,
            guestName: 'CheckIn User',
            guestEmail: 'checkin@example.com'
        );

        $checkedIn = $ticket->checkIn('SCANNER-001');

        $this->expectException(\LogicException::class);
        $checkedIn->cancel();
    }

    /**
     * @requirement FR-401
     * @babok FR-401
     */
    public function testCanAcceptTermsAndConditions(): void
    {
        $barcode = TicketBarcode::generate('TCK-008', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 8,
            eventId: 42,
            bidderUserId: 14,
            seatNumber: null,
            seatingClass: null,
            ticketPrice: 25.00,
            barcode: $barcode,
            guestName: 'Terms User',
            guestEmail: 'terms@example.com'
        );

        $this->assertFalse($ticket->termsAccepted());

        $accepted = $ticket->acceptTerms('2026-07-15 19:00:00');

        $this->assertTrue($accepted->termsAccepted());
        $this->assertSame('2026-07-15 19:00:00', $accepted->termsAcceptedAt());
    }

    /**
     * @requirement FR-401
     * @babok FR-401
     */
    public function testCannotAcceptTermsTwice(): void
    {
        $barcode = TicketBarcode::generate('TCK-009', 'EVENT-42');
        $ticket = Ticket::create(
            ticketId: 9,
            eventId: 42,
            bidderUserId: 15,
            seatNumber: null,
            seatingClass: null,
            ticketPrice: 25.00,
            barcode: $barcode,
            guestName: 'Double Terms',
            guestEmail: 'double@example.com'
        );

        $accepted = $ticket->acceptTerms('2026-07-15 19:00:00');

        $this->expectException(\LogicException::class);
        $accepted->acceptTerms('2026-07-15 19:01:00');
    }

    /**
     * @requirement FR-401
     * @babok FR-401
     */
    public function testTicketPriceCannotBeNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $barcode = TicketBarcode::generate('TCK-010', 'EVENT-42');
        Ticket::create(
            ticketId: 10,
            eventId: 42,
            bidderUserId: 16,
            seatNumber: null,
            seatingClass: null,
            ticketPrice: -5.00,
            barcode: $barcode,
            guestName: 'Negative Price',
            guestEmail: 'negative@example.com'
        );
    }

    /**
     * @requirement FR-401
     * @babok FR-401
     */
    public function testTicketIdCannotBeZeroOrNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $barcode = TicketBarcode::generate('TCK-011', 'EVENT-42');
        Ticket::create(
            ticketId: 0,
            eventId: 42,
            bidderUserId: 17,
            seatNumber: null,
            seatingClass: null,
            ticketPrice: 25.00,
            barcode: $barcode,
            guestName: 'Zero ID',
            guestEmail: 'zero@example.com'
        );
    }

    /**
     * @requirement FR-401
     * @babok FR-401
     */
    public function testAssignedSeatingTicketRequiresSeatNumber(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $barcode = TicketBarcode::generate('TCK-012', 'EVENT-42');
        Ticket::create(
            ticketId: 12,
            eventId: 42,
            bidderUserId: 18,
            seatNumber: null,
            seatingClass: 'VIP',
            ticketPrice: 150.00,
            barcode: $barcode,
            guestName: 'No Seat',
            guestEmail: 'noseat@example.com'
        );
    }

    /**
     * @requirement FR-401
     * @babok FR-401
     */
    public function testAssignedSeatingTicketRequiresSeatingClass(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $barcode = TicketBarcode::generate('TCK-013', 'EVENT-42');
        Ticket::create(
            ticketId: 13,
            eventId: 42,
            bidderUserId: 19,
            seatNumber: 'A-101',
            seatingClass: null,
            ticketPrice: 150.00,
            barcode: $barcode,
            guestName: 'No Class',
            guestEmail: 'noclass@example.com'
        );
    }
}
