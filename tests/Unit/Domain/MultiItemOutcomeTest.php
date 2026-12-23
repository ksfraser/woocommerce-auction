<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultiItemOutcome;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultiItemWinner;

final class MultiItemOutcomeTest extends TestCase
{
    /**
     * @requirement FR-106
     */
    public function testExposesOutcomeState(): void
    {
        $winners = [new MultiItemWinner(1, 5.0, 1, [1])];
        $outcome = new MultiItemOutcome($winners, 1, 2, true);

        $this->assertTrue($outcome->isResolved());
        $this->assertSame(1, $outcome->itemsAllocated());
        $this->assertSame(2, $outcome->remainingItems());
        $this->assertSame($winners, $outcome->winners());
    }
}
