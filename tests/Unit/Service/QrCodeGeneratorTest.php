<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\TicketBarcode;
use ksfraser\Wordpress\Woocommerce\Auction\Service\Barcode\QrCodeGenerator;
use ksfraser\Wordpress\Woocommerce\Auction\Service\Barcode\QrCode;

final class QrCodeGeneratorTest extends TestCase
{
    /**
     * @requirement FR-402
     * @babok FR-402
     */
    public function testGeneratesSvgQrCode(): void
    {
        $barcode = TicketBarcode::generate('TCK-001', 'EVENT-42');
        $generator = new QrCodeGenerator();

        $qrCode = $generator->generate($barcode);

        $this->assertInstanceOf(QrCode::class, $qrCode);
        $this->assertStringContainsString('<svg', $qrCode->svg());
        $this->assertStringContainsString('</svg>', $qrCode->svg());
        $this->assertStringContainsString('<rect', $qrCode->svg());
        $this->assertStringContainsString('fill="#000000"', $qrCode->svg());
        $this->assertGreaterThan(0, $qrCode->width());
        $this->assertGreaterThan(0, $qrCode->height());
    }

    /**
     * @requirement FR-402
     * @babok FR-402
     */
    public function testGeneratesDifferentQrCodesForDifferentBarcodes(): void
    {
        $barcode1 = TicketBarcode::generate('TCK-001', 'EVENT-42');
        $barcode2 = TicketBarcode::generate('TCK-002', 'EVENT-42');
        $generator = new QrCodeGenerator();

        $qr1 = $generator->generate($barcode1);
        $qr2 = $generator->generate($barcode2);

        $this->assertNotSame($qr1->svg(), $qr2->svg());
    }

    /**
     * @requirement FR-402
     * @babok FR-402
     */
    public function testQrCodeIsValidSvg(): void
    {
        $barcode = TicketBarcode::generate('TCK-003', 'EVENT-43');
        $generator = new QrCodeGenerator();

        $qrCode = $generator->generate($barcode);

        $svg = $qrCode->svg();
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
        $this->assertStringContainsString('xmlns="http://www.w3.org/2000/svg"', $svg);
    }

    /**
     * @requirement FR-402
     * @babok FR-402
     */
    public function testQrCodeGeneratorIsReusable(): void
    {
        $generator = new QrCodeGenerator();

        $barcode1 = TicketBarcode::generate('TCK-001', 'EVENT-42');
        $barcode2 = TicketBarcode::generate('TCK-002', 'EVENT-42');

        $qr1 = $generator->generate($barcode1);
        $qr2 = $generator->generate($barcode2);

        $this->assertNotSame($qr1->svg(), $qr2->svg());
        $this->assertSame($qr1->width(), $qr2->width());
        $this->assertSame($qr1->height(), $qr2->height());
    }

    /**
     * @requirement FR-402
     * @babok FR-402
     */
    public function testQrCodeWidthAndHeightArePositive(): void
    {
        $barcode = TicketBarcode::generate('TCK-004', 'EVENT-44');
        $generator = new QrCodeGenerator();

        $qrCode = $generator->generate($barcode);

        $this->assertGreaterThan(0, $qrCode->width());
        $this->assertGreaterThan(0, $qrCode->height());
        $this->assertSame($qrCode->width(), $qrCode->height());
    }
}
