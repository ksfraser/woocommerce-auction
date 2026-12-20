<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use ksfraser\MockWordPress\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\AuctionLifecycle;

final class AuctionLifecycleTest extends TestCase
{
    /**
     * @requirement BR-003
     * @requirement FR-005
     * @babok BR-003
     * @babok FR-005
     */
    public function testAuctionNotStartedWhenStartTimeInFuture(): void
    {
        $meta = ['_yith_auction_for' => (string) (time() + 3600), '_yith_auction_to' => (string) (time() + 7200)];
        $lifecycle = new AuctionLifecycle(time(), static function (string $key) use ($meta): ?string {
            return $meta[$key] ?? null;
        });

        $this->assertFalse($lifecycle->is_start());
        $this->assertFalse($lifecycle->is_closed());
        $this->assertSame('non-started', $lifecycle->get_auction_status());
    }

    /**
     * @requirement BR-003
     * @requirement FR-005
     * @babok BR-003
     * @babok FR-005
     */
    public function testAuctionStartedWhenStartTimePassedAndNotClosed(): void
    {
        $meta = ['_yith_auction_for' => (string) (time() - 3600), '_yith_auction_to' => (string) (time() + 3600)];
        $lifecycle = new AuctionLifecycle(time(), static function (string $key) use ($meta): ?string {
            return $meta[$key] ?? null;
        });

        $this->assertTrue($lifecycle->is_start());
        $this->assertFalse($lifecycle->is_closed());
        $this->assertSame('started', $lifecycle->get_auction_status());
    }

    /**
     * @requirement BR-003
     * @requirement FR-005
     * @babok BR-003
     * @babok FR-005
     */
    public function testAuctionFinishedWhenEndTimePassed(): void
    {
        $meta = ['_yith_auction_for' => (string) (time() - 7200), '_yith_auction_to' => (string) (time() - 3600)];
        $lifecycle = new AuctionLifecycle(time(), static function (string $key) use ($meta): ?string {
            return $meta[$key] ?? null;
        });

        $this->assertTrue($lifecycle->is_start());
        $this->assertTrue($lifecycle->is_closed());
        $this->assertSame('finished', $lifecycle->get_auction_status());
    }

    /**
     * @requirement BR-003
     * @requirement FR-005
     * @babok BR-003
     * @babok FR-005
     */
    public function testDefaultsToFinishedWhenNoTimesConfigured(): void
    {
        $meta = [];
        $lifecycle = new AuctionLifecycle(time(), static function (string $key): ?string {
            return null;
        });

        // No start/end: start defaults true, end defaults true (closed) => finished.
        $this->assertTrue($lifecycle->is_start());
        $this->assertTrue($lifecycle->is_closed());
        $this->assertSame('finished', $lifecycle->get_auction_status());
    }

    /**
     * @requirement BR-003
     * @requirement FR-005
     * @babok BR-003
     * @babok FR-005
     */
    public function testBoundaryStartTimeEqualToNowIsFinishedWhenNoEndTime(): void
    {
        $meta = ['_yith_auction_for' => (string) time(), '_yith_auction_to' => null];
        $lifecycle = new AuctionLifecycle(time(), static function (string $key) use ($meta): ?string {
            return $meta[$key] ?? null;
        });

        $this->assertTrue($lifecycle->is_start());
        // No end time => closed by legacy rule => finished, not started.
        $this->assertTrue($lifecycle->is_closed());
        $this->assertSame('finished', $lifecycle->get_auction_status());
    }
}
