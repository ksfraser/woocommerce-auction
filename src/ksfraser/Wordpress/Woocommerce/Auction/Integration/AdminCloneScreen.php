<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

use ksfraser\Wordpress\Woocommerce\Auction\Domain\StockType;
use ksfraser\Wordpress\Woocommerce\Auction\Service\ProductCloner;

/**
 * Admin screen for cloning an existing product into an auction product.
 *
 * Provides a WooCommerce admin submenu page where admins can select a source
 * product, configure auction parameters (start/end dates, prices, stock type,
 * hold quantity), and clone it as an auction product with optional inventory
 * hold before activation.
 *
 * @requirement FR-305
 * @babok FR-305
 *
 * Class Relationships:
 *   AdminCloneScreen --uses--> ProductCloner (injected)
 *   AdminCloneScreen --registers--> WordPress admin_menu/admin_init hooks
 */
final class AdminCloneScreen
{
    /** @var string */
    private $pageSlug = 'ksf-wcact-clone-auction';

    /** @var ProductCloner */
    private $cloner;

    public function __construct(ProductCloner $cloner)
    {
        $this->cloner = $cloner;
    }

    /**
     * Register admin menu and form submit handler.
     *
     * @return void
     * @babok FR-305
     * @requirement FR-305
     */
    public function register(): void
    {
        add_action('admin_menu', [$this, 'addAdminMenu']);
        add_action('admin_init', [$this, 'handleFormSubmit']);
    }

    /**
     * Add WooCommerce admin submenu page.
     *
     * @return void
     * @babok FR-305
     * @requirement FR-305
     */
    public function addAdminMenu(): void
    {
        add_submenu_page(
            'woocommerce',
            __('Clone to Auction', 'woocommerce-auction'),
            __('Clone to Auction', 'woocommerce-auction'),
            'manage_options',
            $this->pageSlug,
            [$this, 'renderScreen']
        );
    }

    /**
     * Handle clone form submission.
     *
     * @return void
     * @babok FR-305
     * @requirement FR-305
     */
    public function handleFormSubmit(): void
    {
        if (!isset($_POST['ksf_wcact_clone_submit'])) {
            return;
        }

        check_admin_referer('ksf_wcact_clone');

        $sourceId = (int) ($_POST['source_product_id'] ?? 0);
        $startTime = sanitize_text_field($_POST['auction_start'] ?? '');
        $endTime = sanitize_text_field($_POST['auction_end'] ?? '');
        $startPrice = (float) ($_POST['auction_start_price'] ?? 0);
        $reservePrice = (float) ($_POST['auction_reserve_price'] ?? 0);
        $stockTypeRaw = sanitize_text_field($_POST['stock_type'] ?? 'regular');
        $holdQuantity = (int) ($_POST['hold_quantity'] ?? 0);

        // Load source product
        $sourceProduct = get_post($sourceId);
        if (!$sourceProduct || $sourceProduct->post_type !== 'product') {
            wp_die(__('Invalid source product.', 'woocommerce-auction'));
        }

        $sourceData = [
            'ID' => $sourceProduct->ID,
            'post_title' => $sourceProduct->post_title,
            'post_content' => $sourceProduct->post_content,
            'post_excerpt' => $sourceProduct->post_excerpt,
            'post_status' => $sourceProduct->post_status,
            'post_type' => $sourceProduct->post_type,
            'regular_price' => get_post_meta($sourceId, '_regular_price', true),
            'sale_price' => get_post_meta($sourceId, '_sale_price', true),
            'stock_quantity' => get_post_meta($sourceId, '_stock_quantity', true),
            'stock_status' => get_post_meta($sourceId, '_stock_status', true),
            'sku' => get_post_meta($sourceId, '_sku', true),
            'weight' => get_post_meta($sourceId, '_weight', true),
            'length' => get_post_meta($sourceId, '_length', true),
            'width' => get_post_meta($sourceId, '_width', true),
            'height' => get_post_meta($sourceId, '_height', true),
        ];

        $stockType = $stockTypeRaw === 'clearance' ? StockType::clearance() : StockType::regular();

        try {
            // Validate source
            $this->cloner->validateSourceProduct($sourceData);

            // Map fields and set auction meta
            $productData = $this->cloner->mapProductData($sourceData, $stockType);
            $productData = $this->cloner->setAuctionMeta(
                $productData,
                $startTime,
                $endTime,
                $startPrice,
                $reservePrice > 0 ? $reservePrice : null
            );

            // Prepare inventory hold (regular stock only)
            if ($stockType->isRegular() && $holdQuantity > 0) {
                $productData = $this->cloner->prepareInventoryHold($productData, $stockType, $holdQuantity);
            }
        } catch (\InvalidArgumentException $e) {
            wp_die(esc_html($e->getMessage()), esc_html__('Clone to Auction Error', 'woocommerce-auction'), ['response' => 400, 'back_link' => true]);
        }

        // Insert cloned product
        $newId = (int) wp_insert_post([
            'post_title' => $productData['post_title'],
            'post_content' => $productData['post_content'],
            'post_excerpt' => $productData['post_excerpt'],
            'post_status' => $productData['post_status'],
            'post_type' => 'product',
        ]);

        if (!$newId) {
            wp_die(__('Failed to create auction product.', 'woocommerce-auction'));
        }

        // Save all meta fields
        foreach ($productData as $key => $value) {
            if (in_array($key, ['post_title', 'post_content', 'post_excerpt', 'post_status', 'post_type'], true)) {
                continue;
            }
            update_post_meta($newId, $key, $value);
        }

        // Mark as auction product type
        update_post_meta($newId, '_yith_auction_type', 'auction');

        // Set WC product type via WC API if available
        if (function_exists('wc_get_product')) {
            $wcProduct = wc_get_product($newId);
            if ($wcProduct) {
                $wcProduct->set_type('auction');
                $wcProduct->save();
            }
        }

        wp_safe_redirect(admin_url('post.php?post=' . $newId . '&action=edit'));
        exit;
    }

    /**
     * Render the clone auction admin screen.
     *
     * @return void
     * @babok FR-305
     * @requirement FR-305
     */
    public function renderScreen(): void
    {
        $products = get_posts([
            'post_type' => 'product',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'asc',
        ]);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Clone Product to Auction', 'woocommerce-auction'); ?></h1>
            <p><?php esc_html_e('Select an existing product to clone into an auction product. The clone will be configured as an auction product with optional inventory hold before activation.', 'woocommerce-auction'); ?></p>

            <form method="post" action="">
                <?php wp_nonce_field('ksf_wcact_clone'); ?>
                <input type="hidden" name="ksf_wcact_clone_submit" value="1">

                <table class="form-table">
                    <tr>
                        <th scope="row"><?php esc_html_e('Source Product', 'woocommerce-auction'); ?></th>
                        <td>
                            <select name="source_product_id" required style="width: 100%; max-width: 400px;">
                                <option value=""><?php esc_html_e('Select a product', 'woocommerce-auction'); ?></option>
                                <?php foreach ($products as $p): ?>
                                    <option value="<?php echo esc_attr($p->ID); ?>"><?php echo esc_html($p->post_title); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Start Date/Time', 'woocommerce-auction'); ?></th>
                        <td>
                            <input type="datetime-local" name="auction_start" required value="<?php echo esc_attr(date('Y-m-d\TH:i', time() + 3600)); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('End Date/Time', 'woocommerce-auction'); ?></th>
                        <td>
                            <input type="datetime-local" name="auction_end" required value="<?php echo esc_attr(date('Y-m-d\TH:i', time() + 86400 * 7)); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Starting Price', 'woocommerce-auction'); ?></th>
                        <td>
                            <input type="number" step="0.01" min="0" name="auction_start_price" required value="0.00">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Reserve Price (optional)', 'woocommerce-auction'); ?></th>
                        <td>
                            <input type="number" step="0.01" min="0" name="auction_reserve_price" value="0.00">
                            <p class="description"><?php esc_html_e('Minimum price required for auction to complete.', 'woocommerce-auction'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Stock Type', 'woocommerce-auction'); ?></th>
                        <td>
                            <label><input type="radio" name="stock_type" value="regular" checked> <?php esc_html_e('Regular stock (hold inventory before activation)', 'woocommerce-auction'); ?></label><br>
                            <label><input type="radio" name="stock_type" value="clearance"> <?php esc_html_e('Clearance stock (no hold, stays sellable)', 'woocommerce-auction'); ?></label>
                            <p class="description"><?php esc_html_e('Regular stock is held (reduced) before auction activation so it cannot be sold elsewhere. Clearance stock stays sellable.', 'woocommerce-auction'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Hold Quantity', 'woocommerce-auction'); ?></th>
                        <td>
                            <input type="number" min="1" name="hold_quantity" value="1">
                            <p class="description"><?php esc_html_e('Number of items to hold from inventory before auction activation. Only applies to regular stock.', 'woocommerce-auction'); ?></p>
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Clone to Auction', 'woocommerce-auction'), 'primary', 'ksf_wcact_clone_submit'); ?>
            </form>
        </div>
        <?php
    }
}
