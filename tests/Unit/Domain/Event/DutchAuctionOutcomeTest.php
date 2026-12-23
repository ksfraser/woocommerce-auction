<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Event;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\Event\DutchAuctionOutcome;

final class DutchAuctionOutcomeTest extends TestCase
{
    /**
     * @requirement FR-104
     */
    public function testWonOutcome(): void
    {
        $outcome = DutchAuctionOutcome::won(2, 80.0, 80.0, true);

        $this->assertTrue($outcome->isResolved());
        $this->assertSame(2, $outcome->winnerUserId());
        $this->assertSame(80.0, $outcome->winningBid());
        $this->assertSame(80.0, $outcome->currentPrice());
        $this->assertTrue($outcome->isReserveMet());
        $this->assertTrue($outcome->isAuctionEnded());
    }

    /**
     * @requirement FR-104
     */
    public function testOngoingOutcome(): void
    {
        $outcome = DutchAuctionOutcome::ongoing(90.0, false);

        $this->assertFalse($outcome->isResolved());
        $this->assertNull($outcome->winnerUserId());
        $this->assertNull($outcome->winningBid());
        $this->assertSame(90.0, $outcome->currentPrice());
        $this->assertFalse($outcome->isReserveMet());
        $this->assertTrue($outcome->isAuctionEnded());
    }

    /**
     * @requirement FR-104
     */
    public function testEndedNoWinnerOutcome(): void
    {
        $outcome = DutchAuctionOutcome::endedNoWinner(25.0, false);

        $this->assertFalse($outcome->isResolved());
        $this->assertNull($outcome->winnerUserId());
        $this->assertNull($outcome->winningBid());
        $this->assertSame(25.0, $outcome->currentPrice());
        $this->assertFalse($outcome->isReserveMet());
        $this->assertTrue($outcome->isAuctionEnded());
    }
}
