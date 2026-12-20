<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\DefaultInventoryHoldPolicy;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\InventoryHoldDecision;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\InventoryHoldPolicy;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\StockType;

final class InventoryHoldPolicyTest extends TestCase
{
    private InventoryHoldPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new DefaultInventoryHoldPolicy();
    }

    /**
     * Regular stock items get a hold before activation (can't be sold elsewhere).
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testRegularStockIsHeldBeforeActivation(): void
    {
        $decision = $this->policy->shouldHold(StockType::regular());

        $this->assertTrue($decision->shouldHold());
        $this->assertTrue($decision->stockType()->isRegular());
        $this->assertStringContainsString('hold', $decision->reason());
    }

    /**
     * Clearance items are not held (may never sell at auction, keep sellable).
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testClearanceStockIsNotHeldBeforeActivation(): void
    {
        $decision = $this->policy->shouldHold(StockType::clearance());

        $this->assertFalse($decision->shouldHold());
        $this->assertTrue($decision->stockType()->isClearance());
        $this->assertStringContainsString('no hold', $decision->reason());
    }

    /**
     * The decision carries a reason for auditing/admin display.
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testDecisionCarriesReason(): void
    {
        $held = $this->policy->shouldHold(StockType::regular());
        $notHeld = $this->policy->shouldHold(StockType::clearance());

        $this->assertSame('hold: regular stock reserved for auction', $held->reason());
        $this->assertSame('no hold: clearance stock remains sellable', $notHeld->reason());
    }

    /**
     * StockType::regular() and ::clearance() are distinct types.
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testStockTypeRegularAndClearanceDistinct(): void
    {
        $this->assertTrue(StockType::regular()->isRegular());
        $this->assertFalse(StockType::regular()->isClearance());
        $this->assertFalse(StockType::clearance()->isRegular());
        $this->assertTrue(StockType::clearance()->isClearance());
        $this->assertNotSame((string) StockType::regular(), (string) StockType::clearance());
    }
}
