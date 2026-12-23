<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Service\Event;

use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\EventProduct;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\Ticket;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\TicketCheckInResult;

/**
 * Service for checking in tickets at event entry.
 *
 * Implements the door-open guardrail: tickets cannot be checked in before
 * the event start time, preventing early/self check-in before doors open.
 *
 * @requirement FR-404
 * @babok FR-404
 *
 * Class Relationships:
 *   TicketCheckInService --uses--> Ticket
 *   TicketCheckInService --uses--> EventProduct
 *   TicketCheckInService --creates--> TicketCheckInResult
 */
final class TicketCheckInService
{
    /**
     * @param Ticket $ticket
     * @param EventProduct $event
     * @param string $scannerIp
     * @return TicketCheckInResult
     * @babok FR-404
     * @requirement FR-404
     */
    public function checkIn(Ticket $ticket, EventProduct $event, string $scannerIp): TicketCheckInResult
    {
        $canCheckIn = $this->canCheckIn($ticket, $event);

        if (!$canCheckIn->isSuccess()) {
            return $canCheckIn;
        }

        $checkedInTicket = $ticket->checkIn($scannerIp);

        return TicketCheckInResult::success($checkedInTicket, 'Ticket checked in successfully');
    }

    /**
     * Determines whether a ticket can be checked in right now.
     *
     * A ticket can be checked in when:
     *   1. The ticket status is pending (not already checked in or cancelled)
     *   2. The event start time has passed (doors are open)
     *
     * @param Ticket $ticket
     * @param EventProduct $event
     * @return TicketCheckInResult
     *
     * @requirement FR-404
     * @babok FR-404
     */
    public function canCheckIn(Ticket $ticket, EventProduct $event): TicketCheckInResult
    {
        if (!$ticket->status()->isPending()) {
            if ($ticket->status()->isCheckedIn()) {
                return TicketCheckInResult::failure('Ticket is already checked in', 'already_checked_in');
            }

            if ($ticket->status()->isCancelled()) {
                return TicketCheckInResult::failure('Ticket is cancelled', 'ticket_cancelled');
            }

            return TicketCheckInResult::failure('Ticket is not in pending status', 'ticket_not_pending');
        }

        $eventDateTime = new \DateTime($event->eventDate());
        $now = new \DateTime('now');

        if ($now < $eventDateTime) {
            return TicketCheckInResult::failure(
                'Ticket cannot be checked in before the event starts',
                'event_not_started'
            );
        }

        return TicketCheckInResult::success($ticket, 'Ticket is ready for check-in');
    }
}
