<?php

declare(strict_types=1);

namespace Tests\Unit\Integration;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Integration\AuctionFrontend;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidValidator;
use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository;

/**
 * @covers \ksfraser\Wordpress\Woocommerce\Auction\Integration\AuctionFrontend
 */
final class AuctionFrontendTest extends TestCase
{
    private function makeFrontend(): AuctionFrontend
    {
        $bidValidator = new BidValidator();
        $bidRepository = new BidRepository($this->createMock(\wpdb::class), 'wp_yith_wcact_auction');

        return new AuctionFrontend($bidValidator, $bidRepository);
    }

    /**
     * @requirement FR-408
     * @babok FR-305
     */
    public function testGetAuctionDataReturnsExpectedFields(): void
    {
        $frontend = $this->makeFrontend();

        $product = $this->getMockBuilder(\WC_Product_Auction::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get_price'])
            ->addMethods(['is_type', 'get_name', 'get_meta'])
            ->getMock();
        $product->method('is_type')->willReturn(true);
        $product->method('get_price')->willReturn('15.00');
        $product->method('get_name')->willReturn('Test Auction');
        $product->method('get_meta')->willReturn('');

        $result = $frontend->getAuctionData(42, $product);

        $this->assertArrayHasKey('product_id', $result);
        $this->assertSame(42, $result['product_id']);
    }

    /**
     * @requirement FR-408
     * @babok FR-305
     */
    public function testGetAuctionDataReturnsEmptyForNonAuctionProduct(): void
    {
        $frontend = $this->makeFrontend();

        $product = $this->getMockBuilder(\WC_Product::class)
            ->disableOriginalConstructor()
            ->addMethods(['is_type'])
            ->getMock();
        $product->method('is_type')->willReturn(false);

        $result = $frontend->getAuctionData(999, $product);

        $this->assertEmpty($result);
    }
}
