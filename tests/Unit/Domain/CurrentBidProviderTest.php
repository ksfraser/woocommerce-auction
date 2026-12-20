<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use ksfraser\MockWordPress\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidReader;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\CurrentBidProvider;

final class CurrentBidProviderTest extends TestCase
{
    /**
     * @requirement BR-003
     * @requirement FR-005
     * @babok BR-003
     * @babok FR-005
     */
    public function testReturnsStartPriceWhenNoBidsExist(): void
    {
        $reader = new class implements BidReader {
            public function get_max_bid(int $productId): ?float { return null; }
        };

        $provider = new CurrentBidProvider($reader, 100.0);

        $this->assertSame(100.0, $provider->get_current_bid(1));
    }

    /**
     * @requirement BR-003
     * @requirement FR-005
     * @babok BR-003
     * @babok FR-005
     */
    public function testReturnsHighestBidWhenAboveStartPrice(): void
    {
        $reader = new class implements BidReader {
            public function get_max_bid(int $productId): ?float { return 150.0; }
        };

        $provider = new CurrentBidProvider($reader, 100.0);

        $this->assertSame(150.0, $provider->get_current_bid(1));
    }

    /**
     * @requirement BR-003
     * @requirement FR-005
     * @babok BR-003
     * @babok FR-005
     */
    public function testReturnsStartPriceWhenHighestBidBelowStart(): void
    {
        $reader = new class implements BidReader {
            public function get_max_bid(int $productId): ?float { return 90.0; }
        };

        $provider = new CurrentBidProvider($reader, 100.0);

        $this->assertSame(100.0, $provider->get_current_bid(1));
    }

    /**
     * @requirement BR-003
     * @requirement FR-005
     * @babok BR-003
     * @babok FR-005
     */
    public function testReturnsStartPriceWhenBidEqualsStart(): void
    {
        $reader = new class implements BidReader {
            public function get_max_bid(int $productId): ?float { return 100.0; }
        };

        $provider = new CurrentBidProvider($reader, 100.0);

        $this->assertSame(100.0, $provider->get_current_bid(1));
    }
}
