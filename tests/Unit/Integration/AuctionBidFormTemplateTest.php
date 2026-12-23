<?php

declare(strict_types=1);

namespace Tests\Unit\Integration;

use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
final class AuctionBidFormTemplateTest extends TestCase
{
    /**
     * @requirement FR-005
     * @babok UC-003
     */
    public function testAuctionBidTemplateDefaultsToMinimumBid(): void
    {
        if (!class_exists('WC_Product_Auction')) {
            require_once __DIR__ . '/../../../includes/class.yith-wcact-auction-product.php';
        }
        if (!function_exists('wc_get_template')) {
            // not available in unit bootstrap
        }

        $product = $this->getMockBuilder(\WC_Product_Auction::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get_availability', 'is_in_stock', 'is_start', 'is_closed', 'get_bid_increment', 'get_minimum_bid', 'get_id', 'get_price'])
            ->getMock();
        $product->method('get_availability')->willReturn(['availability' => '', 'class' => '']);
        $product->method('is_in_stock')->willReturn(true);
        $product->method('is_start')->willReturn(true);
        $product->method('is_closed')->willReturn(false);
        $product->method('get_bid_increment')->willReturn(5.0);
        $product->method('get_minimum_bid')->willReturn(25.0);
        $product->method('get_id')->willReturn(123);
        $product->method('get_price')->willReturn(20.0);

        $GLOBALS['product'] = $product;

        // stubs needed by template
        if (!function_exists('yit_get_prop')) {
            // bootstrap defines it
        }

        ob_start();
        include __DIR__ . '/../../../templates/woocommerce/single-product/add-to-cart/auction.php';
        $html = ob_get_clean();

        $this->assertStringContainsString('id="_actual_bid"', $html);
        $this->assertStringContainsString('value="25"', $html);
        $this->assertStringContainsString('min="25"', $html);
    }
}
