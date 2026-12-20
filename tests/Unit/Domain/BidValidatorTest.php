<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use ksfraser\MockWordPress\TestCase;
use ksfraser\MockWooCommerce\Factory\ProductFactory;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidValidator;

final class BidValidatorTest extends TestCase
{
    /**
     * @dataProvider bidProvider
     * @requirement FR-003
     */
    public function testValidatesBidAgainstCurrentPrice(float $bid, float $currentBid, bool $expected): void
    {
        $product = (new ProductFactory())
            ->type('auction')
            ->price($currentBid)
            ->build();

        $validator = new BidValidator();

        $this->assertSame($expected, $validator->isValid($bid, (float) $product->get_price()));
    }

    /**
     * @return array<string, array{0: float, 1: float, 2: bool}>
     */
    public function bidProvider(): array
    {
        return [
            'higher bid accepted' => [101.0, 100.0, true],
            'equal bid rejected' => [100.0, 100.0, false],
            'lower bid rejected' => [99.0, 100.0, false],
        ];
    }
}
