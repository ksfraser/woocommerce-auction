<?php
/**
 * Auction product add to cart
 *
 * @author 		Carlos Rodríguez <carlos.rodriguez@yourinspiration.it>
 * @version     1.0.0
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
                ?>
                <form class="cart" method="post" enctype='multipart/form-data'>

                    <?php
                    $bid_increment = $product->get_bid_increment();
                    $minimum_bid   = $product->get_minimum_bid();
                    $total = $auction_finish - $date;
                    $auction_type = method_exists($product,'get_auction_type') ? $product->get_auction_type() : 'english';
                    $auction_qty = method_exists($product,'get_quantity') ? $product->get_quantity() : 1;

                    do_action('ksf_wcact_in_to_form_add_to_cart',$product);
                    
                    ?>

                    <div id="time" class="timetito" data-remaining-time=" <?php echo esc_attr( $total ) ?>" data-bid-increment="<?php echo esc_attr( $bid_increment ) ?>" data-product="<?php echo esc_attr( $product->get_id() ) ?>" data-current="<?php echo esc_attr( $product->get_price() ) ?>" data-finish="<?php echo esc_attr( $auction_finish ) ?>" data-minimum-bid="<?php echo esc_attr( $minimum_bid ) ?>" data-auction-type="<?php echo esc_attr( $auction_type ); ?>" data-quantity="<?php echo esc_attr( $auction_qty ); ?>">
                        <label for="ksf_wcact_time_left"><?php _e('Time left:', 'yith-auctions-for-woocommerce') ?></label>
                        <div id="ksf-wcact-auction-timeleft">
                            <?php do_action('ksf_wcact_auction_before_set_bid',$product) ?>
                        </div>
                        <div name="form_bid" id="ksf-wcact-form-bid">
                            <p class="ksf-wcact-auction-meta">
                                <strong><?php echo esc_html( 'dutch' === $auction_type ? __('Dutch auction', 'yith-auctions-for-woocommerce') : __('English auction', 'yith-auctions-for-woocommerce') ); ?></strong>
                                <?php if ( $auction_qty > 1 ) : ?>
                                    <span> — <?php echo esc_html( sprintf( __( '%d units available (X of Y bidding)', 'yith-auctions-for-woocommerce' ), $auction_qty ) ); ?></span>
                                <?php endif; ?>
                            </p>
                            <label for="_actual_bid"><?php echo esc_html( 'dutch' === $auction_type ? __('Your max bid:', 'yith-auctions-for-woocommerce') : __('Your bid:', 'yith-auctions-for-woocommerce') ); ?></label>
                            <br/>
                            <?php if ('yes' == get_option('yith_wcact_settings_tab_auction_show_button_plus_minus')) { ?>
                                <input type="button" class="bid button_bid_subtr" value="-">
                            <?php } ?>

                            <input type="number" id="_actual_bid" name="_section" value="<?php echo esc_attr( $minimum_bid ); ?>" size="4" min="<?php echo esc_attr( $minimum_bid ); ?>" step="any">
                            <?php if ('yes' == get_option('yith_wcact_settings_tab_auction_show_button_plus_minus')) { ?>
                                <input type="button" class="bid button_bid_add" value="+">
                            <?php } ?>

                            <?php if ( 'english' === $auction_type ) : ?>
                                <p class="ksf-wcact-max-bid-field">
                                    <label for="ksf_wcact_max_bid"><?php _e('Max bid (proxy, optional):', 'yith-auctions-for-woocommerce'); ?></label><br/>
                                    <input type="number" id="ksf_wcact_max_bid" name="ksf_wcact_max_bid" value="" min="<?php echo esc_attr( $minimum_bid ); ?>" step="any" placeholder="<?php esc_attr_e('Enter max auto-bid', 'yith-auctions-for-woocommerce'); ?>">
                                </p>
                            <?php endif; ?>

                            <?php if ( $auction_qty > 1 ) : ?>
                                <p class="ksf-wcact-quantity-field">
                                    <label for="ksf_wcact_bid_quantity"><?php _e('Quantity:', 'yith-auctions-for-woocommerce'); ?></label><br/>
                                    <input type="number" id="ksf_wcact_bid_quantity" name="ksf_wcact_bid_quantity" value="1" min="1" max="<?php echo esc_attr( $auction_qty ); ?>" step="1">
                                </p>
                            <?php endif; ?>

                            <?php do_action('ksf_wcact_after_form_bid',$product); ?>
                        </div>
                    </div>
                    <?php do_action('ksf_wcact_before_add_button_bid',$product) ?>
                    <div id="ksf-wcact-auction-buttons">
                        <button type="button"
                                class="auction_bid button alt"><?php _e('Bid', 'yith-auctions-for-woocommerce'); ?></button>
                        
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
                        for="ksf_wcact_time_left"><?php _e('Time left to start auction:', 'yith-auctions-for-woocommerce') ?></label>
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
                //The auction end
            } else {
                
                do_action('ksf_wcact_auction_end',$product);

            }
        }
    ?>
    <?php do_action( 'woocommerce_after_add_to_cart_form' ); ?>

<?php endif;

