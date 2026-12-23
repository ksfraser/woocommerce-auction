<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

/**
 * Bootstraps the auction plugin through injected WordPress hooks.
 *
 * @requirement FR-001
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
                require_once dirname($pluginFile) . '/includes/legacy-bootstrap.php';

                // Register PSR-4 admin integration after legacy bootstrap
                if (class_exists(\ksfraser\Wordpress\Woocommerce\Auction\Integration\AdminCloneScreen::class)) {
                    $cloneScreen = new \ksfraser\Wordpress\Woocommerce\Auction\Integration\AdminCloneScreen(
                        new \ksfraser\Wordpress\Woocommerce\Auction\Service\ProductCloner()
                    );
                    $cloneScreen->register();
                }

                // Register 2nd confirmation screen for multi-item bids
                if (class_exists(\ksfraser\Wordpress\Woocommerce\Auction\Integration\ConfirmationScreenIntegration::class)) {
                    $confirmationScreen = new \ksfraser\Wordpress\Woocommerce\Auction\Integration\ConfirmationScreenIntegration();
                    $confirmationScreen->register();
                }

                // Register auction dependencies (dependency checks + AJAX hooks)
                if (class_exists(\ksfraser\Wordpress\Woocommerce\Auction\Integration\AuctionDependencies::class)) {
                    $auctionDeps = new \ksfraser\Wordpress\Woocommerce\Auction\Integration\AuctionDependencies();
                    $auctionDeps->register();
                }

                // Register auction admin (admin pages, settings, product tabs)
                if (class_exists(\ksfraser\Wordpress\Woocommerce\Auction\Integration\AuctionAdmin::class)) {
                    $admin = new \ksfraser\Wordpress\Woocommerce\Auction\Integration\AuctionAdmin(
                        new \ksfraser\Wordpress\Woocommerce\Auction\Domain\BidValidator(),
                        new \ksfraser\Wordpress\Woocommerce\Auction\Repository\BidRepository()
                    );
                    $admin->register();
                }

                // TODO: wire AuctionFrontend hooks (class currently has no register()).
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

        // Register PSR-4 JS assets after legacy bootstrap
        if (class_exists(\ksfraser\Wordpress\Woocommerce\Auction\Integration\Plugin\JsBootstrap::class)) {
            (new \ksfraser\Wordpress\Woocommerce\Auction\Integration\Plugin\JsBootstrap())->register();
        }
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
