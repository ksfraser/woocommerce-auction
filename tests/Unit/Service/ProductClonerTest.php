<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Service\ProductCloner;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\StockType;

final class ProductClonerTest extends TestCase
{
    private $cloner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cloner = new ProductCloner();
    }

    /**
     * Cloning maps product fields to auction product data.
     *
     * @requirement FR-305
     * @babok FR-305
     */
    public function testCloneMapsProductFields(): void
    {
        $source = [
            'ID' => 100,
            'post_title' => 'Vintage Wine Case',
            'post_content' => 'A fine collection of wines.',
            'post_excerpt' => 'Fine wines from Bordeaux.',
            'post_status' => 'publish',
            'post_type' => 'product',
            'regular_price' => '89.99',
            'sale_price' => '',
            'stock_quantity' => 12,
            'stock_status' => 'instock',
            'sku' => 'VW-001',
            'weight' => '5.0',
            'length' => '12.0',
            'width' => '8.0',
            'height' => '4.0',
        ];

        $result = $this->cloner->mapProductData($source, StockType::regular());

        $this->assertSame('Vintage Wine Case', $result['post_title']);
        $this->assertSame('product', $result['post_type']);
        $this->assertSame('publish', $result['post_status']);
        $this->assertSame('89.99', $result['_regular_price']);
        $this->assertSame(12, $result['stock_quantity']);
        $this->assertSame('instock', $result['_stock_status']);
        $this->assertSame('VW-001', $result['_sku']);
        $this->assertSame('5.0', $result['_weight']);
    }

    /**
     * Cloned product is marked as auction type with start/end times.
     *
     * @requirement FR-305
     * @babok FR-305
     */
    public function testCloneSetsAuctionMeta(): void
    {
        $source = ['ID' => 100, 'post_title' => 'Test Product', 'post_type' => 'product'];
        $startTime = '2026-06-01 10:00:00';
        $endTime = '2026-06-08 10:00:00';

        $result = $this->cloner->setAuctionMeta($source, $startTime, $endTime, 10.0, 100.0);

        $this->assertSame('auction', $result['_yith_auction_type']);
        $this->assertSame($startTime, $result['_yith_auction_start']);
        $this->assertSame($endTime, $result['_yith_auction_end']);
        $this->assertSame(10.0, $result['_yith_auction_start_price']);
        $this->assertSame(100.0, $result['_yith_auction_reserve_price']);
        $this->assertSame('pending', $result['_yith_auction_status']);
    }

    /**
     * Null reserve price defaults to 0.0.
     *
     * @requirement FR-305
     * @babok FR-305
     */
    public function testCloneSetsAuctionMetaNullReservePrice(): void
    {
        $source = ['ID' => 100, 'post_title' => 'Test Product', 'post_type' => 'product'];

        $result = $this->cloner->setAuctionMeta($source, '2026-06-01 10:00:00', '2026-06-08 10:00:00', 10.0, null);

        $this->assertSame(0.0, $result['_yith_auction_reserve_price']);
    }

    /**
     * Regular stock triggers inventory hold before activation.
     *
     * @requirement FR-304
     * @requirement FR-305
     * @babok FR-304
     * @babok FR-305
     */
    public function testRegularStockTriggersHold(): void
    {
        $source = ['ID' => 100, 'post_title' => 'Test', 'post_type' => 'product', 'stock_quantity' => 12];

        $result = $this->cloner->prepareInventoryHold($source, StockType::regular(), 12);

        $this->assertSame(0, $result['stock_quantity']); // held, reduced to 0
        $this->assertSame(12, $result['_yith_auction_hold_original_qty']);
        $this->assertTrue($result['_yith_auction_inventory_held']);
    }

    /**
     * Clearance stock skips hold (stays sellable).
     *
     * @requirement FR-304
     * @requirement FR-305
     * @babok FR-304
     * @babok FR-305
     */
    public function testClearanceStockSkipsHold(): void
    {
        $source = ['ID' => 100, 'post_title' => 'Test', 'post_type' => 'product', 'stock_quantity' => 12];

        $result = $this->cloner->prepareInventoryHold($source, StockType::clearance(), 12);

        $this->assertSame(12, $result['stock_quantity']); // unchanged
        $this->assertArrayNotHasKey('_yith_auction_hold_original_qty', $result);
        $this->assertFalse($result['_yith_auction_inventory_held']);
    }

    /**
     * Source product validation: must be a product type.
     *
     * @requirement FR-305
     * @babok FR-305
     */
    public function testValidateSourceProductRequiresProductType(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->cloner->validateSourceProduct(['post_type' => 'post']);
    }

    /**
     * Valid source product passes validation.
     *
     * @requirement FR-305
     * @babok FR-305
     */
    public function testValidateSourceProductValid(): void
    {
        $result = $this->cloner->validateSourceProduct(['post_type' => 'product', 'ID' => 100]);
        $this->assertTrue($result);
    }

    /**
     * Missing source fields use empty defaults.
     *
     * @requirement FR-305
     * @babok FR-305
     */
    public function testMapProductDataMissingFieldsUseDefaults(): void
    {
        $source = ['ID' => 100, 'post_title' => 'Minimal', 'post_type' => 'product'];

        $result = $this->cloner->mapProductData($source, StockType::regular());

        $this->assertSame('Minimal', $result['post_title']);
        $this->assertSame('', $result['_sku']);
        $this->assertSame('', $result['_regular_price']);
        $this->assertSame('', $result['_sale_price']);
        $this->assertSame('', $result['_weight']);
        $this->assertSame(0, $result['stock_quantity']);
        $this->assertSame('instock', $result['_stock_status']);
        $this->assertSame('regular', $result['_yith_auction_stock_type']);
    }

    /**
     * Missing source product ID is rejected.
     *
     * @requirement FR-305
     * @babok FR-305
     */
    public function testValidateSourceProductMissingIdThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->cloner->validateSourceProduct(['post_type' => 'product', 'ID' => '']);
    }

    /**
     * Hold quantity cannot exceed source stock.
     *
     * @requirement FR-304
     * @babok FR-304
     */
    public function testHoldQuantityExceedsStockThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->cloner->prepareInventoryHold(
            ['ID' => 100, 'post_title' => 'Test', 'post_type' => 'product', 'stock_quantity' => 3],
            StockType::regular(),
            5
        );
    }
}
