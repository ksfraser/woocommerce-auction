<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

use ksfraser\Wordpress\Woocommerce\Auction\Database\AuctionSchemaInstaller;
use ksfraser\Wordpress\Woocommerce\Auction\Domain\BidValidator;
use ksfraser\Wordpress\Woocommerce\Auction\Integration\Plugin\JsBootstrap;
use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidIncrementRangeRepository;
use ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository;

/**
 * Bootstraps the auction plugin through injected WordPress hooks.
 *
 * @requirement FR-001
 * @babok FR-001
 */
final class Plugin
{
    /** @var string */
    private $pluginFile;

    /** @var AuctionDependencies */
    private $dependencies;

    /** @var callable */
    private $addAction;

    /** @var callable */
    private $loadLegacy;

    public function __construct(
        string $pluginFile,
        AuctionDependencies $dependencies,
        callable $addAction,
        callable $loadLegacy
    ) {
        $this->pluginFile = $pluginFile;
        $this->dependencies = $dependencies;
        $this->addAction = $addAction;
        $this->loadLegacy = $loadLegacy;
    }

    public static function boot(string $pluginFile): void
    {
        $plugin = new self(
            $pluginFile,
            new AuctionDependencies(),
            static function (string $hook, $callback, int $priority = 10, int $acceptedArgs = 1): void {
                add_action($hook, $callback, $priority, $acceptedArgs);
            },
            static function () use ($pluginFile): void {
                load_plugin_textdomain('yith-auctions-for-woocommerce', false, dirname(plugin_basename($pluginFile)) . '/languages/');
                (new AuctionSchemaInstaller())->install();

                $validator = new BidValidator();
                $bidRepository = new BidRepository();
                $incrementRepository = new BidIncrementRangeRepository();

                (new ProductTypeRegistration())->register();
                (new AuctionAdmin($validator, $bidRepository, $incrementRepository))->register();
                (new AuctionFrontend($validator, $bidRepository))->register();
                (new AuctionAjaxHandler($validator, $bidRepository))->register();
                (new FinishAuctionIntegration($bidRepository))->register();
                (new MyAuctionsIntegration())->register();

                if (class_exists(AdminCloneScreen::class)) {
                    (new AdminCloneScreen(new \ksfraser\Wordpress\Woocommerce\Auction\Service\ProductCloner()))->register();
                }
                if (class_exists(ConfirmationScreenIntegration::class)) {
                    (new ConfirmationScreenIntegration())->register();
                }
                if (class_exists(JsBootstrap::class)) {
                    (new JsBootstrap())->register();
                }
            }
        );

        $plugin->register();
    }

    public function register(): void
    {
        ($this->addAction)('plugins_loaded', [$this, 'onPluginsLoaded'], 11);
    }

    public function onPluginsLoaded(): void
    {
        $missing = $this->dependencies->missing();
        if ($missing !== []) {
            ($this->addAction)('admin_notices', [$this, 'renderMissingDependenciesNotice']);
            return;
        }

        ($this->loadLegacy)();
    }

    public function renderMissingDependenciesNotice(): void
    {
        echo $this->missingDependenciesNotice();
    }

    public function missingDependenciesNotice(): string
    {
        $missing = implode(', ', $this->dependencies->missing());
        $message = 'WooCommerce Auction requires: ' . $missing . '.';

        return '<div class="error"><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p></div>';
    }
}
