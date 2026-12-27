<?php
/**
 * Notes class
 *
 * @author  Yithemes
 * @package YITH WooCommerce Auctions
 * @version 1.0.0
 */

if ( !defined( 'YITH_WCACT_VERSION' ) ) {
    exit( 'Direct access forbidden.' );
}

if ( !class_exists( 'YITH_WCACT_Auction_Ajax' ) ) {
    /**
     * YITH_WCACT_Auction_Ajax
     *
    * @since 1.0.0
    * @requirement FR-002
    * @babok FR-002
   */
    class YITH_WCACT_Auction_Ajax
    {

        /**
         * Single instance of the class
         *
         * @var \YITH_WCACT_Auction_Ajax
         * @since 1.0.0
         */
        protected static $instance;


        /**
         * Returns single instance of the class
         *
         * @return \YITH_WCACT_Auction_Ajax
         * @since 1.0.0
         */
        public static function get_instance() {
            $self = __CLASS__ . ( class_exists( __CLASS__ . '_Premium' ) ? '_Premium' : '' );

            if ( is_null( $self::$instance ) ) {
                $self::$instance = new $self;
            }

            return $self::$instance;
        }

        /**
         * Constructor
         *
         * @since  1.0.0
         * @author Carlos Rodríguez <carlos.rodriguez@yourinspiration.it>
         */
        public function __construct()
        {
            add_action('wp_ajax_yith_wcact_add_bid', array($this, 'yith_wcact_add_bid'));
            add_action('wp_ajax_nopriv_yith_wcact_add_bid', array($this, 'redirect_to_my_account'));

            /* Sealed-bid auction endpoints */
            add_action('wp_ajax_submit_sealed_bid', array($this, 'yith_wcact_submit_sealed_bid'));
            add_action('wp_ajax_nopriv_submit_sealed_bid', array($this, 'redirect_to_my_account'));
            add_action('wp_ajax_sealed_bid_status', array($this, 'yith_wcact_sealed_bid_status'));
            add_action('wp_ajax_nopriv_sealed_bid_status', array($this, 'redirect_to_my_account'));
            add_action('wp_ajax_reveal_sealed_bids', array($this, 'yith_wcact_reveal_sealed_bids'));
        }

        /**
         * Add a bid to the product.
         *
         * Validates bid against starting price, minimum increment, and current price.
         *
         * @since  1.3.0
         * @author Carlos Rodríguez <carlos.rodriguez@yourinspiration.it>
         *
         * @requirement REQ-001 Starting bid (minimum bid)
         * @requirement REQ-002 Bid increment by price range
         */
        public function yith_wcact_add_bid()
        {
            $userid = get_current_user_id();
            $user_can_make_bid = apply_filters( 'yith_wcact_user_can_make_bid', true, $userid );
            if ( !$user_can_make_bid ) {
                die();
            }

            if ($userid && isset($_POST['bid']) && isset($_POST['product'])) {
                $bid = floatval( sanitize_text_field( wp_unslash( $_POST['bid'] ) ) );
                $product_id = absint( apply_filters( 'yith_wcact_auction_product_id', absint( $_POST['product'] ) ) );
                $quantity = isset($_POST['quantity']) ? max(1, absint($_POST['quantity'])) : 1;
                $max_bid = isset($_POST['max_bid']) && $_POST['max_bid'] !== '' ? floatval( sanitize_text_field( wp_unslash( $_POST['max_bid'] ) ) ) : $bid;
                $date = date("Y-m-d H:i:s");
                $product = wc_get_product($product_id);

                $user_bid = array(
                    'user_id' => $userid,
                    'product_id' => $product_id,
                    'bid' => $bid,
                    'max_bid' => $max_bid,
                    'quantity' => $quantity,
                    'date' => $date,
                    'url' => get_permalink($product_id),
                    'bid_accepted' => false,
                );

                if ($product && $product->is_type('auction')) {
                    $bids = YITH_Auctions()->bids;
                    $exist_auctions = $bids->get_max_bid($product_id);
                    $minimum_bid = $product->get_minimum_bid();
                    $bid_increment = $product->get_bid_increment();
                    $max_qty = method_exists($product,'get_quantity') ? $product->get_quantity() : 1;
                    $user_bid['minimum_bid'] = $minimum_bid;
                    $user_bid['increment'] = $bid_increment;
                    $user_bid['auction_type'] = method_exists($product,'get_auction_type') ? $product->get_auction_type() : 'english';

                    if ($quantity > $max_qty) {
                        $user_bid['message'] = sprintf(__('Quantity cannot exceed %d.', 'yith-auctions-for-woocommerce'), $max_qty);
                        wp_send_json($user_bid);
                    }

                    if (method_exists($product,'is_dutch') && $product->is_dutch()) {
                        $current_dutch = $product->get_current_dutch_price();
                        $floor = $product->get_dutch_floor_price();
                        $user_bid['current_price'] = $current_dutch;
                        $user_bid['floor_price'] = $floor;
                        // Dutch: bidder submits max bid; it wins immediately if >= current price (and >= floor when floor set)
                        if ($max_bid >= $current_dutch && $current_dutch >= $floor) {
                            $bids->add_bid($userid, $product_id, $current_dutch, $date, $quantity, $max_bid);
                            $user_bid['bid_accepted'] = true;
                            $user_bid['bid'] = $current_dutch;
                            $user_bid['winning_price'] = $current_dutch;
                            yit_save_prop($product, '_price', $current_dutch);
                            yit_save_prop($product, '_yith_auction_closed_buy_now', 1);
                            do_action('yith_wcact_dutch_auction_won', $product_id, $userid, $current_dutch, $max_bid, $quantity);
                        } else {
                            $user_bid['message'] = __('Max bid must meet the current Dutch price.', 'yith-auctions-for-woocommerce');
                        }
                    } else {
                        // English ascending with proxy/max-bid support.
                        if ($max_bid < $bid) { $max_bid = $bid; }
                        $bid_accepted = false;
                        $current_highest = $exist_auctions ? (float) $exist_auctions->bid : 0.0;
                        $min_next = $exist_auctions ? $current_highest + $bid_increment : (float) $minimum_bid;
                        $rival_proxy = $bids->get_highest_proxy_max($product_id, $userid);

                        if ($rival_proxy && $rival_proxy->user_id != $userid && (float) $rival_proxy->max_bid >= $min_next) {
                            // Existing rival has a higher standing proxy: auto-outbid up to their max.
                            $auto_bid = min(max((float) $bid, $min_next), (float) $rival_proxy->max_bid);
                            if ($auto_bid >= $min_next) {
                                $bids->add_bid($userid, $product_id, $auto_bid, $date, $quantity, $max_bid);
                                $bid_accepted = true;
                                $user_bid['bid'] = $auto_bid;
                                $user_bid['proxy_outbid'] = true;
                            } else {
                                $user_bid['message'] = sprintf(__('Outbid. Your max bid must be at least %s.', 'yith-auctions-for-woocommerce'), wc_price($min_next));
                            }
                        } elseif ($bid >= $min_next) {
                            $bids->add_bid($userid, $product_id, $bid, $date, $quantity, $max_bid);
                            $bid_accepted = true;
                        } elseif ($max_bid >= $min_next) {
                            $bids->add_bid($userid, $product_id, $min_next, $date, $quantity, $max_bid);
                            $bid_accepted = true;
                            $user_bid['bid'] = $min_next;
                        } else {
                            $user_bid['message'] = sprintf(__('Bid must be at least %s.', 'yith-auctions-for-woocommerce'), wc_price($min_next));
                        }

                        $user_bid['bid_accepted'] = $bid_accepted;
                        $actual_price = $product->get_current_bid();
                        yit_save_prop($product,'_price', $actual_price);
                    }
                }
                wp_send_json($user_bid);
            }
            die();
        }

        /**
         * Redirect to user (My account)
         *
         * @since  1.0.0
         * @author Carlos Rodríguez <carlos.rodriguez@yourinspiration.it>
         */
        public function redirect_to_my_account()
        {
            if (!is_user_logged_in()) {
                $account = wc_get_page_permalink( 'myaccount');

                if (isset($_POST['bid']) && isset($_POST['product'])) {
                    $url_to_redirect = add_query_arg('redirect_after_login',get_permalink($_POST['product']),$account);
                    $array = array(
                        'product_id' => $_POST['product'],
                        'bid'       => $_POST['bid'],
                        'url'       => $url_to_redirect,
                    );

                }
                wp_send_json($array);
            }
            die();
        }

        /* ------------------------------------------------------------------ */
        /* Sealed-bid auction endpoints                                       */
        /* ------------------------------------------------------------------ */

        /**
         * Build a SealedBidService instance with its dependencies.
         *
         * @return \Yith\Auctions\Services\SealedBidding\SealedBidService|null
         */
        private function sealed_bid_service()
        {
            global $wpdb;

            if (!class_exists('\Yith\\Auctions\\Services\\SealedBidding\\SealedBidService')) {
                return null;
            }

            $master_key = defined('WCACT_SEALED_BID_ENCRYPTION_KEY')
                ? WCACT_SEALED_BID_ENCRYPTION_KEY
                : '';

            if ('' === $master_key) {
                return null;
            }

            $repository = new \Yith\Auctions\Repository\SealedBidRepository($wpdb);
            $encryption = new \Yith\Auctions\Services\Encryption\EncryptionManager($master_key);
            $key_manager = new \Yith\Auctions\Services\Encryption\EncryptionKeyManager($wpdb);

            return new \Yith\Auctions\Services\SealedBidding\SealedBidService(
                $repository,
                $encryption,
                $key_manager,
                $wpdb
            );
        }

        /**
         * Submit a sealed bid.
         *
         * @since 1.3.0
         */
        public function yith_wcact_submit_sealed_bid()
        {
            check_ajax_referer('yith_wcact_sealed_bid', 'nonce');

            $user_id = get_current_user_id();
            if (!$user_id) {
                wp_send_json_error('You must be logged in to place a sealed bid.');
            }

            $auction_id = isset($_POST['auction_id']) ? absint($_POST['auction_id']) : 0;
            $bid_amount = isset($_POST['bid_amount']) ? sanitize_text_field(wp_unslash($_POST['bid_amount'])) : '';

            if (!$auction_id || '' === $bid_amount) {
                wp_send_json_error('Missing required parameters.');
            }

            $service = $this->sealed_bid_service();
            if (!$service) {
                wp_send_json_error('Sealed-bid encryption is not configured.');
            }

            try {
                $sealed_bid_id = $service->submitSealedBid($auction_id, $user_id, $bid_amount);
                if (!$sealed_bid_id) {
                    wp_send_json_error('Failed to store sealed bid.');
                }

                wp_send_json_success([
                    'sealed_bid_id' => $sealed_bid_id,
                    'message'       => __('Sealed bid submitted successfully.', 'yith-auctions-for-woocommerce'),
                    'bid_status'    => 'SUBMITTED',
                ]);
            } catch (\Throwable $e) {
                wp_send_json_error($e->getMessage());
            }
        }

        /**
         * Check sealed-bid status.
         *
         * @since 1.3.0
         */
        public function yith_wcact_sealed_bid_status()
        {
            check_ajax_referer('yith_wcact_sealed_bid', 'nonce');

            $sealed_bid_id = isset($_GET['sealed_bid_id']) ? sanitize_text_field(wp_unslash($_GET['sealed_bid_id'])) : '';
            if ('' === $sealed_bid_id) {
                wp_send_json_error('Missing sealed_bid_id.');
            }

            $service = $this->sealed_bid_service();
            if (!$service) {
                wp_send_json_error('Sealed-bid encryption is not configured.');
            }

            $status = $service->getSealedBidStatus($sealed_bid_id);
            if (!$status) {
                wp_send_json_error('Sealed bid not found.');
            }

            wp_send_json_success($status);
        }

        /**
         * Reveal all sealed bids for an auction (admin only).
         *
         * @since 1.3.0
         */
        public function yith_wcact_reveal_sealed_bids()
        {
            check_ajax_referer('yith_wcact_sealed_bid', 'nonce');

            if (!current_user_can('manage_woocommerce')) {
                wp_send_json_error('You do not have permission to reveal sealed bids.');
            }

            $auction_id = isset($_POST['auction_id']) ? absint($_POST['auction_id']) : 0;
            if (!$auction_id) {
                wp_send_json_error('Missing auction_id.');
            }

            $service = $this->sealed_bid_service();
            if (!$service) {
                wp_send_json_error('Sealed-bid encryption is not configured.');
            }

            try {
                $result = $service->revealAllBids($auction_id);
                wp_send_json_success($result);
            } catch (\Throwable $e) {
                wp_send_json_error($e->getMessage());
            }
        }
    }
}