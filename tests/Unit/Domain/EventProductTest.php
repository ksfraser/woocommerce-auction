<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\EventProduct;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\SeatingType;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\SeatingClass;

final class EventProductTest extends TestCase
{
    /**
     * @requirement FR-400
     * @babok FR-400
     */
    public function testCreatesOpenSeatingEvent(): void
    {
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Summer Concert',
            venue: 'City Arena',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: 500,
            startingBid: 25.00,
            currency: 'USD'
        );

        $this->assertSame(42, $event->eventId());
        $this->assertSame('Summer Concert', $event->name());
        $this->assertSame('City Arena', $event->venue());
        $this->assertSame('2026-07-15 20:00:00', $event->eventDate());
        $this->assertTrue($event->seatingType()->isOpen());
        $this->assertFalse($event->seatingType()->isGeneral());
        $this->assertFalse($event->seatingType()->isAssigned());
        $this->assertSame(500, $event->totalTickets());
        $this->assertSame(25.00, $event->startingBid());
        $this->assertSame('USD', $event->currency());
        $this->assertFalse($event->requiresTermsAcceptance());
        $this->assertSame([], $event->seatingClasses());
    }

    /**
     * @requirement FR-400
     * @babok FR-400
     */
    public function testCreatesGeneralSeatingEvent(): void
    {
        $event = EventProduct::generalSeating(
            eventId: 43,
            name: 'Comedy Night',
            venue: 'Comedy Club',
            eventDate: '2026-08-01 19:00:00',
            totalTickets: 200,
            startingBid: 15.00
        );

        $this->assertTrue($event->seatingType()->isGeneral());
        $this->assertFalse($event->seatingType()->isOpen());
        $this->assertFalse($event->seatingType()->isAssigned());
        $this->assertSame(200, $event->totalTickets());
    }

    /**
     * @requirement FR-400
     * @babok FR-400
     */
    public function testCreatesAssignedSeatingEventWithClasses(): void
    {
        $vipClass = SeatingClass::vip('VIP', 150.00, 50);
        $generalClass = SeatingClass::general('General', 75.00, 150);
        $budgetClass = SeatingClass::budget('Budget', 35.00, 100);

        $event = EventProduct::assignedSeating(
            eventId: 44,
            name: 'Theater Play',
            venue: 'Grand Theater',
            eventDate: '2026-09-10 19:30:00',
            totalTickets: 300,
            startingBid: 35.00,
            seatingClasses: [$vipClass, $generalClass, $budgetClass]
        );

        $this->assertTrue($event->seatingType()->isAssigned());
        $this->assertSame(3, count($event->seatingClasses()));
        $this->assertSame('VIP', $event->seatingClasses()[0]->name());
        $this->assertSame(150.00, $event->seatingClasses()[0]->price());
        $this->assertSame(50, $event->seatingClasses()[0]->totalSeats());
    }

    /**
     * @requirement FR-400
     * @babok FR-400
     */
    public function testRejectsNegativeTotalTickets(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        EventProduct::openSeating(
            eventId: 45,
            name: 'Test',
            venue: 'Venue',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: -5,
            startingBid: 10.00
        );
    }

    /**
     * @requirement FR-400
     * @babok FR-400
     */
    public function testRejectsNegativeStartingBid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        EventProduct::openSeating(
            eventId: 46,
            name: 'Test',
            venue: 'Venue',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: 100,
            startingBid: -5.00
        );
    }

    /**
     * @requirement FR-400
     * @babok FR-400
     */
    public function testCanEnableTermsAcceptance(): void
    {
        $event = EventProduct::openSeating(
            eventId: 47,
            name: 'Test Event',
            venue: 'Venue',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: 100,
            startingBid: 10.00,
            requiresTermsAcceptance: true
        );

        $this->assertTrue($event->requiresTermsAcceptance());
    }

    /**
     * @requirement FR-400
     * @babok FR-400
     */
    public function testOpenSeatingIgnoresSeatingClasses(): void
    {
        $vipClass = SeatingClass::vip('VIP', 150.00, 50);

        $event = EventProduct::openSeating(
            eventId: 48,
            name: 'Test',
            venue: 'Venue',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: 100,
            startingBid: 10.00,
            seatingClasses: [$vipClass]
        );

        // Open seating doesn't use seating classes
        $this->assertSame([], $event->seatingClasses());
    }

    /**
     * @requirement FR-400
     * @babok FR-400
     */
    public function testCanCalculateTotalCapacity(): void
    {
        $vipClass = SeatingClass::vip('VIP', 150.00, 50);
        $generalClass = SeatingClass::general('General', 75.00, 150);

        $event = EventProduct::assignedSeating(
            eventId: 49,
            name: 'Theater Play',
            venue: 'Grand Theater',
            eventDate: '2026-09-10 19:30:00',
            totalTickets: 300,
            startingBid: 35.00,
            seatingClasses: [$vipClass, $generalClass]
        );

        $this->assertSame(200, $event->seatingClassCapacity());
    }

    /**
     * @requirement FR-400
     * @babok FR-400
     */
    public function testOpenSeatingHasZeroClassCapacity(): void
    {
        $event = EventProduct::openSeating(
            eventId: 50,
            name: 'Test',
            venue: 'Venue',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: 100,
            startingBid: 10.00
        );

        $this->assertSame(0, $event->seatingClassCapacity());
    }
}
