<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Product;

use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidIncrementRangeRepository;
use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository;

/**
 * WooCommerce auction product type (English / Dutch, fixed, percentage, banded increments).
 *
 * Replaces legacy WC_Product_Auction with a PSR-4 class using injected repositories.
 *
 * @requirement FR-001
 * @babok FR-001
 */
class AuctionProduct extends \WC_Product
{
    /** @var BidRepository|null */
    private $bidRepository;

    /** @var BidIncrementRangeRepository|null */
    private $incrementRepository;

    protected $status = false;

    /**
     * @param int|\WC_Product|object $product Product ID, post object, or product object.
     */
    public function __construct($product = 0)
    {
        if ($this instanceof \WC_Data) {
            $this->set_stock_quantity(1);
        } else {
            $this->stock = 1;
            $this->product_type = 'auction';
        }
        parent::__construct($product);
    }

    public function setRepositories(BidRepository $bids, BidIncrementRangeRepository $increments): void
    {
        $this->bidRepository = $bids;
        $this->incrementRepository = $increments;
    }

    public function get_type(): string
    {
        return 'auction';
    }

    private function bids(): BidRepository
    {
        if ($this->bidRepository === null) {
            $this->bidRepository = new BidRepository();
        }

        return $this->bidRepository;
    }

    private function increments(): BidIncrementRangeRepository
    {
        if ($this->incrementRepository === null) {
            $this->incrementRepository = new BidIncrementRangeRepository();
        }

        return $this->incrementRepository;
    }

    private function meta(string $key)
    {
        if (method_exists($this, 'get_meta')) {
            return $this->get_meta($key, true);
        }

        return get_post_meta($this->get_id(), $key, true);
    }

    public function get_price($context = 'view')
    {
        if ($this instanceof \WC_Data) {
            $price = $this->get_prop('price', $context);

            return '' !== $price && null !== $price ? $price : $this->get_current_bid();
        }

        return apply_filters('woocommerce_get_price', isset($this->price) ? $this->price : $this->get_current_bid(), $this);
    }

    public function get_current_bid()
    {
        if ($this->is_dutch()) {
            $currentBid = $this->get_current_dutch_price();
        } else {
            $currentBid = $this->get_start_price();
            if (false === $currentBid) {
                $currentBid = 0.0;
            }
            $maxBid = $this->bids()->getMaxBidRow($this->get_id());
            if ($maxBid && (float) $maxBid->bid >= (float) $currentBid) {
                $currentBid = (float) $maxBid->bid;
            }
        }

        $theCurrentBid = (float) apply_filters('ksf_wcact_get_current_bid', $currentBid, $this);
        if ($this instanceof \WC_Data) {
            $this->set_prop('current_bid', $theCurrentBid);
        }

        return $theCurrentBid;
    }

    /**
     * @return float|false
     */
    public function get_start_price()
    {
        $startPrice = $this->meta('_yith_auction_start_price');

        return '' !== $startPrice && false !== $startPrice && null !== $startPrice ? (float) $startPrice : false;
    }

    public function get_reserve_price(): float
    {
        $reserve = $this->meta('_yith_auction_reserve_price');

        return '' !== $reserve && false !== $reserve && null !== $reserve ? (float) $reserve : 0.0;
    }

    public function is_reserve_met(): bool
    {
        $reserve = $this->get_reserve_price();
        if ($reserve <= 0) {
            return true;
        }

        return (float) $this->get_current_bid() >= $reserve;
    }

    public function get_auction_type(): string
    {
        $type = sanitize_key((string) $this->meta('_yith_auction_type'));

        return in_array($type, array('english', 'dutch'), true) ? $type : 'english';
    }

    public function is_dutch(): bool
    {
        return 'dutch' === $this->get_auction_type();
    }

    public function get_quantity(): int
    {
        $qty = $this->meta('_yith_auction_quantity');
        $qty = ('' === $qty || false === $qty || null === $qty) ? 1 : absint($qty);

        return $qty > 0 ? $qty : 1;
    }

    public function get_increment_strategy(): string
    {
        $strategy = sanitize_key((string) $this->meta('_yith_auction_increment_strategy'));

        return in_array($strategy, array('banded', 'fixed', 'percentage'), true) ? $strategy : 'banded';
    }

    public function get_fixed_increment_amount(): float
    {
        $value = $this->meta('_yith_auction_fixed_increment');

        return '' !== $value && false !== $value && null !== $value ? max(0.01, (float) $value) : 1.0;
    }

    public function get_percentage_increment(): float
    {
        $value = $this->meta('_yith_auction_percentage_increment');

        return '' !== $value && false !== $value && null !== $value ? max(0.01, (float) $value) : 10.0;
    }

    public function get_dutch_decrement_amount(): float
    {
        $value = $this->meta('_yith_auction_dutch_decrement');

        return '' !== $value && false !== $value && null !== $value ? max(0.01, (float) $value) : 1.0;
    }

    public function get_dutch_decrement_interval(): int
    {
        $value = $this->meta('_yith_auction_dutch_interval');

        return '' !== $value && false !== $value && null !== $value ? max(1, absint($value)) : 60;
    }

    public function get_dutch_floor_price(): float
    {
        $reserve = $this->get_reserve_price();

        return $reserve > 0 ? $reserve : 0.0;
    }

    public function get_current_dutch_price($now = null): float
    {
        $start = $this->get_start_price();
        $startPrice = false !== $start && (float) $start > 0 ? (float) $start : (float) $this->get_price();
        $startTime = $this->meta('_yith_auction_for');
        $startTs = $startTime ? absint($startTime) : time();
        $nowTs = $now ? (is_numeric($now) ? (int) $now : strtotime((string) $now)) : time();

        if ($nowTs < $startTs) {
            return $startPrice;
        }

        $steps = (int) floor(($nowTs - $startTs) / $this->get_dutch_decrement_interval());
        $price = $startPrice - ($steps * $this->get_dutch_decrement_amount());
        $floor = $this->get_dutch_floor_price();
        if ($price < $floor) {
            $price = $floor;
        }

        return max(0.0, (float) $price);
    }

    public function get_bid_increment(): float
    {
        $strategy = $this->get_increment_strategy();
        $currentPrice = (float) $this->get_price();
        $start = $this->get_start_price();
        $startPrice = false !== $start && (float) $start > 0 ? (float) $start : 0.0;

        if ('fixed' === $strategy) {
            return $this->get_fixed_increment_amount();
        }
        if ('percentage' === $strategy) {
            $base = $currentPrice > 0 ? $currentPrice : $startPrice;

            return max(0.01, round($base * ($this->get_percentage_increment() / 100), 2));
        }

        return $this->increments()->getIncrementForPrice($currentPrice, $this->get_id());
    }

    public function get_minimum_bid(): float
    {
        if ($this->is_dutch()) {
            return $this->get_current_dutch_price();
        }

        $increment = $this->get_bid_increment();
        $maxBid = $this->bids()->getMaxBidRow($this->get_id());
        if ($maxBid && isset($maxBid->bid)) {
            return (float) $maxBid->bid + $increment;
        }

        $start = $this->get_start_price();

        return false !== $start && (float) $start > 0 ? (float) $start : $increment;
    }

    public function is_start(): bool
    {
        $startTime = $this->meta('_yith_auction_for');
        if ($startTime) {
            return (int) $startTime <= strtotime('now');
        }

        return true;
    }

    public function is_closed(): bool
    {
        $endTime = $this->meta('_yith_auction_to');
        if ($endTime) {
            return (int) $endTime <= strtotime('now');
        }

        return true;
    }

    public function is_paid(): bool
    {
        $isPaid = $this->meta('_yith_auction_paid_order');

        return isset($isPaid) && (bool) $isPaid;
    }

    public function get_auction_status(): string
    {
        if ($this->is_start() && !$this->is_closed()) {
            return 'started';
        }
        if ($this->is_closed()) {
            return 'finished';
        }

        return 'non-started';
    }
}
