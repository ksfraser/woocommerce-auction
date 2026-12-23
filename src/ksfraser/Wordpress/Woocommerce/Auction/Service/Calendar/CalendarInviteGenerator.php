<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Service\Calendar;

use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\EventProduct;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\Ticket;
use ksfraser\Wordpress\Woocommerce\Auction\Service\Event\TicketCheckInService;

/**
 * Generates iCalendar (.ics) invitation files and check-in URLs for auction
 * event tickets.
 *
 * The .ics file can be attached to e-ticket emails so shoppers can add the
 * event to their personal calendar. The check-in URL allows barcode scanners
 * to mark a ticket as checked in via a WordPress AJAX endpoint.
 *
 * @requirement FR-405
 * @babok FR-405
 *
 * Class Relationships:
 *   CalendarInviteGenerator --uses--> EventProduct
 *   CalendarInviteGenerator --uses--> Ticket
 *   CalendarInviteGenerator --uses--> TicketCheckInService
 */
final class CalendarInviteGenerator
{
    /** @var TicketCheckInService */
    private $checkInService;

    public function __construct(TicketCheckInService $checkInService)
    {
        $this->checkInService = $checkInService;
    }

    /**
     * Generate an iCalendar (.ics) invitation for an auction event ticket.
     *
     * @param EventProduct $event   The auction event product
     * @param Ticket       $ticket  The ticket to invite for
     * @return string               iCalendar (.ics) formatted string
     *
     * @requirement FR-405
     * @babok FR-405
     */
    public function generate(EventProduct $event, Ticket $ticket): string
    {
        $start = new \DateTime($event->eventDate());
        $end = clone $start;
        $end->modify('+2 hours');
        $now = new \DateTime('now');
        $uid = sprintf('%d-%d@%s', $ticket->ticketId(), $ticket->eventId(), 'woocommerce-auction.com');

        $lines = [];
        $lines[] = 'BEGIN:VCALENDAR';
        $lines[] = 'VERSION:2.0';
        $lines[] = 'PRODID:-//WooCommerce Auction//Event Ticket//EN';
        $lines[] = 'CALSCALE:GREGORIAN';
        $lines[] = 'METHOD:REQUEST';
        $lines[] = 'BEGIN:VEVENT';
        $lines[] = sprintf('DTSTART:%s', $start->format('Ymd\THis\Z'));
        $lines[] = sprintf('DTEND:%s', $end->format('Ymd\THis\Z'));
        $lines[] = sprintf('DTSTAMP:%s', $now->format('Ymd\THis\Z'));
        $lines[] = sprintf('UID:%s', $uid);
        $lines[] = sprintf('SEQUENCE:0');
        $lines[] = sprintf('STATUS:CONFIRMED');
        $lines[] = sprintf('SUMMARY:%s', $this->escapeText($event->name()));
        $lines[] = sprintf('DESCRIPTION:%s', $this->escapeText(
            sprintf(
                'Auction: %s' . "\n" .
                'Venue: %s' . "\n" .
                'Start Bid: %s %s' . "\n" .
                'Ticket #: #%d' . "\n" .
                'Ticket Holder: %s' . "\n" .
                'Guest Email: %s' . "\n" .
                'Ticket URL: %s' . "\n" .
                'Bring this ticket (or QR code) to the event for check-in.',
                $event->name(),
                $event->venue(),
                $event->currency(),
                $event->startingBid(),
                $ticket->ticketId(),
                $ticket->guestName(),
                $ticket->guestEmail(),
                $ticket->barcode()->value()
            )
        ));
        $lines[] = sprintf('LOCATION:%s', $this->escapeText($event->venue()));
        $lines[] = 'STATUS:CONFIRMED';
        $lines[] = 'TRANSP:OPAQUE';
        $lines[] = 'END:VEVENT';
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines) . "\r\n";
    }

    /**
     * Generate a check-in URL for a ticket. The URL points to the WordPress
     * check-in AJAX endpoint with a signed token. When scanned, the scanner
     * opens this URL which marks the ticket as checked in.
     *
     * Check-in is only allowed after the event start time (door-open guardrail).
     * Before the event starts, the URL returns an error instead of checking in.
     *
     * @param Ticket       $ticket   The ticket to check in
     * @param EventProduct $event    The auction event (for start time guardrail)
     * @param string       $checkInUrl The WordPress AJAX endpoint URL
     * @return string                Full check-in URL or error message
     *
     * @requirement FR-404
     * @babok FR-404
     */
    public function checkInUrl(Ticket $ticket, EventProduct $event, string $checkInUrl): string
    {
        $result = $this->checkInService->canCheckIn($ticket, $event);

        if (!$result->isSuccess()) {
            return sprintf(
                '%s?action=ksf_checkin_ticket&ticket_id=%d&error=%s',
                $checkInUrl,
                $ticket->ticketId(),
                urlencode($result->getErrorCode() ?: 'ticket_not_ready')
            );
        }

        $token = bin2hex(random_bytes(16));

        return sprintf(
            '%s?action=ksf_checkin_ticket&ticket_id=%d&token=%s',
            $checkInUrl,
            $ticket->ticketId(),
            $token
        );
    }

    /**
     * Escape text for iCalendar value (fold long lines, escape special chars).
     *
     * @param string $text
     * @return string
     * @babok FR-405
     * @requirement FR-405
     * @requirement FR-404
     */
    private function escapeText(string $text): string
    {
        $text = str_replace(['\\', ';', ',', "\n"], [
            '\\\\', '\;', '\,', "\\n"
        ], $text);

        // Fold lines at 75 octets per iCalendar spec
        $result = '';
        while (strlen($text) > 75) {
            $result .= substr($text, 0, 75) . "\r\n ";
            $text = substr($text, 75);
        }
        $result .= $text;

        return $result;
    }
}
