<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use ksfraser\MockWordPress\TestCase;
use ksfraser\MockWooCommerce\Factory\ProductFactory;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidValidator;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\FixedBidIncrementRule;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\PercentageBidIncrementRule;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\MultipleBidIncrementRule;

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

    /**
     * BidValidator without increment rule: backward compatible (bid > currentBid).
     *
     * @requirement FR-003
     * @babok FR-003
     */
    public function testValidatesBidWithoutIncrementRule(): void
    {
        $validator = new BidValidator();

        $this->assertTrue($validator->isValid(101.0, 100.0));
        $this->assertFalse($validator->isValid(100.0, 100.0));
        $this->assertFalse($validator->isValid(99.0, 100.0));
    }

    /**
     * BidValidator with fixed increment rule: bid must be on increment grid.
     * Start $100, increment $5: valid bids 100, 105, 110, ...
     *
     * @requirement FR-101
     * @babok FR-101
     */
    public function testValidatesBidWithFixedIncrementRule(): void
    {
        $validator = new BidValidator(new FixedBidIncrementRule(100.0, 5.0));

        // Current bid $100: next valid bids 105, 110, 115...
        $this->assertTrue($validator->isValid(105.0, 100.0));
        $this->assertTrue($validator->isValid(110.0, 100.0));
        $this->assertTrue($validator->isValid(120.0, 110.0));

        // Invalid: not on grid, below current, equal to current
        $this->assertFalse($validator->isValid(103.0, 100.0));
        $this->assertFalse($validator->isValid(105.0, 105.0));
        $this->assertFalse($validator->isValid(104.0, 105.0));
    }

    /**
     * BidValidator with percentage increment rule: bid must increase by percentage.
     * 10% increment: from $100, next valid bid >= $110.
     *
     * @requirement FR-101
     * @babok FR-101
     */
    public function testValidatesBidWithPercentageIncrementRule(): void
    {
        $validator = new BidValidator(new PercentageBidIncrementRule(10.0));

        $this->assertTrue($validator->isValid(110.0, 100.0));
        $this->assertTrue($validator->isValid(121.0, 110.0));
        $this->assertTrue($validator->isValid(115.0, 100.0)); // above minimum

        $this->assertFalse($validator->isValid(105.0, 100.0)); // only 5% increase
        $this->assertFalse($validator->isValid(100.0, 100.0)); // no increase
        $this->assertFalse($validator->isValid(99.0, 100.0));  // below current
    }

    /**
     * BidValidator with multiple increment rule: bid must be exact multiple.
     * Multiple $100: valid bids 100, 200, 300, ...
     *
     * @requirement FR-101
     * @babok FR-101
     */
    public function testValidatesBidWithMultipleIncrementRule(): void
    {
        $validator = new BidValidator(new MultipleBidIncrementRule(100.0));

        $this->assertTrue($validator->isValid(100.0, 0.0));
        $this->assertTrue($validator->isValid(200.0, 100.0));
        $this->assertTrue($validator->isValid(500.0, 200.0));

        $this->assertFalse($validator->isValid(150.0, 0.0));   // not multiple of 100
        $this->assertFalse($validator->isValid(250.0, 200.0)); // not multiple of 100
        $this->assertFalse($validator->isValid(200.0, 200.0)); // no increase
    }
}
