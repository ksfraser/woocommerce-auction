<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use ksfraser\MockWordPress\TestCase;
use ksfraser\MockWooCommerce\Factory\ProductFactory;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BuyNowLink;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BuyNowLinkProvider;

final class BuyNowLinkProviderTest extends TestCase
{
    /**
     * The auction item was cloned from a regular product; Buy-Now links to it.
     *
     * @requirement FR-201
     * @babok FR-201
     */
    public function testProvidesLinkToTheProductClonedToMakeTheAuctionItem(): void
    {
        $auctionProduct = (new ProductFactory())
            ->id(42)
            ->type('auction')
            ->price(150.0)
            ->build();

        $provider = new BuyNowLinkProvider(
            static function (object $product): ?int {
                // The auction was cloned from regular product #9.
                return 9;
            }
        );

        $link = $provider->provide($auctionProduct);

        $this->assertInstanceOf(BuyNowLink::class, $link);
        $this->assertSame(9, $link->product_id());
        $this->assertStringContainsString('/product/9', $link->url());
        $this->assertSame('Buy Now', $link->label());
    }

    /**
     * @requirement FR-201
     * @babok FR-201
     */
    public function testReturnsNullWhenNoClonedSourceProduct(): void
    {
        $auctionProduct = (new ProductFactory())
            ->id(42)
            ->type('auction')
            ->price(150.0)
            ->build();

        $provider = new BuyNowLinkProvider(
            static function (object $product): ?int {
                return null;
            }
        );

        $this->assertNull($provider->provide($auctionProduct));
    }
}
