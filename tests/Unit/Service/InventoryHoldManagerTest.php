<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\DefaultInventoryHoldPolicy;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\StockType;
use ksfraser\Wordpress\Woocommerce\Auction\Service\InventoryHoldManager;
use ksfraser\Wordpress\Woocommerce\Auction\Service\StockAdapter;

final class InventoryHoldManagerTest extends TestCase
{
    private $stock;
    private $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stock = $this->createMock(StockAdapter::class);
        $this->manager = new InventoryHoldManager($this->stock, new DefaultInventoryHoldPolicy());
    }

    /**
     * Regular stock: hold is placed (stock reduced) before activation.
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testRegularStockIsHeldBeforeActivation(): void
    {
        $this->stock->method('getStockQuantity')->willReturn(10);
        $this->stock->method('getId')->willReturn(42);

        $this->stock->expects($this->once())
            ->method('setStockQuantity')
            ->with(8); // 10 - 2 auction items
        $this->stock->expects($this->once())
            ->method('updateMetaData')
            ->with('_yith_auction_hold_original_qty', 10);
        $this->stock->expects($this->once())
            ->method('save');

        $this->manager->placeHold(StockType::regular(), 2);
    }

    /**
     * Clearance stock: no hold is placed (stock untouched).
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testClearanceStockIsNotHeld(): void
    {
        $this->stock->method('getStockQuantity')->willReturn(10);
        $this->stock->method('getId')->willReturn(42);

        $this->stock->expects($this->never())->method('setStockQuantity');
        $this->stock->expects($this->never())->method('updateMetaData');
        $this->stock->expects($this->never())->method('save');

        $this->manager->placeHold(StockType::clearance(), 2);
    }

    /**
     * Hold is committed at activation (meta cleared, stock stays reduced).
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testHoldCommittedAtActivation(): void
    {
        $this->stock->method('getStockQuantity')->willReturn(10);
        $this->stock->method('getId')->willReturn(42);

        // First place a hold
        $this->stock->expects($this->once())
            ->method('updateMetaData')
            ->with('_yith_auction_hold_original_qty', 10);
        $this->stock->expects($this->once())
            ->method('setStockQuantity')
            ->with(8);
        $this->stock->expects($this->exactly(2))
            ->method('save');

        $this->manager->placeHold(StockType::regular(), 2);

        // Now commit
        $this->stock->expects($this->once())
            ->method('deleteMetaData')
            ->with('_yith_auction_hold_original_qty');

        $this->manager->commitHold();
    }

    /**
     * Hold is released if auction doesn't sell (stock restored).
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testHoldReleasedWhenAuctionDoesNotSell(): void
    {
        $this->stock->method('getStockQuantity')->willReturn(10);
        $this->stock->method('getId')->willReturn(42);

        // First place a hold to set the original qty meta
        $this->stock->expects($this->once())
            ->method('updateMetaData')
            ->with('_yith_auction_hold_original_qty', 10);
        $this->stock->expects($this->exactly(2))
            ->method('setStockQuantity')
            ->withConsecutive([8], [10]);
        $this->stock->expects($this->exactly(2))
            ->method('save');
        $this->manager->placeHold(StockType::regular(), 2);

        // Now release
        $this->stock->expects($this->once())
            ->method('deleteMetaData')
            ->with('_yith_auction_hold_original_qty');

        $this->manager->releaseHold();
    }

    /**
     * Cannot release a hold that was never placed.
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testReleaseHoldWithoutPlacedHoldIsNoop(): void
    {
        $this->stock->method('getStockQuantity')->willReturn(10);
        $this->stock->method('getId')->willReturn(42);

        $this->stock->expects($this->never())->method('setStockQuantity');
        $this->stock->expects($this->never())->method('deleteMetaData');
        $this->stock->expects($this->never())->method('save');

        $this->manager->releaseHold();
    }

    /**
     * Cannot commit a hold that was never placed.
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testCommitHoldWithoutPlacedHoldIsNoop(): void
    {
        $this->stock->method('getStockQuantity')->willReturn(10);
        $this->stock->method('getId')->willReturn(42);

        $this->stock->expects($this->never())->method('deleteMetaData');
        $this->stock->expects($this->never())->method('save');

        $this->manager->commitHold();
    }

    /**
     * Cannot place a hold if already holding.
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testPlaceHoldWhenAlreadyHoldingThrows(): void
    {
        $this->stock->method('getStockQuantity')->willReturn(10);
        $this->stock->method('getId')->willReturn(42);

        $this->stock->expects($this->once())
            ->method('updateMetaData')
            ->with('_yith_auction_hold_original_qty', 10);
        $this->stock->expects($this->once())
            ->method('setStockQuantity')
            ->with(8);
        $this->stock->expects($this->once())
            ->method('save');
        $this->manager->placeHold(StockType::regular(), 2);

        $this->expectException(\LogicException::class);
        $this->manager->placeHold(StockType::regular(), 1);
    }

    /**
     * Hold quantity cannot exceed available stock.
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testHoldQuantityExceedsStockThrows(): void
    {
        $this->stock->method('getStockQuantity')->willReturn(3);
        $this->stock->method('getId')->willReturn(42);

        $this->expectException(\InvalidArgumentException::class);
        $this->manager->placeHold(StockType::regular(), 5);
    }

    /**
     * Zero hold quantity is rejected.
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testHoldQuantityZeroThrows(): void
    {
        $this->stock->method('getStockQuantity')->willReturn(10);
        $this->stock->method('getId')->willReturn(42);

        $this->expectException(\InvalidArgumentException::class);
        $this->manager->placeHold(StockType::regular(), 0);
    }

    /**
     * isHolding() returns false before any hold, true after placeHold.
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testIsHolding(): void
    {
        $this->stock->method('getStockQuantity')->willReturn(10);
        $this->stock->method('getId')->willReturn(42);

        $this->assertFalse($this->manager->isHolding());

        $this->stock->expects($this->once())
            ->method('updateMetaData')
            ->with('_yith_auction_hold_original_qty', 10);
        $this->stock->expects($this->once())
            ->method('setStockQuantity')
            ->with(8);
        $this->stock->expects($this->once())
            ->method('save');
        $this->manager->placeHold(StockType::regular(), 2);

        $this->assertTrue($this->manager->isHolding());
        $this->assertSame(2, $this->manager->getHoldQuantity());
    }

    /**
     * Default policy is used when none is provided to constructor.
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testDefaultPolicyWhenNoneProvided(): void
    {
        $this->stock->method('getStockQuantity')->willReturn(10);
        $this->stock->method('getId')->willReturn(42);

        $manager = new InventoryHoldManager($this->stock);

        $this->stock->expects($this->once())
            ->method('updateMetaData')
            ->with('_yith_auction_hold_original_qty', 10);
        $this->stock->expects($this->once())
            ->method('setStockQuantity')
            ->with(7);
        $this->stock->expects($this->once())
            ->method('save');
        $manager->placeHold(StockType::regular(), 3);

        $this->assertTrue($manager->isHolding());
    }
}
