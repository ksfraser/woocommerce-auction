<?php
/*
 * This file belongs to the YIT Framework.
 *
 * This source file is subject to the GNU GENERAL PUBLIC LICENSE (GPL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://www.gnu.org/licenses/gpl-3.0.txt
 */
if ( ! defined( 'YITH_WCACT_VERSION' ) ) {
    exit( 'Direct access forbidden.' );
}

/**
 *
 *
 * @class      YITH_AUCTIONS
 * @package    Yithemes
 * @since      Version 1.0.0
 * @author     Your Inspiration Themes
 * @requirement FR-001
 * @babok FR-001
 */

if ( ! class_exists( 'WC_Product_Auction' ) ) {
    /**
     * Class WC_Product_Auction
     *
     * @author Carlos Rodríguez <carlos.rodriguez@yourinspiration.it>
     */
    class WC_Product_Auction extends WC_Product {
        /**
         * Constructor gets the post object and sets the ID for the loaded product.
         *
         * @param int|WC_Product|object $product Product ID, post object, or product object
         */

        protected $status = false;

        public function __construct( $product ) {
            //Compatibility between 2.6 and 2.7
            yit_set_prop($this,'manage_stock','yes');
            
            if ( $this instanceof WC_Data ) {
                $this->set_stock_quantity(1);
            } else {
                $this->stock = 1;
                $this->product_type = 'auction';
            }
            parent::__construct( $product );
        }
        /**
         * Get internal type.
         *
         * @since 2.7.0
         * @return string
         */
        public function get_type() {
            return 'auction';
        }
        /**
         *  Get current bid of the product.
         *
         */
        public function get_price( $context = 'view' ) {
            if ( $this instanceof WC_Data ) {
                $price = $this->get_prop( 'price', $context );

                return '' !== $price ? $price : $this->get_current_bid();
            } else {
                return apply_filters( 'woocommerce_get_price', isset( $this->price ) ? $this->price : $this->get_current_bid(), $this );
            }
        }

        public function get_current_bid() {
            if ($this->is_dutch()) {
                $price = $this->get_current_dutch_price();
                $the_current_bid = apply_filters( 'yith_wcact_get_current_bid', $price, $this );
                yit_set_prop($this,'current_bid',$the_current_bid);
                return $the_current_bid;
            }
            $bids    = YITH_Auctions()->bids;
            $current_bid = yit_get_prop($this,'_yith_auction_start_price');
            $max_bid = $bids->get_max_bid($this->get_id());

            if ($max_bid && isset($max_bid->bid) && $max_bid->bid >= $current_bid) {

                $current_bid = $max_bid->bid;
            }
            $the_current_bid = apply_filters( 'yith_wcact_get_current_bid', $current_bid, $this );
            yit_set_prop($this,'current_bid',$the_current_bid);

            return $the_current_bid;
        }



        /**
         * Get start price (minimum starting bid) of the product.
         *
         * @return float|false The start price or false if not set.
         *
         * @requirement REQ-001 Starting bid (minimum bid)
         */
        public function get_start_price() {
            $start_price = yit_get_prop($this,'_yith_auction_start_price');
            return isset( $start_price ) ? $start_price : false;
        }

        /**
         * Get the reserve price for this auction product.
         *
         * The reserve price must be met for the auction to complete.
         * If the highest bid is below the reserve price, the auction is not completed.
         *
         * @return float The reserve price, or 0 if none set.
         *
         * @requirement REQ-003 Reserve price
         */
        public function get_reserve_price() {
            $reserve_price = yit_get_prop( $this, '_yith_auction_reserve_price' );
            return ( isset( $reserve_price ) && '' !== $reserve_price ) ? (float) $reserve_price : 0.0;
        }

        /**
         * Check if the reserve price has been met.
         *
         * @return bool True if reserve is met (or no reserve), false otherwise.
         *
         * @requirement REQ-003 Reserve price
         */
        public function is_reserve_met() {
            $reserve = $this->get_reserve_price();

            if ( $reserve <= 0 ) {
                return true; // No reserve price set
            }

            $current_bid = $this->get_current_bid();

            return ( (float) $current_bid >= $reserve );
        }

        /**
         * Get the minimum bid increment for the current price of this product.
         *
         * Delegates to YITH_WCACT_Bid_Increment to look up the appropriate
         * increment based on price range configuration.
         *
         * @return float The bid increment amount.
         *
         * @requirement REQ-002 Bid increment by price range
         */
        public function get_bid_increment() {
            $strategy = $this->get_increment_strategy();
            $current_price = (float) $this->get_price();
            $start = $this->get_start_price();
            $start_price = (false !== $start && (float) $start > 0) ? (float) $start : 0.0;

            if ('fixed' === $strategy) {
                return $this->get_fixed_increment_amount();
            }
            if ('percentage' === $strategy) {
                // Percentage of current (or start) price; minimum 0.01.
                $base = $current_price > 0 ? $current_price : $start_price;
                return max(0.01, round($base * ($this->get_percentage_increment() / 100), 2));
            }

            $bid_increment = YITH_WCACT_Bid_Increment::get_instance();
            return $bid_increment->get_increment_for_price( $current_price, $this->get_id() );
        }

        /**
         * Get the minimum allowed next bid.
         *
         * Current price + bid increment for the current price range.
         *
         * @return float Minimum next bid amount.
         *
         * @requirement REQ-001 Starting bid
         * @requirement REQ-002 Bid increment by price range
         */
        public function get_auction_type() {
            $type = yit_get_prop($this, '_yith_auction_type', true);
            $type = $type ? sanitize_key((string) $type) : 'english';
            return in_array($type, array('english', 'dutch', 'sealed'), true) ? $type : 'english';
        }

        public function is_dutch() {
            return $this->get_auction_type() === 'dutch';
        }

        public function is_sealed() {
            return $this->get_auction_type() === 'sealed';
        }

        public function get_quantity() {
            $qty = yit_get_prop($this, '_yith_auction_quantity', true);
            $qty = ('' === $qty || false === $qty || null === $qty) ? 1 : absint($qty);
            return $qty > 0 ? $qty : 1;
        }

        public function get_increment_strategy() {
            $strategy = yit_get_prop($this, '_yith_auction_increment_strategy', true);
            $strategy = $strategy ? sanitize_key((string) $strategy) : 'banded';
            return in_array($strategy, array('banded', 'fixed', 'percentage'), true) ? $strategy : 'banded';
        }

        public function get_fixed_increment_amount() {
            $v = yit_get_prop($this, '_yith_auction_fixed_increment', true);
            return ('' !== $v && false !== $v && null !== $v) ? max(0.01, (float) $v) : 1.0;
        }

        public function get_percentage_increment() {
            $v = yit_get_prop($this, '_yith_auction_percentage_increment', true);
            return ('' !== $v && false !== $v && null !== $v) ? max(0.01, (float) $v) : 10.0;
        }

        public function get_dutch_decrement_amount() {
            $v = yit_get_prop($this, '_yith_auction_dutch_decrement', true);
            return ('' !== $v && false !== $v && null !== $v) ? max(0.01, (float) $v) : 1.0;
        }

        public function get_dutch_decrement_interval() {
            $v = yit_get_prop($this, '_yith_auction_dutch_interval', true);
            return ('' !== $v && false !== $v && null !== $v) ? max(1, absint($v)) : 60;
        }

        public function get_dutch_floor_price() {
            // Requirement: Dutch reserve price is the floor.
            $reserve = $this->get_reserve_price();
            if ($reserve > 0) {
                return $reserve;
            }
            $start = $this->get_start_price();
            return (false !== $start && (float) $start > 0) ? 0.0 : 0.0;
        }

        public function get_current_dutch_price($now = null) {
            $start = $this->get_start_price();
            $start_price = (false !== $start && (float) $start > 0) ? (float) $start : (float) $this->get_price();
            $start_time = yit_get_prop($this, '_yith_auction_for', true);
            $start_ts = $start_time ? absint($start_time) : time();
            $now_ts = $now ? (is_numeric($now) ? (int) $now : strtotime((string) $now)) : time();
            if ($now_ts < $start_ts) {
                return $start_price;
            }
            $interval = $this->get_dutch_decrement_interval();
            $decrement = $this->get_dutch_decrement_amount();
            $steps = (int) floor(($now_ts - $start_ts) / $interval);
            $price = $start_price - ($steps * $decrement);
            $floor = $this->get_dutch_floor_price();
            if ($price < $floor) {
                $price = $floor;
            }
            return max(0.0, (float) $price);
        }

        public function get_minimum_bid() {
            if ($this->is_dutch()) {
                return $this->get_current_dutch_price();
            }
            $bids      = YITH_Auctions()->bids;
            $max_bid   = $bids->get_max_bid( $this->get_id() );
            $increment = $this->get_bid_increment();

            if ( $max_bid && isset( $max_bid->bid ) ) {
                return (float) $max_bid->bid + $increment;
            }

            // No bids yet: minimum is the start price
            $start = $this->get_start_price();
            return ( false !== $start && (float) $start > 0 ) ? (float) $start : $increment;
        }


        /**
         *  Check if the auction is start.
         *
         */
        public function is_start() {
            $start_time = yit_get_prop($this,'_yith_auction_for');
            if ( isset($start_time) && $start_time ){

                $date_for = $start_time;
                $date_now = strtotime('now');

                if( $date_for <= $date_now){

                    return TRUE;

                } else{

                    return FALSE;
                }

            } else {

                return TRUE;
            }
        }

        /**
         *  Check if the auction is close.
         *
         */
        public function is_closed() {
            $end_time = yit_get_prop($this,'_yith_auction_to');
            if ( isset($end_time) && $end_time ) {
                $date_to = $end_time;
                $date_now = strtotime('now');

                if ( $date_to <= $date_now){

                    return TRUE;
                } else {
                    return FALSE;
                }


            } else {
                return TRUE;
            }
        }


        /**
         *  Check if the auction is paid
         *
         */
        public function is_paid(){
            $is_paid = yit_get_prop($this,'_yith_auction_paid_order');
            if (isset($is_paid) && $is_paid ) {

                return TRUE;

            } else {

                return FALSE;
            }
        }

        /**
         *  return status of auction
         *
         */
        public function get_auction_status(){

            if ( $this->is_start() && !$this->is_closed() ) {
                return 'started';

            } elseif ( $this->is_closed() ) {
                return 'finished';

            } else {
                return 'non-started';
            }
        }

    }

}




