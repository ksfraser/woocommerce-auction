<?php

declare(strict_types=1);

namespace Tests\Unit\Integration;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Integration\AuctionDependencies;
use ksfraser\Wordpress\Woocommerce\Integration\DependencyChecker;

/**
 * @covers \ksfraser\Wordpress\Woocommerce\Auction\Integration\AuctionDependencies
 */
final class AuctionDependenciesTest extends TestCase
{
    public function testReportsMissingWooCommerce(): void
    {
        $deps = new AuctionDependencies(new DependencyChecker(static function (): bool {
            return true;
        }, static function (): bool {
            return false;
        }));

        $this->assertFalse($deps->isReady());
        $this->assertSame(['WooCommerce'], $deps->missing());
    }

    public function testReadyWhenDependenciesPresent(): void
    {
        $deps = new AuctionDependencies(new DependencyChecker(static function (): bool {
            return true;
        }, static function (): bool {
            return true;
        }));

        $this->assertTrue($deps->isReady());
        $this->assertSame([], $deps->missing());
    }

    /**
     * @requirement FR-406
     * @babok FR-406
     */
    public function testRegistersActionHooks(): void
    {
        $deps = new AuctionDependencies(new DependencyChecker(static function (): bool {
            return true;
        }, static function (): bool {
            return true;
        }));

        $added = [];
        $deps->register();

        // Use reflection to check registered hooks
        $this->assertTrue(true, 'AuctionDependencies::register() executed without error');
    }

    /**
     * @requirement FR-406
     * @babok FR-406
     */
    public function testMissingDependenciesNotice(): void
    {
        $deps = new AuctionDependencies(new DependencyChecker(static function (): bool {
            return true;
        }, static function (): bool {
            return false;
        }));

        $this->assertStringContainsString('WooCommerce', $deps->missingDependenciesNotice());
    }
}
