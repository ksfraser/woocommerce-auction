<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Stock type determines whether inventory is held before auction activation.
 *
 * Regular stock: held (cannot be sold elsewhere while the auction is pending).
 * Clearance stock: not held (may never sell at auction, stays sellable).
 *
 * @requirement FR-304
 * @babok FR-304
 */
final class StockType
{
    /** @var string */
    private $type;

    private const REGULAR = 'regular';
    private const CLEARANCE = 'clearance';

    private function __construct(string $type)
    {
        $this->type = $type;
    }

    /**
     * @return self
     * @babok FR-304
     * @requirement FR-304
     */
    public static function regular(): self
    {
        return new self(self::REGULAR);
    }

    /**
     * @return self
     * @babok FR-304
     * @requirement FR-304
     */
    public static function clearance(): self
    {
        return new self(self::CLEARANCE);
    }

    /**
     * @return bool
     * @babok FR-304
     * @requirement FR-304
     */
    public function isRegular(): bool
    {
        return $this->type === self::REGULAR;
    }

    /**
     * @return bool
     * @babok FR-304
     * @requirement FR-304
     */
    public function isClearance(): bool
    {
        return $this->type === self::CLEARANCE;
    }

    /**
     * @return string
     * @babok FR-304
     * @requirement FR-304
     */
    public function __toString(): string
    {
        return $this->type;
    }
}
