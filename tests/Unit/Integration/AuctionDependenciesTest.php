<?php

declare(strict_types=1);

namespace Tests\Unit\Integration;

use ksfraser\MockWordPress\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Integration\AuctionDependencies;
use ksfraser\Wordpress\Woocommerce\Integration\DependencyChecker;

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
        $this->assertSame(array('WooCommerce'), $deps->missing());
    }

    public function testReadyWhenDependenciesPresent(): void
    {
        $deps = new AuctionDependencies(new DependencyChecker(static function (): bool {
            return true;
        }, static function (): bool {
            return true;
        }));

        $this->assertTrue($deps->isReady());
    }
}
