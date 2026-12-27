<?php
/**
 * Sealed bid auction add to cart
 *
 * Sealed-bid auction format: bidders submit a single confidential bid.
 * Bid amount is encrypted client-side before being sent to the server.
 * No other bids or bid count are visible during the sealing phase.
 *
 * @author 		KSFraser
 * @version     1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

global $product;

$product = apply_filters('ksf_wcact_get_auction_product',$product);
?>

<?php
// Availability
$availability      = $product->get_availability();
$availability_html = empty( $availability['availability'] ) ? '' : '<p class="stock ' . esc_attr( $availability['class'] ) . '">' . esc_html( $availability['availability'] ) . '</p>';

echo apply_filters( 'woocommerce_stock_html', $availability_html, $availability['availability'], $product );
?>

<?php if ( $product->is_in_stock() ) : ?>

    <?php do_action( 'woocommerce_before_add_to_cart_form' ); ?>
    <?php
        if(apply_filters('ksf_wcact_before_add_to_cart',true,$product)) {

            if ($product->is_start() && !$product->is_closed()) {

                $auction_finish = ($datetime = get_post_meta($product->get_id(), '_yith_auction_to', true)) ? $datetime : NULL;
                $date = strtotime('now');
                $total = $auction_finish - $date;
                $minimum_bid   = $product->get_start_price();
                $auction_qty   = method_exists($product,'get_quantity') ? $product->get_quantity() : 1;

                do_action('ksf_wcact_in_to_form_add_to_cart',$product);

                ?>
                <form class="cart" method="post" enctype='multipart/form-data' id="ksf-wcact-sealed-bid-form">

                    <div id="time" class="timetito"
                         data-remaining-time="<?php echo esc_attr( $total ) ?>"
                         data-product="<?php echo esc_attr( $product->get_id() ) ?>"
                         data-auction-type="sealed"
                         data-quantity="<?php echo esc_attr( $auction_qty ); ?>">
                        <label for="ksf_wcact_time_left"><?php _e('Time left:', 'yith-auctions-for-woocommerce') ?></label>
                        <div id="ksf-wcact-auction-timeleft">
                            <?php do_action('ksf_wcact_auction_before_set_bid',$product) ?>
                        </div>
                    </div>

                    <div name="form_bid" id="ksf-wcact-sealed-form-bid">
                        <p class="ksf-wcact-auction-meta">
                            <strong><?php echo esc_html( __('Sealed bid auction', 'yith-auctions-for-woocommerce') ); ?></strong>
                            <?php if ( $auction_qty > 1 ) : ?>
                                <span> — <?php echo esc_html( sprintf( __( '%d units available', 'yith-auctions-for-woocommerce' ), $auction_qty ) ); ?></span>
                            <?php endif; ?>
                        </p>

                        <p class="ksf-wcact-sealed-notice">
                            <?php _e('Your bid is confidential. No other bids are visible until the auction closes.', 'yith-auctions-for-woocommerce'); ?>
                        </p>

                        <label for="_sealed_actual_bid"><?php echo esc_html( __('Your sealed bid:', 'yith-auctions-for-woocommerce') ); ?></label><br/>
                        <input type="number" id="_sealed_actual_bid" name="_sealed_actual_bid" value="<?php echo esc_attr( $minimum_bid ); ?>" size="4" min="<?php echo esc_attr( $minimum_bid ); ?>" step="any" required>

                        <?php if ( $auction_qty > 1 ) : ?>
                            <p class="ksf-wcact-quantity-field">
                                <label for="ksf_wcact_bid_quantity"><?php _e('Quantity:', 'yith-auctions-for-woocommerce'); ?></label><br/>
                                <input type="number" id="ksf_wcact_bid_quantity" name="ksf_wcact_bid_quantity" value="1" min="1" max="<?php echo esc_attr( $auction_qty ); ?>" step="1">
                            </p>
                        <?php endif; ?>

                        <?php do_action('ksf_wcact_after_form_bid',$product); ?>
                    </div>

                    <div id="ksf-wcact-sealed-status" class="ksf-wcact-sealed-status">
                        <!-- Bid submission status injected here by JS -->
                    </div>

                    <?php do_action('ksf_wcact_before_add_button_bid',$product) ?>
                    <div id="ksf-wcact-auction-buttons">
                        <button type="button"
                                class="sealed_auction_bid button alt"><?php _e('Submit Sealed Bid', 'yith-auctions-for-woocommerce'); ?></button>

                        <?php do_action('ksf_wcact_after_add_button_bid',$product) ?>

                    </div>
                    <?php do_action('woocommerce_after_add_to_cart_button'); ?>
                </form>
                <?php
            } elseif (!$product->is_closed() || !$product->is_start()) {

                $for_auction = ($datetime = get_post_meta($product->get_id(), '_yith_auction_for', true)) ? $datetime : NULL;
                $auction_start = $for_auction;
                $date = strtotime('now');
                $total = $auction_start - $date;
                ?>
                <h3><?php _e('The auction is not available', 'yith-auctions-for-woocommerce') ?></h3>
                <div id="time" data-remaining-time=" <?php echo $total ?>">
                    <label
                        for="ksf_wcact_time_left"><?php _e('Time left to start auction:', 'yith-auctions-for-woocommerce'); ?></label>
                    <div class="timer" id="timer_auction">
                        <span id="days"
                              class="days_product_<?php echo $product->get_id() ?>"></span><?php _e('days', 'yith-auctions-for-woocommerce'); ?>
                        <span id="hours"
                              class="hours_product_<?php echo $product->get_id() ?>"></span><?php _e('hours', 'yith-auctions-for-woocommerce'); ?>
                        <span id="minutes"
                              class="minutes_product_<?php echo $product->get_id() ?>"></span><?php _e('minutes', 'yith-auctions-for-woocommerce'); ?>
                        <span id="seconds"
                              class="seconds_product_<?php echo $product->get_id() ?>"></span><?php _e('seconds', 'yith-auctions-for-woocommerce'); ?>
                    </div>
                </div>
                <?php
            } else {

                do_action('ksf_wcact_auction_end',$product);

            }
        }
    ?>
    <?php do_action( 'woocommerce_after_add_to_cart_form' ); ?>

<?php endif;
