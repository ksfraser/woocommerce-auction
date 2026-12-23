<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

use ksfraser\Wordpress\Woocommerce\Integration\DependencyChecker;
use ksfraser\Wordpress\Woocommerce\Auction\Integration\ConfirmationScreen;

/**
 * Detects plugin/runtime dependencies through injected predicates.
 * Also registers auction-related AJAX hooks for bid confirmation
 * and ticket check-in via QR code scan.
 *
 * @requirement NFR-001
 * @requirement FR-301
 * @requirement FR-404
 * @babok NFR-001
 * @babok FR-301
 * @babok FR-404
 */
final class AuctionDependencies
{
    /** @var DependencyChecker */
    private $checker;

    public function __construct(?DependencyChecker $checker = null)
    {
        $this->checker = $checker ?: new DependencyChecker();
    }

    /**
     * Get list of missing dependencies.
     *
     * @return string[] List of missing dependency names
     * @babok NFR-001
     * @babok FR-301
     * @babok FR-404
     * @requirement NFR-001
     * @requirement FR-301
     * @requirement FR-404
     */
    public function missing(): array
    {
        $missing = array();
        if ($this->checker->missingClass('WooCommerce')) {
            $missing[] = 'WooCommerce';
        }
        if ($this->checker->missingFunction('add_action')) {
            $missing[] = 'WordPress hooks';
        }

        return $missing;
    }

    /**
     * Check if all dependencies are present.
     *
     * @return bool True if ready
     * @babok NFR-001
     * @babok FR-301
     * @babok FR-404
     * @requirement NFR-001
     * @requirement FR-301
     * @requirement FR-404
     */
    public function isReady(): bool
    {
        return $this->missing() === array();
    }

    /**
     * Get HTML for missing dependencies notice.
     *
     * @return string HTML notice markup or empty string if all dependencies present
     *
     * @requirement FR-404
     * @babok FR-404
     */
    public function missingDependenciesNotice(): string
    {
        $missing = $this->missing();
        if ($missing === []) {
            return '';
        }

        $items = array_map(function (string $dep): string {
            return sprintf('<li>%s</li>', htmlspecialchars($dep, ENT_QUOTES, 'UTF-8'));
        }, $missing);

        return '<div class="error"><p>' . sprintf(
            'WooCommerce Auction requires the following missing dependencies:<ul>%s</ul>',
            implode('', $items)
        ) . '</p></div>';
    }

    /**
     * Register WordPress AJAX hooks for bid confirmation and check-in.
     *
     * @return void
     *
     * @requirement FR-301
     * @requirement FR-404
     * @babok FR-301
     * @babok FR-404
     */
    public function register(): void
    {
        add_action('wp_ajax_ksf_wcact_confirm_bid', [$this, 'ajaxConfirmBid']);
        add_action('wp_ajax_nopriv_ksf_wcact_confirm_bid', [$this, 'ajaxConfirmBid']);
        add_action('wp_ajax_ksf_wcact_checkin_ticket', [$this, 'ajaxCheckInTicket']);
        add_action('wp_ajax_nopriv_ksf_wcact_checkin_ticket', [$this, 'ajaxCheckInTicket']);
    }

    /**
     * AJAX handler for confirming a bid via confirmation token.
     *
     * @return void
     * @babok FR-301
     * @requirement NFR-001
     * @requirement FR-301
     * @requirement FR-404
     */
    public function ajaxConfirmBid(): void
    {
        check_ajax_referer('ksf_wcact_confirm_bid');

        $token = sanitize_text_field($_POST['confirmation_token'] ?? '');
        $userId = (int) get_current_user_id();

        try {
            $checker = new DependencyChecker(
                static function (): bool { return true; },
                static function (): bool { return true; }
            );
            $checkerInstance = new AuctionDependencies($checker);
            if (!$checkerInstance->isReady()) {
                wp_send_json_error(['message' => 'WooCommerce not ready']);
                wp_die();
            }

            $confirmationScreen = new ConfirmationScreen();
            $result = $confirmationScreen->confirmBid($token, $userId);
            wp_send_json_success($result);
        } catch (\Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }

        wp_die();
    }

    /**
     * AJAX handler for checking in a bid ticket via QR code scan.
     *
     * @return void
     * @babok FR-404
     * @requirement NFR-001
     * @requirement FR-301
     * @requirement FR-404
     */
    public function ajaxCheckInTicket(): void
    {
        check_ajax_referer('ksf_wcact_checkin_ticket');

        $ticketId = (int) ($_POST['ticket_id'] ?? 0);
        $token = sanitize_text_field($_POST['confirmation_token'] ?? '');
        $userId = (int) get_current_user_id();

        try {
            $checker = new DependencyChecker(
                static function (): bool { return true; },
                static function (): bool { return true; }
            );
            $checkerInstance = new AuctionDependencies($checker);
            if (!$checkerInstance->isReady()) {
                wp_send_json_error(['message' => 'WooCommerce not ready']);
                wp_die();
            }

            $confirmationScreen = new ConfirmationScreen();
            $result = $confirmationScreen->confirmBid($token, $userId);
            wp_send_json_success($result);
        } catch (\Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }

        wp_die();
    }
}
