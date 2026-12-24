<?php

if (!defined('ABSPATH')) {
    exit;
}

$bidRepository = new \ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository();
$user_id = get_current_user_id();
$auctions_by_user = $bidRepository->getAuctionsByUser($user_id);

?>
<table class="shop_table shop_table_responsive ksf-wcact-my-auctions-table">
    <tr>
        <td class="toptable"><?php echo __('Image', 'yith-auctions-for-woocommerce'); ?></td>
        <td class="toptable"><?php echo __('Product', 'yith-auctions-for-woocommerce'); ?></td>
        <td class="toptable"><?php echo __('Your bid', 'yith-auctions-for-woocommerce'); ?></td>
        <td class="toptable"><?php echo __('Current bid', 'yith-auctions-for-woocommerce'); ?></td>
        <td class="toptable"><?php echo __('Status', 'yith-auctions-for-woocommerce'); ?></td>
    </tr>
    <?php
    foreach ($auctions_by_user as $valor) {
        $product = wc_get_product($valor->auction_id);
        if (!$product) {
            continue;
        }

        $product_name = get_the_title($valor->auction_id);
        $product_url = get_the_permalink($valor->auction_id);
        $image = $product->get_image('thumbnail');
        $maxBid = $bidRepository->getMaxBidRow($valor->auction_id);
        ?>
        <tr class="ksf-wcact-auction-endpoint" data-product="<?php echo esc_attr($product->get_id()) ?>">
            <td><?php echo $image ?></td>
            <td><a href="<?php echo esc_url($product_url) ?>"><?php echo esc_html($product_name) ?></a></td>
            <td class="ksf-wcact-my-bid-endpoint ksf-wcact-my-auctions"><?php echo wc_price($valor->max_bid) ?></td>
            <td class="ksf-wcact-current-bid-endpoint ksf-wcact-my-auctions"><?php echo wc_price($product->get_price()) ?></td>
            <?php
            if ($product->is_type('auction') && $product->is_closed()) {
                if ($maxBid && (int) $maxBid->user_id === (int) $user_id && !$product->is_paid()) {
                    $url = add_query_arg(array('ksf-wcact-pay-won-auction' => $product->get_id()), wc_get_checkout_url());
                    ?>
                    <td class="ksf-wcact-auctions-status ksf-wcact-my-auctions">
                        <span><?php echo __('You won this auction', 'yith-auctions-for-woocommerce') ?></span>
                        <a href="<?php echo esc_url($url) ?>" class="auction_add_to_cart_button button alt" id="ksf-wcact-auction-won-auction">
                            <?php echo __('Pay now', 'yith-auctions-for-woocommerce'); ?>
                        </a>
                    </td>
                    <?php
                } else {
                    ?>
                    <td class="ksf-wcact-auctions-status ksf-wcact-my-auctions"><?php echo __('Closed', 'yith-auctions-for-woocommerce'); ?></td>
                    <?php
                }
            } else {
                ?>
                <td class="ksf-wcact-auctions-status ksf-wcact-my-auctions"><?php echo __('Started', 'yith-auctions-for-woocommerce'); ?></td>
                <?php
            }
            ?>
        </tr>
        <?php
    }
    ?>
</table>
