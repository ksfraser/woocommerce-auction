<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Service\Barcode;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\QrCode as EndroidQrCode;
use Endroid\QrCode\Writer\SvgWriter;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\TicketBarcode;
use ksfraser\Wordpress\Woocommerce\Auction\Service\Barcode\QrCode;

/**
 * Generates QR code SVG for ticket barcodes using endroid/qr-code.
 *
 * Produces a scannable QR code that encodes the ticket barcode value.
 * The generated SVG can be embedded in e-ticket PDFs, emails, and mobile
 * wallets for barcode scanner check-in validation.
 *
 * @requirement FR-402
 * @babok FR-402
 *
 * Class Relationships:
 *   QrCodeGenerator --uses--> TicketBarcode
 *   QrCodeGenerator --uses--> endroid/qr-code
 *   QrCodeGenerator --creates--> QrCode
 */
final class QrCodeGenerator
{
    /** @var int */
    private $size;

    /** @var int */
    private $margin;

    /**
     * @param int $size    QR code size in pixels
     * @param int $margin  QR code margin in pixels
     * @babok FR-402
     * @requirement FR-402
     */
    public function __construct(int $size = 300, int $margin = 10)
    {
        if ($size <= 0) {
            throw new \InvalidArgumentException('Size must be positive');
        }
        if ($margin < 0) {
            throw new \InvalidArgumentException('Margin cannot be negative');
        }

        $this->size = $size;
        $this->margin = $margin;
    }

    /**
     * Generate QR code SVG for a ticket barcode.
     *
     * @param TicketBarcode $barcode The ticket barcode to encode
     * @return QrCode
     * @babok FR-402
     * @requirement FR-402
     */
    public function generate(TicketBarcode $barcode): QrCode
    {
        $qrCode = EndroidQrCode::create($barcode->value())
            ->setSize($this->size)
            ->setMargin($this->margin)
            ->setForegroundColor(new Color(0, 0, 0))
            ->setBackgroundColor(new Color(255, 255, 255));

        $writer = new SvgWriter();
        $resultFile = $writer->write($qrCode);

        $svg = $resultFile->getString();
        $width = $this->size;
        $height = $this->size;

        return QrCode::create($svg, $width, $height);
    }
}
