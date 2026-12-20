<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use ksfraser\MockWordPress\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\ReservePriceValidator;

final class ReservePriceValidatorTest extends TestCase
{
    /**
     * @requirement FR-102
     */
    public function testReportsReserveMetWhenBidEqualsReserve(): void
    {
        $validator = new ReservePriceValidator(100.0);

        $this->assertTrue($validator->is_reserve_met(100.0));
    }

    /**
     * @requirement FR-102
     */
    public function testReportsReserveMetWhenBidExceedsReserve(): void
    {
        $validator = new ReservePriceValidator(100.0);

        $this->assertTrue($validator->is_reserve_met(150.0));
    }

    /**
     * @requirement FR-102
     */
    public function testReportsReserveNotMetWhenBidBelowReserve(): void
    {
        $validator = new ReservePriceValidator(100.0);

        $this->assertFalse($validator->is_reserve_met(99.0));
    }

    /**
     * @requirement FR-102
     */
    public function testReportsReserveMetWhenReserveIsZero(): void
    {
        $validator = new ReservePriceValidator(0.0);

        $this->assertTrue($validator->is_reserve_met(0.0));
    }
}
