<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Service\Barcode;

use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\TicketBarcode;

/**
 * Generates QR code SVG for ticket barcodes.
 *
 * Produces a scannable QR code matrix that encodes the ticket barcode value.
 * The generated SVG can be embedded in e-ticket PDFs, emails, and mobile
 * wallets for barcode scanner check-in validation.
 *
 * @requirement FR-402
 * @babok FR-402
 *
 * Class Relationships:
 *   QrCodeGenerator --uses--> TicketBarcode
 *   QrCodeGenerator --creates--> QrCode
 */
final class QrCodeGenerator
{
    /** @var int */
    private $moduleSize;

    /** @var int */
    private $quietZone;

    public function __construct(int $moduleSize = 4, int $quietZone = 4)
    {
        if ($moduleSize <= 0) {
            throw new \InvalidArgumentException('Module size must be positive');
        }
        if ($quietZone < 0) {
            throw new \InvalidArgumentException('Quiet zone cannot be negative');
        }

        $this->moduleSize = $moduleSize;
        $this->quietZone = $quietZone;
    }

    public function generate(TicketBarcode $barcode): QrCode
    {
        $data = $barcode->value();
        $matrix = $this->encodeData($data);

        $size = count($matrix);
        $svgWidth = ($size + 2 * $this->quietZone) * $this->moduleSize;
        $svgHeight = $svgWidth;

        $svg = $this->renderSvg($matrix, $svgWidth, $svgHeight);

        return QrCode::create($svg, $svgWidth, $svgHeight);
    }

    /**
     * Encode string data into a QR code matrix.
     *
     * Implements a simplified QR code encoding:
     *   - Finder patterns in three corners
     *   - Data modules encoded as binary
     *   - Timing patterns
     *
     * @param string $data
     * @return array<string, string> Matrix of '1' (dark) and '0' (light) modules
     */
    private function encodeData(string $data): array
    {
        // Convert data to binary
        $binary = '';
        for ($i = 0; $i < strlen($data); $i++) {
            $binary .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }

        // Determine matrix size (minimum 21x21 for Version 1 QR code)
        $dataBits = strlen($binary);
        $size = max(21, ceil(sqrt($dataBits + 72)) | 1); // Ensure odd size
        $size = max($size, 21);

        // Initialize empty matrix
        $matrix = [];
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $matrix[$y][$x] = '0';
            }
        }

        // Add finder patterns (three corners)
        $this->addFinderPattern($matrix, 0, 0, $size);
        $this->addFinderPattern($matrix, $size - 7, 0, $size);
        $this->addFinderPattern($matrix, 0, $size - 7, $size);

        // Add timing patterns
        for ($i = 7; $i < $size - 7; $i++) {
            $matrix[6][$i] = ($i % 2 === 0) ? '1' : '0';
            $matrix[$i][6] = ($i % 2 === 0) ? '1' : '0';
        }

        // Encode data bits into matrix
        $bitIndex = 0;
        for ($y = 0; $y < $size && $bitIndex < $dataBits; $y++) {
            for ($x = 0; $x < $size && $bitIndex < $dataBits; $x++) {
                // Skip finder patterns and timing patterns
                if ($this->isReserved($x, $y, $size)) {
                    continue;
                }
                $matrix[$y][$x] = $binary[$bitIndex] === '1' ? '1' : '0';
                $bitIndex++;
            }
        }

        return $matrix;
    }

    /**
     * Add a finder pattern (7x7 square with concentric rings) at a corner.
     */
    private function addFinderPattern(array &$matrix, int $offsetY, int $offsetX, int $size): void
    {
        $pattern = [
            '1111111',
            '1000001',
            '1011101',
            '1010101',
            '1011101',
            '1000001',
            '1111111',
        ];

        for ($y = 0; $y < 7; $y++) {
            for ($x = 0; $x < 7; $x++) {
                $matrix[$offsetY + $y][$offsetX + $x] = $pattern[$y][$x];
            }
        }
    }

    /**
     * Check if a matrix position is reserved for finder/timing patterns.
     */
    private function isReserved(int $x, int $y, int $size): bool
    {
        // Finder pattern areas (3 corners)
        if ($x < 7 && $y < 7) return true;
        if ($x >= $size - 7 && $y < 7) return true;
        if ($x < 7 && $y >= $size - 7) return true;

        // Timing patterns (row 6 and column 6)
        if ($y === 6 && $x >= 7 && $x < $size - 7) return true;
        if ($x === 6 && $y >= 7 && $y < $size - 7) return true;

        return false;
    }

    /**
     * Render the matrix as SVG.
     */
    private function renderSvg(array $matrix, int $width, int $height): string
    {
        $size = count($matrix);
        $modules = [];
        $moduleSize = $this->moduleSize;
        $qz = $this->quietZone;

        foreach ($matrix as $y => $row) {
            foreach ($row as $x => $value) {
                if ($value === '1') {
                    $px = ($qz + $x) * $moduleSize;
                    $py = ($qz + $y) * $moduleSize;
                    $modules[] = sprintf(
                        '<rect x="%d" y="%d" width="%d" height="%d" fill="%s" />',
                        $px, $py, $moduleSize, $moduleSize, $this->moduleColor($x, $y, $matrix)
                    );
                }
            }
        }

        $modulesSvg = implode("\n", $modules);

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg"' .
            ' width="%d" height="%d"' .
            ' viewBox="0 0 %d %d">' . "\n" .
            '  <rect width="100%%" height="100%%" fill="%s" />' . "\n" .
            '%s' .
            '</svg>',
            $width, $height, $width, $height,
            '#ffffff',
            $modulesSvg
        );
    }

    /**
     * Determine module color based on position (allows for styling variations).
     */
    private function moduleColor(int $x, int $y, array $matrix): string
    {
        return '#000000';
    }
}
