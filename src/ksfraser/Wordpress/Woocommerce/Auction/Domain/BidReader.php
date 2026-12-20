<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Reads the highest bid for an auction product.
 *
 * Injected instead of the global YITH_WCACT_Bids singleton so the domain
 * stays free of WordPress/db singletons and is unit-testable.
 *
 * @requirement BR-003
 * @requirement FR-005
 * @babok BR-003
 * @babok FR-005
 */
interface BidReader
{
    public function get_max_bid(int $productId): ?float;
}
