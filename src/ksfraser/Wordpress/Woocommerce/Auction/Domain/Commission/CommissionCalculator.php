<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Commission;

/**
 * Computes commission on a winning bid by delegating to a commission model.
 *
 * @requirement FR-104
 * @babok FR-104
 */
final class CommissionCalculator
{
    /** @var CommissionModel */
    private $model;

    public function __construct(CommissionModel $model)
    {
        $this->model = $model;
    }

    public function commission(float $bid): float
    {
        return $this->model->calculate($bid);
    }
}
