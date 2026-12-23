<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultiItemWinner;

final class MultiItemWinnerTest extends TestCase
{
    /**
     * @requirement FR-106
     */
    public function testComputesTotalPayable(): void
    {
        $winner = new MultiItemWinner(3, 12.0, 2, [1, 4]);

        $this->assertSame(3, $winner->userId());
        $this->assertSame(12.0, $winner->amount());
        $this->assertSame(2, $winner->quantityWon());
        $this->assertSame([1, 4], $winner->itemNumbers());
        $this->assertSame(24.0, $winner->totalPayable());
    }

    /**
     * @requirement FR-106
     */
    public function testRejectsNegativeQuantityWon(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new MultiItemWinner(1, 10.0, -1, []);
    }
}
