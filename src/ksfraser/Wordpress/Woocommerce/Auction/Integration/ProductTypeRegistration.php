<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

use ksfraser\Wordpress\Woocommerce\Auction\Product\AuctionProduct;
use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidIncrementRangeRepository;
use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository;

/**
 * Registers the PSR-4 auction product type and product type selector.
 *
 * @requirement FR-001
 * @babok FR-001
 */
final class ProductTypeRegistration
{
    public function register(): void
    {
        if (!class_alias(AuctionProduct::class, 'WC_Product_Auction') && !class_exists('WC_Product_Auction', false)) {
            // Alias already defined by another boot.
        }

        add_filter('woocommerce_product_class', array($this, 'productClass'), 10, 2);
        add_filter('product_type_selector', array($this, 'productTypeSelector'));
        add_filter('woocommerce_product_data_tabs', array($this, 'productDataTabs'));
        add_action('woocommerce_product_data_panels', array($this, 'productDataPanels'));
    }

    public function productClass(string $classname, string $productType): string
    {
        if ('auction' === $productType) {
            return AuctionProduct::class;
        }

        return $classname;
    }

    public function productTypeSelector(array $types): array
    {
        $types['auction'] = __('Auction', 'yith-auctions-for-woocommerce');

        return $types;
    }

    public function productDataTabs(array $tabs): array
    {
        $tabs['auction'] = array(
            'label'    => __('Auction', 'yith-auctions-for-woocommerce'),
            'target'   => 'auction_product_data',
            'class'    => array('show_if_auction'),
            'priority' => 25,
        );

        return $tabs;
    }

    public function productDataPanels(): void
    {
        $template = KSF_WCACT_TEMPLATE_PATH . 'admin/product-tabs/auction-tab.php';
        if (file_exists($template)) {
            include $template;
        }
    }
}
