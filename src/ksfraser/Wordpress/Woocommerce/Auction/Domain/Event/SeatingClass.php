<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Event;

/**
 * A seating class for assigned seating events.
 *
 * Represents a class of seats (e.g., VIP, General, Budget) with its own
 * price and total seat count within an assigned seating event.
 *
 * @requirement FR-400
 * @babok FR-400
 */
final class SeatingClass
{
    /** @var string */
    private $name;

    /** @var float */
    private $price;

    /** @var int */
    private $totalSeats;

    /** @var string|null */
    private $description;

    private function __construct(string $name, float $price, int $totalSeats, ?string $description = null)
    {
        if ($name === '') {
            throw new \InvalidArgumentException('Seating class name cannot be empty');
        }
        if ($price < 0) {
            throw new \InvalidArgumentException('Seating class price cannot be negative');
        }
        if ($totalSeats < 0) {
            throw new \InvalidArgumentException('Total seats cannot be negative');
        }

        $this->name = $name;
        $this->price = $price;
        $this->totalSeats = $totalSeats;
        $this->description = $description;
    }

    /**
     * @param string $name
     * @param float $price
     * @param int $totalSeats
     * @param ?string $description
     * @return self
     * @babok FR-400
     * @requirement FR-400
     */
    public static function vip(string $name, float $price, int $totalSeats, ?string $description = null): self
    {
        return new self($name, $price, $totalSeats, $description);
    }

    /**
     * @param string $name
     * @param float $price
     * @param int $totalSeats
     * @param ?string $description
     * @return self
     * @babok FR-400
     * @requirement FR-400
     */
    public static function general(string $name, float $price, int $totalSeats, ?string $description = null): self
    {
        return new self($name, $price, $totalSeats, $description);
    }

    /**
     * @param string $name
     * @param float $price
     * @param int $totalSeats
     * @param ?string $description
     * @return self
     * @babok FR-400
     * @requirement FR-400
     */
    public static function budget(string $name, float $price, int $totalSeats, ?string $description = null): self
    {
        return new self($name, $price, $totalSeats, $description);
    }

    /**
     * @return string
     * @babok FR-400
     * @requirement FR-400
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * @return float
     * @babok FR-400
     * @requirement FR-400
     */
    public function price(): float
    {
        return $this->price;
    }

    /**
     * @return int
     * @babok FR-400
     * @requirement FR-400
     */
    public function totalSeats(): int
    {
        return $this->totalSeats;
    }

    /**
     * @return ?string
     * @babok FR-400
     * @requirement FR-400
     */
    public function description(): ?string
    {
        return $this->description;
    }
}
