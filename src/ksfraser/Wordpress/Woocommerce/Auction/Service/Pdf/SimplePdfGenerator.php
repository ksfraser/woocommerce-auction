<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Service\Pdf;

use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\EventProduct;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\Ticket;
use ksfraser\Wordpress\Woocommerce\Auction\Service\Barcode\QrCode;

/**
 * Generates PDF e-tickets using TCPDF.
 *
 * Produces a PDF document containing:
 *   - Event name, venue, date/time
 *   - Ticket holder name and email
 *   - Seat number and seating class (assigned seating only)
 *   - Ticket price and currency
 *   - QR code barcode for check-in validation
 *   - Terms and conditions (when applicable)
 *
 * @requirement FR-403
 * @babok FR-403
 *
 * Class Relationships:
 *   PdfGenerator --uses--> EventProduct
 *   PdfGenerator --uses--> Ticket
 *   PdfGenerator --uses--> QrCode
 *   PdfGenerator --uses--> TCPDF
 *   PdfGenerator --creates--> EticketPdf
 */
final class SimplePdfGenerator implements PdfGenerator
{
    /** @var string */
    private $siteName;

    /** @var string */
    private $siteUrl;

    /**
     * @param string $siteName Site name for PDF header
     * @param string $siteUrl  Site URL
     * @babok FR-403
     * @requirement FR-403
     */
    public function __construct(string $siteName = 'WooCommerce Auction', string $siteUrl = '')
    {
        $this->siteName = $siteName;
        $this->siteUrl = $siteUrl;
    }

    /**
     * Generate a PDF e-ticket document.
     *
     * @param EventProduct $event   The auction event product
     * @param Ticket       $ticket  The purchased ticket
     * @param QrCode       $qrCode  The QR code image for the ticket barcode
     * @return EticketPdf
     * @babok FR-403
     * @requirement FR-403
     */
    public function generateEticketPdf(EventProduct $event, Ticket $ticket, QrCode $qrCode): EticketPdf
    {
        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

        $pdf->SetCreator($this->siteName);
        $pdf->SetAuthor($this->siteName);
        $pdf->SetTitle('Auction Ticket #' . $ticket->ticketId() . ' - ' . $event->name());
        $pdf->SetSubject('Event Auction Ticket');
        $pdf->SetKeywords('auction, ticket, event, ' . $event->name());

        $pdf->SetHeaderData('', 0, $this->siteName, '');
        $pdf->setHeaderFont([PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN]);
        $pdf->setFooterFont([PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA]);
        $pdf->SetDefaultMonospacedFont(PDF_FONT_NAME_DATA);

        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

        $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

        // Disable compression so text content is searchable in raw PDF
        $pdf->setCompression(false);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        $pdf->SetFont('helvetica', '', 12);

        $pdf->AddPage();

        // Header
        $pdf->SetFont('helvetica', 'B', 20);
        $pdf->Cell(0, 15, $this->siteName, 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 8, 'Auction Event Ticket', 0, 1, 'C');
        $pdf->Ln(5);

        // Event details
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'Event Details', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(40, 8, 'Event:', 0, 0, 'L');
        $pdf->Cell(0, 8, $event->name(), 0, 1, 'L');
        $pdf->Cell(40, 8, 'Venue:', 0, 0, 'L');
        $pdf->Cell(0, 8, $event->venue(), 0, 1, 'L');
        $pdf->Cell(40, 8, 'Date/Time:', 0, 0, 'L');
        $pdf->Cell(0, 8, $event->eventDate(), 0, 1, 'L');
        $pdf->Cell(40, 8, 'Starting Bid:', 0, 0, 'L');
        $pdf->Cell(0, 8, $event->currency() . ' ' . number_format($event->startingBid(), 2), 0, 1, 'L');
        $pdf->Ln(8);

        // Ticket details
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'Ticket Details', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(40, 8, 'Ticket #:', 0, 0, 'L');
        $pdf->Cell(0, 8, '#' . $ticket->ticketId(), 0, 1, 'L');
        $pdf->Cell(40, 8, 'Guest Name:', 0, 0, 'L');
        $pdf->Cell(0, 8, $ticket->guestName(), 0, 1, 'L');
        $pdf->Cell(40, 8, 'Guest Email:', 0, 0, 'L');
        $pdf->Cell(0, 8, $ticket->guestEmail(), 0, 1, 'L');
        $pdf->Cell(40, 8, 'Ticket Price:', 0, 0, 'L');
        $pdf->Cell(0, 8, $event->currency() . ' ' . number_format($ticket->ticketPrice(), 2), 0, 1, 'L');
        if ($ticket->seatNumber() !== null) {
            $pdf->Cell(40, 8, 'Seat:', 0, 0, 'L');
            $pdf->Cell(0, 8, $ticket->seatNumber(), 0, 1, 'L');
        }
        if ($ticket->seatingClass() !== null) {
            $pdf->Cell(40, 8, 'Section:', 0, 0, 'L');
            $pdf->Cell(0, 8, $ticket->seatingClass(), 0, 1, 'L');
        }
        $pdf->Ln(8);

        // QR code barcode
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'Barcode for Check-in', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 5, 'Scan this QR code at the event entrance for entry.', 0, 1, 'C');
        $pdf->Ln(3);

        // Render QR code as data URI image
        $qrDataUri = $qrCode->dataUri();
        $pdf->writeHTML(
            '<img src="' . $qrDataUri . '" width="100" height="100" style="display:block; margin:0 auto;" />',
            true, false, false, false, ''
        );
        $pdf->Ln(8);

        // Terms and conditions
        if ($event->requiresTermsAcceptance() && $ticket->termsAccepted()) {
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell(0, 8, 'Terms and Conditions', 0, 1, 'L');
            $pdf->SetFont('helvetica', '', 9);
            $pdf->MultiCell(0, 5, 'By participating in this auction, you agree to the following terms and conditions:' . "\n\n" .
                '1. All bids are final and cannot be retracted once confirmed.' . "\n" .
                '2. If you win, you are obligated to pay your max bid amount for each item won.' . "\n" .
                '3. Entry to the event requires presentation of this ticket with a valid QR code.' . "\n" .
                '4. The organizer reserves the right to refuse entry to any person.' . "\n" .
                '5. Event dates and times are subject to change. Ticket holders will be notified of any changes.' . "\n\n" .
                'Terms accepted on: ' . $ticket->termsAcceptedAt(), 0, 1, 'L', true);
        }

        $pdf->Ln(8);

        // Footer info
        $pdf->SetFont('helvetica', 'I', 8);
        $pdf->Cell(0, 6, 'Generated on ' . date('Y-m-d H:i:s') . ' | ' . $this->siteName, 0, 1, 'C');

        $content = $pdf->Output('ticket_' . $ticket->ticketId() . '.pdf', 'S');

        return new EticketPdf($content, 'auction_ticket_' . $ticket->ticketId() . '.pdf');
    }
}
