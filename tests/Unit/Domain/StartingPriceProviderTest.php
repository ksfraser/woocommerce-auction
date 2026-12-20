<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use ksfraser\MockWordPress\TestCase;
use ksfraser\MockWooCommerce\Factory\ProductFactory;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\StartingPriceProvider;

final class StartingPriceProviderTest extends TestCase
{
    /**
     * @requirement FR-100
     */
    public function testProvidesExplicitStartingPriceSeparateFromProductPrice(): void
    {
        $product = (new ProductFactory())
            ->type('auction')
            ->price(200.0)
            ->build();

        $provider = new StartingPriceProvider(100.0);

        $this->assertSame(100.0, $provider->get_starting_price($product));
    }

    /**
     * @requirement FR-100
     */
    public function testReturnsConfiguredStartingPriceEvenWhenProductPriceDiffers(): void
    {
        $product = (new ProductFactory())
            ->type('auction')
            ->price(50.0)
            ->build();

        $provider = new StartingPriceProvider(500.0);

        $this->assertSame(500.0, $provider->get_starting_price($product));
    }

    /**
     * @requirement FR-100
     */
    public function testAcceptsZeroStartingPrice(): void
    {
        $product = (new ProductFactory())
            ->type('auction')
            ->price(100.0)
            ->build();

        $provider = new StartingPriceProvider(0.0);

        $this->assertSame(0.0, $provider->get_starting_price($product));
    }
}
