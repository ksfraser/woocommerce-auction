<?php
/*
 * This file belongs to the YIT Framework.
 *
 * This source file is subject to the GNU GENERAL PUBLIC LICENSE (GPL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://www.gnu.org/licenses/gpl-3.0.txt
 */
if ( !defined( 'KSF_WCACT_VERSION' ) ) {
    exit( 'Direct access forbidden.' );
}

$post_id = $post->ID;
$auction_product = wc_get_product($post_id);

do_action('ksf_wcact_before_auction_tab',$post_id);
echo '<div id="auction_product_data" class="panel woocommerce_options_panel">';

$from_auction = ( $datetime = get_post_meta($post_id,'_yith_auction_for',true) ) ? absint( $datetime ) : '';
$from_auction = $from_auction ? get_date_from_gmt( date( 'Y-m-d H:i:s', $from_auction ) ) : '';
$to_auction   = ( $datetime = get_post_meta($post_id,'_yith_auction_to',true) ) ? absint( $datetime ) : '';
$to_auction   = $to_auction ? get_date_from_gmt( date( 'Y-m-d H:i:s', $to_auction ) ) : '';

// Get stored values for new fields
$start_price   = get_post_meta( $post_id, '_yith_auction_start_price', true );
$start_price   = ( '' !== $start_price ) ? $start_price : '';
$reserve_price = get_post_meta( $post_id, '_yith_auction_reserve_price', true );
$reserve_price = ( '' !== $reserve_price ) ? $reserve_price : '';
$auction_type  = get_post_meta( $post_id, '_yith_auction_type', true );
$auction_type  = $auction_type ? $auction_type : 'english';
$quantity      = get_post_meta( $post_id, '_yith_auction_quantity', true );
$quantity      = ( '' !== $quantity && false !== $quantity ) ? absint( $quantity ) : 1;
$increment_strategy = get_post_meta( $post_id, '_yith_auction_increment_strategy', true );
$increment_strategy = $increment_strategy ? $increment_strategy : 'banded';
$fixed_increment = get_post_meta( $post_id, '_yith_auction_fixed_increment', true );
$fixed_increment = ( '' !== $fixed_increment && false !== $fixed_increment ) ? $fixed_increment : '1.00';
$percentage_increment = get_post_meta( $post_id, '_yith_auction_percentage_increment', true );
$percentage_increment = ( '' !== $percentage_increment && false !== $percentage_increment ) ? $percentage_increment : '10';
$dutch_decrement = get_post_meta( $post_id, '_yith_auction_dutch_decrement', true );
$dutch_decrement = ( '' !== $dutch_decrement && false !== $dutch_decrement ) ? $dutch_decrement : '1.00';
$dutch_interval = get_post_meta( $post_id, '_yith_auction_dutch_interval', true );
$dutch_interval = ( '' !== $dutch_interval && false !== $dutch_interval ) ? absint( $dutch_interval ) : 60;

$bid_increment_mgr = new \ksfraser\Wordpress\Woocommerce\Auction\Repository\BidIncrementRangeRepository();
$use_global        = $bid_increment_mgr->product_uses_global( $post_id );
$product_ranges    = $bid_increment_mgr->get_ranges( $post_id );

echo '<p class="form-field wc_auction_dates">
                        <label for="wc_auction_dates_from">' . esc_html__( 'Auction Dates', 'yith-auctions-for-woocommerce' ) . '</label>
                        <input type="text" name="_yith_auction_for" class="wc_auction_datepicker" id="_yith_auction_for" value="' . esc_attr( $from_auction ) . '" placeholder="' . esc_attr__( 'From', 'yith-auctions-for-woocommerce' ) . '"
                        pattern="[0-9]{4}-(0[1-9]|1[012])-(0[1-9]|1[0-9]|2[0-9]|3[01]) (0[0-9]|1[0-9]|2[0-3]):(0[0-9]|1[0-9]|2[0-9]|3[0-9]|4[0-9]|5[0-9]):(0[0-9]|1[0-9]|2[0-9]|3[0-9]|4[0-9]|5[0-9])"
						title="YYYY-MM-DD hh:mm:ss" data-related-to="#_yith_auction_to">
                        <input type="text" name="_yith_auction_to" class="wc_auction_datepicker" id="_yith_auction_to" value="' . esc_attr( $to_auction ) . '" placeholder="' . esc_attr__( 'To', 'yith-auctions-for-woocommerce' ) . '"
                        pattern="[0-9]{4}-(0[1-9]|1[012])-(0[1-9]|1[0-9]|2[0-9]|3[01]) (0[0-9]|1[0-9]|2[0-3]):(0[0-9]|1[0-9]|2[0-9]|3[0-9]|4[0-9]|5[0-9]):(0[0-9]|1[0-9]|2[0-9]|3[0-9]|4[0-9]|5[0-9])"
						title="YYYY-MM-DD hh:mm:ss">
		</p>';

echo '<p class="form-field _yith_auction_type_field">
    <label for="_yith_auction_type">' . esc_html__( 'Auction Type', 'yith-auctions-for-woocommerce' ) . '</label>
    <select name="_yith_auction_type" id="_yith_auction_type">
        <option value="english" ' . selected( $auction_type, 'english', false ) . '>' . esc_html__( 'English (ascending)', 'yith-auctions-for-woocommerce' ) . '</option>
        <option value="dutch" ' . selected( $auction_type, 'dutch', false ) . '>' . esc_html__( 'Dutch (descending)', 'yith-auctions-for-woocommerce' ) . '</option>
    </select>
    <span class="description">' . esc_html__( 'English: highest bid wins. Dutch: price drops until a max bid meets current price.', 'yith-auctions-for-woocommerce' ) . '</span>
</p>';

echo '<p class="form-field _yith_auction_quantity_field">
    <label for="_yith_auction_quantity">' . esc_html__( 'Quantity (units)', 'yith-auctions-for-woocommerce' ) . '</label>
    <input type="number" step="1" min="1" name="_yith_auction_quantity" id="_yith_auction_quantity" value="' . esc_attr( $quantity ) . '" />
    <span class="description">' . esc_html__( 'Number of identical units in this auction (X of Y).', 'yith-auctions-for-woocommerce' ) . '</span>
</p>';

// Starting Bid (minimum bid)
echo '<p class="form-field _yith_auction_start_price_field">
    <label for="_yith_auction_start_price">' . esc_html__( 'Starting Bid', 'yith-auctions-for-woocommerce' ) . '</label>
    <input type="number" step="0.01" min="0" name="_yith_auction_start_price" id="_yith_auction_start_price" value="' . esc_attr( $start_price ) . '" placeholder="' . esc_attr__( 'Minimum opening bid / Dutch start price', 'yith-auctions-for-woocommerce' ) . '" />
    <span class="description">' . esc_html__( 'English: minimum opening bid. Dutch: starting/high price.', 'yith-auctions-for-woocommerce' ) . '</span>
</p>';

// Reserve Price
echo '<p class="form-field _yith_auction_reserve_price_field">
    <label for="_yith_auction_reserve_price">' . esc_html__( 'Reserve / Floor Price', 'yith-auctions-for-woocommerce' ) . '</label>
    <input type="number" step="0.01" min="0" name="_yith_auction_reserve_price" id="_yith_auction_reserve_price" value="' . esc_attr( $reserve_price ) . '" placeholder="' . esc_attr__( 'Reserve/floor price (optional)', 'yith-auctions-for-woocommerce' ) . '" />
    <span class="description">' . esc_html__( 'English: reserve must be met to sell. Dutch: reserve is the floor; auction ends unsold at floor.', 'yith-auctions-for-woocommerce' ) . '</span>
</p>';

echo '<p class="form-field _yith_auction_dutch_decrement_field">
    <label for="_yith_auction_dutch_decrement">' . esc_html__( 'Dutch Decrement Amount', 'yith-auctions-for-woocommerce' ) . '</label>
    <input type="number" step="0.01" min="0.01" name="_yith_auction_dutch_decrement" id="_yith_auction_dutch_decrement" value="' . esc_attr( $dutch_decrement ) . '" />
    <span class="description">' . esc_html__( 'Amount the Dutch price drops each interval.', 'yith-auctions-for-woocommerce' ) . '</span>
</p>';

echo '<p class="form-field _yith_auction_dutch_interval_field">
    <label for="_yith_auction_dutch_interval">' . esc_html__( 'Dutch Decrement Interval (seconds)', 'yith-auctions-for-woocommerce' ) . '</label>
    <input type="number" step="1" min="1" name="_yith_auction_dutch_interval" id="_yith_auction_dutch_interval" value="' . esc_attr( $dutch_interval ) . '" />
    <span class="description">' . esc_html__( 'Seconds between Dutch price drops.', 'yith-auctions-for-woocommerce' ) . '</span>
</p>';

// Bid Increment Ranges section
echo '<div class="form-field yith-wcact-bid-increment-section">';
echo '<h4>' . esc_html__( 'Bid Increment Settings', 'yith-auctions-for-woocommerce' ) . '</h4>';

echo '<p class="form-field _yith_auction_increment_strategy_field">
    <label for="_yith_auction_increment_strategy">' . esc_html__( 'Increment Strategy', 'yith-auctions-for-woocommerce' ) . '</label>
    <select name="_yith_auction_increment_strategy" id="_yith_auction_increment_strategy">
        <option value="banded" ' . selected( $increment_strategy, 'banded', false ) . '>' . esc_html__( 'Banded (by current price range)', 'yith-auctions-for-woocommerce' ) . '</option>
        <option value="fixed" ' . selected( $increment_strategy, 'fixed', false ) . '>' . esc_html__( 'Fixed amount', 'yith-auctions-for-woocommerce' ) . '</option>
        <option value="percentage" ' . selected( $increment_strategy, 'percentage', false ) . '>' . esc_html__( 'Percentage of current price', 'yith-auctions-for-woocommerce' ) . '</option>
    </select>
    <span class="description">' . esc_html__( 'Used for English auctions. Banded uses ranges below (e.g. $1 < 100, $5 >= 100, $20 >= 1000).', 'yith-auctions-for-woocommerce' ) . '</span>
</p>';

echo '<p class="form-field _yith_auction_fixed_increment_field">
    <label for="_yith_auction_fixed_increment">' . esc_html__( 'Fixed Increment Amount', 'yith-auctions-for-woocommerce' ) . '</label>
    <input type="number" step="0.01" min="0.01" name="_yith_auction_fixed_increment" id="_yith_auction_fixed_increment" value="' . esc_attr( $fixed_increment ) . '" />
</p>';

echo '<p class="form-field _yith_auction_percentage_increment_field">
    <label for="_yith_auction_percentage_increment">' . esc_html__( 'Percentage Increment (%)', 'yith-auctions-for-woocommerce' ) . '</label>
    <input type="number" step="0.01" min="0.01" name="_yith_auction_percentage_increment" id="_yith_auction_percentage_increment" value="' . esc_attr( $percentage_increment ) . '" />
</p>';

// Use Global checkbox
$checked = $use_global ? 'checked="checked"' : '';
echo '<p class="form-field _yith_auction_bid_increment_use_global_field">
    <label for="_yith_auction_bid_increment_use_global">' . esc_html__( 'Use Global Increments', 'yith-auctions-for-woocommerce' ) . '</label>
    <input type="checkbox" name="_yith_auction_bid_increment_use_global" id="_yith_auction_bid_increment_use_global" value="yes" ' . $checked . ' />
    <span class="description">' . esc_html__( 'Use the global bid increment ranges. Uncheck to set product-specific ranges.', 'yith-auctions-for-woocommerce' ) . '</span>
</p>';

// Product-specific ranges table (hidden if using global)
$display_style = $use_global ? 'display:none;' : '';
echo '<div id="ksf-wcact-product-bid-increments" style="' . esc_attr( $display_style ) . '">';
echo '<table class="widefat ksf-wcact-bid-increment-table">';
echo '<thead><tr>
    <th>' . esc_html__( 'From Price', 'yith-auctions-for-woocommerce' ) . '</th>
    <th>' . esc_html__( 'Increment', 'yith-auctions-for-woocommerce' ) . '</th>
    <th>&nbsp;</th>
</tr></thead>';
echo '<tbody>';

if ( ! empty( $product_ranges ) ) {
    foreach ( $product_ranges as $range ) {
        echo '<tr>
            <td><input type="number" step="0.01" min="0" name="_yith_bid_increment_from_price[]" value="' . esc_attr( $range->from_price ) . '" /></td>
            <td><input type="number" step="0.01" min="0.01" name="_yith_bid_increment_amount[]" value="' . esc_attr( $range->increment ) . '" /></td>
            <td><button type="button" class="button ksf-wcact-remove-row">' . esc_html__( 'Remove', 'yith-auctions-for-woocommerce' ) . '</button></td>
        </tr>';
    }
} else {
    echo '<tr>
        <td><input type="number" step="0.01" min="0" name="_yith_bid_increment_from_price[]" value="0.00" /></td>
        <td><input type="number" step="0.01" min="0.01" name="_yith_bid_increment_amount[]" value="1.00" /></td>
        <td><button type="button" class="button ksf-wcact-remove-row">' . esc_html__( 'Remove', 'yith-auctions-for-woocommerce' ) . '</button></td>
    </tr>';
}

echo '</tbody>';
echo '<tfoot><tr><td colspan="3">
    <button type="button" class="button button-primary ksf-wcact-add-row">' . esc_html__( 'Add Range', 'yith-auctions-for-woocommerce' ) . '</button>
    <button type="button" class="button ksf-wcact-copy-global" data-product-id="' . esc_attr( $post_id ) . '">' . esc_html__( 'Copy from Global', 'yith-auctions-for-woocommerce' ) . '</button>
</td></tr></tfoot>';
echo '</table>';
echo '<p class="description">' . esc_html__( 'From Price: minimum current bid for this range. Increment: minimum required bid increase.', 'yith-auctions-for-woocommerce' ) . '</p>';
echo '</div>'; // #yith-wcact-product-bid-increments
echo '</div>'; // .yith-wcact-bid-increment-section

do_action('ksf_wcact_after_auction_tab',$post_id);
echo '</div>';