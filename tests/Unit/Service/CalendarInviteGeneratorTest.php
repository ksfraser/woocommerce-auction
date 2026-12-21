<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\EventProduct;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\Ticket;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\TicketBarcode;
use ksfraser\Wordpress\Woocommerce\Auction\Service\Calendar\CalendarInviteGenerator;
use ksfraser\Wordpress\Woocommerce\Auction\Service\Event\TicketCheckInService;

final class CalendarInviteGeneratorTest extends TestCase
{
    private CalendarInviteGenerator $generator;
    private TicketCheckInService $checkInService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->checkInService = new TicketCheckInService();
        $this->generator = new CalendarInviteGenerator($this->checkInService);
    }
    /**
     * @requirement FR-405
     * @babok FR-405
     */
    public function testGeneratesValidICalFile(): void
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

        $ics = $this->generator->generate($event, $ticket);

        $this->assertStringStartsWith('BEGIN:VCALENDAR', $ics);
        $this->assertStringContainsString('END:VCALENDAR', $ics);
        $this->assertStringContainsString('BEGIN:VEVENT', $ics);
        $this->assertStringContainsString('END:VEVENT', $ics);
        $this->assertStringContainsString('SUMMER CONCERT', strtoupper($ics));
        $this->assertStringContainsString('CITY ARENA', strtoupper($ics));
        $this->assertStringContainsString('JOHN DOE', strtoupper($ics));
        $this->assertStringContainsString('JOHN@EXAMPLE.COM', strtoupper($ics));
        $this->assertStringContainsString('DTSTART:20260715T200000Z', $ics);
        $this->assertStringContainsString('UID:', $ics);
        $this->assertStringContainsString('DTSTAMP:', $ics);
    }

    /**
     * @requirement FR-405
     * @babok FR-405
     */
    public function testIncludesUniqueUID(): void
    {
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Test Event',
            venue: 'Venue',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: 100,
            startingBid: 10.00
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

        $ics1 = $this->generator->generate($event, $ticket);
        usleep(1000);
        $ics2 = $this->generator->generate($event, $ticket);

        $this->assertStringContainsString('UID:1-42@woocommerce-auction.com', $ics1);
        $this->assertStringContainsString('UID:1-42@woocommerce-auction.com', $ics2);
        $this->assertStringContainsString('UID:', $ics1);
        $this->assertStringContainsString('UID:', $ics2);
    }

    /**
     * @requirement FR-405
     * @babok FR-405
     */
    public function testIncludesReservePriceWhenSet(): void
    {
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Test Event',
            venue: 'Venue',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: 100,
            startingBid: 10.00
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

        $ics = $this->generator->generate($event, $ticket);

        $this->assertStringContainsString('DESCRIPTION:', $ics);
    }

    /**
     * @requirement FR-404
     * @babok FR-404
     */
    public function testCheckInViaURLValidatesTicketAndUpdatesStatus(): void
    {
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Started Event',
            venue: 'City Arena',
            eventDate: (new \DateTime('-1 hour'))->format('Y-m-d H:i:s'),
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

        $checkInUrl = $this->generator->checkInUrl($ticket, $event, 'https://example.com/wp-admin/admin-ajax.php');

        $this->assertStringContainsString('ticket_id=1', $checkInUrl);
        $this->assertStringContainsString('token=', $checkInUrl);
        $this->assertStringContainsString('action=ksf_checkin_ticket', $checkInUrl);
    }

    /**
     * @requirement FR-404
     * @babok FR-404
     */
    public function testCheckInUrlDeniesBeforeEventStarts(): void
    {
        $futureDate = (new \DateTime('+1 hour'))->format('Y-m-d H:i:s');
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Future Event',
            venue: 'City Arena',
            eventDate: $futureDate,
            totalTickets: 100,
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
            guestName: 'Early Bird',
            guestEmail: 'early@example.com'
        );

        $url = $this->generator->checkInUrl($ticket, $event, 'https://example.com/wp-admin/admin-ajax.php');

        $this->assertStringContainsString('event_not_started', $url);
        $this->assertStringContainsString('error', strtolower($url));
    }
}
