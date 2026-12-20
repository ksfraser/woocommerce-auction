<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use ksfraser\MockWordPress\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\EntryFeeCalculator;

final class EntryFeeCalculatorTest extends TestCase
{
    /**
     * @requirement FR-103
     */
    public function testReturnsConfiguredEntryFee(): void
    {
        $calculator = new EntryFeeCalculator(10.0);

        $this->assertSame(10.0, $calculator->entry_fee());
    }

    /**
     * @requirement FR-103
     */
    public function testReturnsZeroWhenNoEntryFeeConfigured(): void
    {
        $calculator = new EntryFeeCalculator(0.0);

        $this->assertSame(0.0, $calculator->entry_fee());
    }
}
