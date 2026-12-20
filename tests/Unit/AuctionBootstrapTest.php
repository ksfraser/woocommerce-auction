<?php

declare(strict_types=1);

namespace Tests\Unit;

use ksfraser\MockWordPress\TestCase;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

final class AuctionBootstrapTest extends TestCase
{
    public function testPsr4RootIsMapped(): void
    {
        $this->assertTrue(class_exists(\ksfraser\Wordpress\Woocommerce\Auction\Domain\BidValidator::class));
        $this->assertInstanceOf(PHPUnitTestCase::class, $this);
    }
}
