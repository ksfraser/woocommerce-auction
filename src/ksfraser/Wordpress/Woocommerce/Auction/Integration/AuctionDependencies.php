<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

use ksfraser\Wordpress\Woocommerce\Integration\DependencyChecker;

final class AuctionDependencies
{
    /** @var DependencyChecker */
    private $checker;

    public function __construct(?DependencyChecker $checker = null)
    {
        $this->checker = $checker ?: new DependencyChecker();
    }

    /**
     * @return array<int, string>
     */
    public function missing(): array
    {
        $missing = array();
        if ($this->checker->missingClass('WooCommerce')) {
            $missing[] = 'WooCommerce';
        }
        if ($this->checker->missingFunction('add_action')) {
            $missing[] = 'WordPress hooks';
        }

        return $missing;
    }

    public function isReady(): bool
    {
        return $this->missing() === array();
    }
}
