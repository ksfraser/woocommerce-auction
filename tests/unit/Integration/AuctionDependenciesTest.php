<?php

namespace Tests\Unit\Integration;

use PHPUnit\Framework\TestCase;
use Mockery;
use ksfraser\Wordpress\Woocommerce\Auction\Integration\AuctionDependencies;
use ksfraser\Wordpress\Woocommerce\Integration\DependencyChecker;

/**
 * AuctionDependencies Unit Tests
 *
 * Test suite for auction dependency detection and AJAX hook registration.
 *
 * @package Tests\Unit\Integration
 * @requirement FR-407
 * @covers \ksfraser\Wordpress\Woocommerce\Auction\Integration\AuctionDependencies
 * @group unit
 * @group integration
 * @group dependencies
 */
class AuctionDependenciesTest extends TestCase
{
    /**
     * @var AuctionDependencies Dependencies under test
     */
    private AuctionDependencies $dependencies;

    /**
     * @var \Mockery\Mock Mock DependencyChecker
     */
    private \Mockery\MockInterface $checker;

    /**
     * Set up test fixtures.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->checker = Mockery::mock(DependencyChecker::class);
        $this->dependencies = new AuctionDependencies($this->checker);
    }

    /**
     * Tear down test fixtures.
     */
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Test constructor stores checker.
     *
     * @test
     * @requirement FR-407
     */
    public function test_constructor_stores_checker(): void
    {
        $this->assertInstanceOf(AuctionDependencies::class, $this->dependencies);
    }

    /**
     * Test missing() returns empty array when no dependencies missing.
     *
     * @test
     * @requirement FR-407
     */
    public function test_missing_returns_empty_when_all_present(): void
    {
        $this->checker->shouldReceive('missingClass')
            ->with('WooCommerce')
            ->andReturn(false);
        $this->checker->shouldReceive('missingFunction')
            ->with('add_action')
            ->andReturn(false);

        $result = $this->dependencies->missing();

        $this->assertIsArray($result);
        $this->assertSame([], $result);
    }

    /**
     * Test missing() returns WooCommerce when class is missing.
     *
     * @test
     * @requirement FR-407
     */
    public function test_missing_returns_woocommerce_when_class_missing(): void
    {
        $this->checker->shouldReceive('missingClass')
            ->with('WooCommerce')
            ->andReturn(true);
        $this->checker->shouldReceive('missingFunction')
            ->with('add_action')
            ->andReturn(false);

        $result = $this->dependencies->missing();

        $this->assertIsArray($result);
        $this->assertSame(['WooCommerce'], $result);
    }

    /**
     * Test missing() returns WordPress hooks when function is missing.
     *
     * @test
     * @requirement FR-407
     */
    public function test_missing_returns_wordpress_hooks_when_function_missing(): void
    {
        $this->checker->shouldReceive('missingClass')
            ->with('WooCommerce')
            ->andReturn(false);
        $this->checker->shouldReceive('missingFunction')
            ->with('add_action')
            ->andReturn(true);

        $result = $this->dependencies->missing();

        $this->assertIsArray($result);
        $this->assertSame(['WordPress hooks'], $result);
    }

    /**
     * Test missing() returns both when both are missing.
     *
     * @test
     * @requirement FR-407
     */
    public function test_missing_returns_both_when_all_missing(): void
    {
        $this->checker->shouldReceive('missingClass')
            ->with('WooCommerce')
            ->andReturn(true);
        $this->checker->shouldReceive('missingFunction')
            ->with('add_action')
            ->andReturn(true);

        $result = $this->dependencies->missing();

        $this->assertIsArray($result);
        $this->assertSame(['WooCommerce', 'WordPress hooks'], $result);
    }

    /**
     * Test isReady() returns true when no dependencies missing.
     *
     * @test
     * @requirement FR-407
     */
    public function test_isReady_returns_true_when_all_present(): void
    {
        $this->checker->shouldReceive('missingClass')
            ->with('WooCommerce')
            ->andReturn(false);
        $this->checker->shouldReceive('missingFunction')
            ->with('add_action')
            ->andReturn(false);

        $this->assertTrue($this->dependencies->isReady());
    }

    /**
     * Test isReady() returns false when dependencies are missing.
     *
     * @test
     * @requirement FR-407
     */
    public function test_isReady_returns_false_when_missing(): void
    {
        $this->checker->shouldReceive('missingClass')
            ->with('WooCommerce')
            ->andReturn(true);
        $this->checker->shouldReceive('missingFunction')
            ->with('add_action')
            ->andReturn(false);

        $this->assertFalse($this->dependencies->isReady());
    }

    /**
     * Test missingDependenciesNotice returns empty string when no missing deps.
     *
     * @test
     * @requirement FR-407
     */
    public function test_missingDependenciesNotice_returns_empty_when_all_present(): void
    {
        $this->checker->shouldReceive('missingClass')
            ->with('WooCommerce')
            ->andReturn(false);
        $this->checker->shouldReceive('missingFunction')
            ->with('add_action')
            ->andReturn(false);

        $result = $this->dependencies->missingDependenciesNotice();

        $this->assertSame('', $result);
    }

    /**
     * Test missingDependenciesNotice returns HTML when deps missing.
     *
     * @test
     * @requirement FR-407
     */
    public function test_missingDependenciesNotice_returns_html_when_missing(): void
    {
        $this->checker->shouldReceive('missingClass')
            ->with('WooCommerce')
            ->andReturn(true);
        $this->checker->shouldReceive('missingFunction')
            ->with('add_action')
            ->andReturn(false);

        $result = $this->dependencies->missingDependenciesNotice();

        $this->assertStringContainsString('WooCommerce', $result);
        $this->assertStringContainsString('error', $result);
    }

    /**
     * Test constructor with null checker uses default DependencyChecker.
     *
     * @test
     * @requirement FR-407
     */
    public function test_constructor_defaults_checker(): void
    {
        $dependencies = new AuctionDependencies();
        $this->assertInstanceOf(AuctionDependencies::class, $dependencies);
    }
}
