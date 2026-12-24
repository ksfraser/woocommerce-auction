<?php

if (!defined('ABSPATH')) {
    exit;
}

$bidRepository = new \ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository();
$auction_list = $bidRepository->get_bids_auction($product->get_id());

?>
<?php
if (count($auction_list) == 0) {
    ?>
    <p id="single-product-no-bid"><?php _e('There is no bid for this product', 'yith-auctions-for-woocommerce'); ?></p>
    <?php
} else {
    ?>
    <table id="datatable">
        <tr>
            <td class="toptable"><?php echo __('Username', 'yith-auctions-for-woocommerce'); ?></td>
            <td class="toptable"><?php echo __('Bid Amount', 'yith-auctions-for-woocommerce'); ?></td>
            <td class="toptable"><?php echo __('Datetime', 'yith-auctions-for-woocommerce'); ?></td>
        </tr>
        <?php
        $option = get_option('yith_wcact_settings_tab_auction_show_name');
        foreach ($auction_list as $object => $id) {
            $user = get_user_by('id', $id->user_id);
            $username = $user ? $user->data->user_nicename : '';
            if ('no' == $option) {
                $len = strlen($username);
                $start = 1;
                $end = 1;
                $username = substr($username, 0, $start) . str_repeat('*', max(0, $len - ($start + $end))) . substr($username, $len - $end, $end);
            }
            if ($object == 0) {
                $bid = $product->get_price();
                ?>
                <tr>
                    <td><?php echo esc_html($username) ?></td>
                    <td><?php echo wc_price($bid) ?></td>
                    <td class="ksf-wcact-auction-datetime"><?php echo esc_html($id->date) ?></td>
                </tr>
                <?php
            } elseif ($id->bid < $product->get_price()) {
                $bid = $id->bid;
                ?>
                <tr>
                    <td><?php echo esc_html($username) ?></td>
                    <td><?php echo wc_price($bid) ?></td>
                    <td class="ksf-wcact-auction-datetime"><?php echo esc_html($id->date) ?></td>
                </tr>
                <?php
            }
        }
        if ($product->is_start() && $auction_list) {
            ?>
            <tr>
                <td><?php _e('Start auction', 'yith-auctions-for-woocommerce') ?></td>
                <td><?php echo wc_price($product->get_start_price()) ?></td>
                <td></td>
            </tr>
            <?php
        }
        ?>
    </table>
    <?php
}
