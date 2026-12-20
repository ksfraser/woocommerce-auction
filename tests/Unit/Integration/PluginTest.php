<?php

declare(strict_types=1);

namespace Tests\Unit\Integration;

use ksfraser\MockWordPress\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Integration\AuctionDependencies;
use ksfraser\Wordpress\Woocommerce\Auction\Integration\Plugin;
use ksfraser\Wordpress\Woocommerce\Integration\DependencyChecker;

final class PluginTest extends TestCase
{
    public function testRegistersPluginsLoadedHook(): void
    {
        $actions = [];
        $plugin = new Plugin(
            __DIR__ . '/plugin.php',
            new AuctionDependencies(new DependencyChecker(static function (): bool { return true; }, static function (): bool { return true; })),
            static function (string $hook, $callback, int $priority = 10) use (&$actions): void {
                $actions[] = [$hook, $callback, $priority];
            },
            static function (): void {
            }
        );

        $plugin->register();

        $this->assertSame('plugins_loaded', $actions[0][0]);
        $this->assertSame([$plugin, 'onPluginsLoaded'], $actions[0][1]);
        $this->assertSame(11, $actions[0][2]);
    }

    public function testLoadsLegacyBootstrapWhenDependenciesReady(): void
    {
        $loaded = false;
        $actions = [];
        $plugin = new Plugin(
            __DIR__ . '/plugin.php',
            new AuctionDependencies(new DependencyChecker(static function (): bool { return true; }, static function (): bool { return true; })),
            static function (string $hook, $callback, int $priority = 10) use (&$actions): void {
                $actions[] = [$hook, $callback, $priority];
            },
            static function () use (&$loaded): void {
                $loaded = true;
            }
        );

        $plugin->onPluginsLoaded();

        $this->assertTrue($loaded);
    }

    public function testRegistersAdminNoticeWhenDependencyMissing(): void
    {
        $loaded = false;
        $actions = [];
        $plugin = new Plugin(
            __DIR__ . '/plugin.php',
            new AuctionDependencies(new DependencyChecker(static function (): bool { return true; }, static function (): bool { return false; })),
            static function (string $hook, $callback, int $priority = 10) use (&$actions): void {
                $actions[] = [$hook, $callback, $priority];
            },
            static function () use (&$loaded): void {
                $loaded = true;
            }
        );

        $plugin->onPluginsLoaded();

        $this->assertFalse($loaded);
        $this->assertSame('admin_notices', $actions[0][0]);
        $this->assertSame([$plugin, 'renderMissingDependenciesNotice'], $actions[0][1]);
    }

    public function testMissingDependenciesNoticeMentionsWooCommerce(): void
    {
        $plugin = new Plugin(
            __DIR__ . '/plugin.php',
            new AuctionDependencies(new DependencyChecker(static function (): bool { return true; }, static function (): bool { return false; })),
            static function (): void {
            },
            static function (): void {
            }
        );

        $this->assertStringContainsString('WooCommerce', $plugin->missingDependenciesNotice());
    }
}
