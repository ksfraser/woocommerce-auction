<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Service\Pdf;

use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\EventProduct;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\Ticket;
use ksfraser\Wordpress\Woocommerce\Auction\Service\Barcode\QrCode;

/**
 * Generates PDF e-tickets for auction event products.
 *
 * Produces a PDF document containing the ticket QR code, product details,
 * terms and conditions (when applicable), and event information suitable
 * for email attachment or download.
 *
 * @requirement FR-403
 * @babok FR-403
 *
 * Class Relationships:
 *   PdfGenerator --uses--> EventProduct
 *   PdfGenerator --uses--> Ticket
 *   PdfGenerator --uses--> QrCode
 *   PdfGenerator --creates--> EticketPdf
 */
interface PdfGenerator
{
    /**
     * Generate a PDF e-ticket document.
     *
     * @param EventProduct $event   The auction event product
     * @param Ticket       $ticket  The purchased ticket
     * @param QrCode       $qrCode  The QR code image for the ticket barcode
     * @return EticketPdf
     * @requirement FR-403
     * @babok FR-403
     */
    public function generateEticketPdf(EventProduct $event, Ticket $ticket, QrCode $qrCode): EticketPdf;
}
