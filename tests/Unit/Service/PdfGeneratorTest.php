<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\EventProduct;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\SeatingClass;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\SeatingType;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\Ticket;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\TicketBarcode;
use ksfraser\Wordpress\Woocommerce\Auction\Service\Barcode\QrCodeGenerator;
use ksfraser\Wordpress\Woocommerce\Auction\Service\Pdf\EticketPdf;
use ksfraser\Wordpress\Woocommerce\Auction\Service\Pdf\PdfGenerator;
use ksfraser\Wordpress\Woocommerce\Auction\Service\Pdf\SimplePdfGenerator;

final class PdfGeneratorTest extends TestCase
{
    /**
     * @requirement FR-403
     * @babok FR-403
     */
    public function testGeneratesEticketPdf(): void
    {
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Summer Concert',
            venue: 'City Arena',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: 500,
            startingBid: 25.00,
            requiresTermsAcceptance: true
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
        $ticket = $ticket->acceptTerms('2026-07-10 10:00:00');

        $qrGenerator = new QrCodeGenerator();
        $qrCode = $qrGenerator->generate($barcode);

        $pdfGenerator = new SimplePdfGenerator();
        $pdf = $pdfGenerator->generateEticketPdf($event, $ticket, $qrCode);

        $this->assertInstanceOf(EticketPdf::class, $pdf);
        $this->assertStringStartsWith('%PDF-', $pdf->content());
        $this->assertGreaterThan(0, $pdf->size());
        $this->assertStringContainsString('Summer Concert', $pdf->content());
        $this->assertStringContainsString('John Doe', $pdf->content());
        $this->assertStringContainsString('john@example.com', $pdf->content());
        $this->assertStringContainsString('City Arena', $pdf->content());
        $this->assertStringContainsString('QR', strtoupper($pdf->content()));
    }

    /**
     * @requirement FR-403
     * @babok FR-403
     */
    public function testPdfIncludesTermsAndConditions(): void
    {
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Test Event',
            venue: 'Venue',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: 100,
            startingBid: 10.00,
            requiresTermsAcceptance: true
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
        $ticket = $ticket->acceptTerms('2026-07-10 10:00:00');

        $qrGenerator = new QrCodeGenerator();
        $qrCode = $qrGenerator->generate($barcode);

        $pdfGenerator = new SimplePdfGenerator();
        $pdf = $pdfGenerator->generateEticketPdf($event, $ticket, $qrCode);

        $this->assertStringContainsString('TERMS', strtoupper($pdf->content()));
        $this->assertStringContainsString('CONDITIONS', strtoupper($pdf->content()));
    }

    /**
     * @requirement FR-403
     * @babok FR-403
     */
    public function testPdfDoesNotIncludeTermsWhenNotRequired(): void
    {
        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Test Event',
            venue: 'Venue',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: 100,
            startingBid: 10.00,
            requiresTermsAcceptance: false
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

        $qrGenerator = new QrCodeGenerator();
        $qrCode = $qrGenerator->generate($barcode);

        $pdfGenerator = new SimplePdfGenerator();
        $pdf = $pdfGenerator->generateEticketPdf($event, $ticket, $qrCode);

        $this->assertStringNotContainsString('TERMS AND CONDITIONS', strtoupper($pdf->content()));
    }

    /**
     * @requirement FR-403
     * @babok FR-403
     */
    public function testPdfIncludesAssignedSeatNumber(): void
    {
        $event = EventProduct::assignedSeating(
            eventId: 44,
            name: 'Theater Play',
            venue: 'Grand Theater',
            eventDate: '2026-09-10 19:30:00',
            totalTickets: 300,
            startingBid: 35.00,
            seatingClasses: [SeatingClass::vip('VIP', 150.00, 50)]
        );

        $barcode = TicketBarcode::generate('TCK-005', 'EVENT-44');
        $ticket = Ticket::create(
            ticketId: 5,
            eventId: 44,
            bidderUserId: 13,
            seatNumber: 'A-101',
            seatingClass: 'VIP',
            ticketPrice: 150.00,
            barcode: $barcode,
            guestName: 'Seat Holder',
            guestEmail: 'seat@example.com'
        );

        $qrGenerator = new QrCodeGenerator();
        $qrCode = $qrGenerator->generate($barcode);

        $pdfGenerator = new SimplePdfGenerator();
        $pdf = $pdfGenerator->generateEticketPdf($event, $ticket, $qrCode);

        $this->assertStringContainsString('A-101', $pdf->content());
        $this->assertStringContainsString('VIP', $pdf->content());
    }

    /**
     * @requirement FR-403
     * @babok FR-403
     */
    public function testPdfGeneratorIsReusable(): void
    {
        $pdfGenerator = new SimplePdfGenerator();

        $event = EventProduct::openSeating(
            eventId: 42,
            name: 'Test Event',
            venue: 'Venue',
            eventDate: '2026-07-15 20:00:00',
            totalTickets: 100,
            startingBid: 10.00
        );

        $barcode1 = TicketBarcode::generate('TCK-001', 'EVENT-42');
        $ticket1 = Ticket::create(
            ticketId: 1, eventId: 42, bidderUserId: 7,
            seatNumber: null, seatingClass: null,
            ticketPrice: 25.00, barcode: $barcode1,
            guestName: 'User 1', guestEmail: 'u1@example.com'
        );

        $barcode2 = TicketBarcode::generate('TCK-002', 'EVENT-42');
        $ticket2 = Ticket::create(
            ticketId: 2, eventId: 42, bidderUserId: 8,
            seatNumber: null, seatingClass: null,
            ticketPrice: 25.00, barcode: $barcode2,
            guestName: 'User 2', guestEmail: 'u2@example.com'
        );

        $qrGenerator = new QrCodeGenerator();
        $pdf1 = $pdfGenerator->generateEticketPdf(
            $event, $ticket1, $qrGenerator->generate($barcode1)
        );
        $pdf2 = $pdfGenerator->generateEticketPdf(
            $event, $ticket2, $qrGenerator->generate($barcode2)
        );

        $this->assertNotSame($pdf1->content(), $pdf2->content());
    }
}
