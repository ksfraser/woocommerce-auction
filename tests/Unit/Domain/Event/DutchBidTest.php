<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Event;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\DutchBid;

final class DutchBidTest extends TestCase
{
    /**
     * @requirement FR-104
     * @requirement FR-105
     */
    public function testStoresMaxBid(): void
    {
        $placedAt = new \DateTimeImmutable('2026-01-01 10:00:00');
        $bid = new DutchBid(9, 55.0, $placedAt);

        $this->assertSame(9, $bid->userId());
        $this->assertSame(55.0, $bid->maxBid());
        $this->assertSame($placedAt, $bid->placedAt());
    }

    public function testRejectsNegativeMaxBid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DutchBid(1, -0.01, new \DateTimeImmutable('2026-01-01 10:00:00'));
    }
}
