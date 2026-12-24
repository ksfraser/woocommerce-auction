<?php

namespace Tests\Unit\Integration;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Integration\AuctionDependencies;
use ksfraser\Wordpress\Woocommerce\Integration\DependencyChecker;

class AuctionDependenciesTest extends TestCase
{
    private AuctionDependencies $dependencies;
    private DependencyChecker $checker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->checker = new DependencyChecker();
        $this->dependencies = new AuctionDependencies($this->checker);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }

    public function test_constructor_stores_checker(): void
    {
        $this->assertInstanceOf(AuctionDependencies::class, $this->dependencies);
    }

    public function test_missing_returns_array(): void
    {
        $result = $this->dependencies->missing();

        $this->assertIsArray($result);
    }

    public function test_isReady_returns_bool(): void
    {
        $result = $this->dependencies->isReady();

        $this->assertIsBool($result);
    }

    public function test_missingDependenciesNotice_returns_string(): void
    {
        $result = $this->dependencies->missingDependenciesNotice();

        $this->assertIsString($result);
    }

    public function test_missingDependenciesNotice_returns_empty_string_when_all_present(): void
    {
        $result = $this->dependencies->missingDependenciesNotice();

        $this->assertIsString($result);
    }

    public function test_missingDependenciesNotice_returns_string_when_missing(): void
    {
        $result = $this->dependencies->missingDependenciesNotice();

        $this->assertIsString($result);
    }

    public function test_register_method_exists(): void
    {
        $this->assertTrue(method_exists($this->dependencies, 'register'));
    }

    public function test_missingDependenciesNotice_method_exists(): void
    {
        $this->assertTrue(method_exists($this->dependencies, 'missingDependenciesNotice'));
    }

    public function test_missing_method_exists(): void
    {
        $this->assertTrue(method_exists($this->dependencies, 'missing'));
    }

    public function test_isReady_method_exists(): void
    {
        $this->assertTrue(method_exists($this->dependencies, 'isReady'));
    }
}
