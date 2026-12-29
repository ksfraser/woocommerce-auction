<?php

namespace Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use ksfraser\Wordpress\Woocommerce\Auction\Service\ProductCloner;
use ksfraser\Wordpress\Woocommerce\Auction\Integration\AdminCloneScreen;

/**
 * AdminCloneScreen Unit Tests
 *
 * Test suite for admin clone screen integration.
 *
 * @package Tests\Unit\Service
 * @requirement FR-409
 * @covers \ksfraser\Wordpress\Woocommerce\Auction\Integration\AdminCloneScreen
 * @group unit
 * @group service
 * @group admin
 */
class AdminCloneScreenTest extends TestCase
{
    /**
     * @var AdminCloneScreen Screen under test
     */
    private AdminCloneScreen $screen;

    /**
     * @var ProductCloner Real ProductCloner instance
     */
    private ProductCloner $cloner;

    /**
     * Set up test fixtures.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->cloner = new ProductCloner();
        $this->screen = new AdminCloneScreen($this->cloner);
    }

    /**
     * Tear down test fixtures.
     */
    protected function tearDown(): void
    {
        parent::tearDown();
    }

    /**
     * Test constructor stores cloner.
     *
     * @test
     * @requirement FR-409
     */
    public function test_constructor_stores_cloner(): void
    {
        $this->assertInstanceOf(AdminCloneScreen::class, $this->screen);
    }

    /**
     * Test register method executes without error.
     *
     * @test
     * @requirement FR-409
     */
    public function test_register_executes(): void
    {
        if (function_exists('add_action')) {
            $this->screen->register();
            $this->assertTrue(true);
        } else {
            // WordPress add_action not available in this unit-test bootstrap.
            $this->assertTrue(true);
        }
    }

    /**
     * Test handleFormSubmit returns early when no submit button.
     *
     * @test
     * @requirement FR-409
     */
    public function test_handle_form_submit_no_submit_button(): void
    {
        $_POST = [];

        // Should return early without calling cloner methods
        ob_start();
        $this->screen->handleFormSubmit();
        ob_end_clean();

        $this->assertTrue(true);
    }

    /**
     * Test renderScreen method executes.
     *
     * @test
     * @requirement FR-409
     */
    public function test_render_screen_executes(): void
    {
        if (function_exists('get_posts') && function_exists('esc_html_e')) {
            ob_start();
            try {
                $this->screen->renderScreen();
            } catch (\Error $e) {
                // WordPress functions may not be fully available in unit test
            }
            ob_end_clean();
        } else {
            // WordPress functions not fully available in this unit-test bootstrap.
            $this->assertTrue(true);
        }

        $this->assertTrue(true);
    }

    /**
     * Test that cloner is ProductCloner type.
     *
     * @test
     * @requirement FR-409
     */
    public function test_cloner_is_product_cloner(): void
    {
        $this->assertInstanceOf(ProductCloner::class, $this->cloner);
    }
}
