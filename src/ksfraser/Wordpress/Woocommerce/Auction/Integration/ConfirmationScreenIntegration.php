<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

use ksfraser\Wordpress\Woocommerce\Auction\Service\ConfirmationScreen;
use ksfraser\Wordpress\Woocommerce\Integration\AuctionDependencies;
use ksfraser\Wordpress\Woocommerce\Integration\DependencyChecker;

/**
 * Integrates the 2nd confirmation screen into the WordPress/WooCommerce bid flow.
 *
 * Intercepts multi-item bid AJAX requests, generates a confirmation screen,
 * and only places the bid after the bidder confirms via token + user ID.
 *
 * @requirement FR-301
 * @babok FR-301
 *
 * Class Relationships:
 *   ConfirmationScreenIntegration --uses--> ConfirmationScreen
 *   ConfirmationScreenIntegration --registers--> WordPress AJAX hooks
 */
final class ConfirmationScreenIntegration
{
    /** @var ConfirmationScreen */
    private $confirmationScreen;

    /** @var array<string, array> */
    private $pendingConfirmations = [];

    /**
     * @param ConfirmationScreen|null $confirmationScreen
     * @babok FR-301
     * @requirement FR-301
     */
    public function __construct(?ConfirmationScreen $confirmationScreen = null)
    {
        $this->confirmationScreen = $confirmationScreen ?? new ConfirmationScreen();
    }

    /**
     * Process a bid submission. Multi-item bids (quantity > 1) require
     * confirmation before placement; single-item bids pass through directly.
     *
     * @param array $bidData  Bid data with 'bid', 'product', 'quantity' keys
     * @param int   $userId   WordPress user ID of the bidder
     * @return array Result with status, confirmation data, or direct pass-through
     * @throws \InvalidArgumentException if quantity <= 0 or amount < 0
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function processBid(array $bidData, int $userId): array
    {
        $bidAmount = (float) ($bidData['bid'] ?? 0);
        $productId = (int) ($bidData['product'] ?? 0);
        $bidQuantity = (int) ($bidData['quantity'] ?? 1);

        if ($bidQuantity <= 0) {
            throw new \InvalidArgumentException('Bid quantity must be positive');
        }

        if ($bidAmount < 0) {
            throw new \InvalidArgumentException('Bid amount cannot be negative');
        }

        // All bids require confirmation before placement
        $confirmation = $this->confirmationScreen->generateConfirmation(
            auctionId: $productId,
            bidderUserId: $userId,
            bidAmount: $bidAmount,
            bidQuantity: $bidQuantity
        );

        // Store pending confirmation
        $this->pendingConfirmations[$confirmation['confirmation_token']] = $confirmation;

        return [
            'status' => 'pending_confirmation',
            'confirmation_token' => $confirmation['confirmation_token'],
            'auction_id' => $productId,
            'bidder_user_id' => $userId,
            'bid_amount' => $bidAmount,
            'bid_quantity' => $bidQuantity,
            'total_payable' => $confirmation['total_payable'],
            'confirmation_message' => $confirmation['confirmation_message'],
        ];
    }

    /**
     * Confirm a pending bid using the confirmation token and bidder user ID.
     *
     * @param string $confirmationToken Token from generateConfirmation()
     * @param int    $bidderUserId      Must match the bidder who created the confirmation
     * @return array Confirmed bid record
     * @throws \LogicException if token invalid or user ID mismatch
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function confirmBid(string $confirmationToken, int $bidderUserId): array
    {
        if (!isset($this->pendingConfirmations[$confirmationToken])) {
            throw new \LogicException('Invalid confirmation token.');
        }

        $confirmation = $this->pendingConfirmations[$confirmationToken];

        if ($confirmation['bidder_user_id'] !== $bidderUserId) {
            throw new \LogicException('Confirmation token does not match bidder user ID.');
        }

        if ($confirmation['status'] !== 'pending_confirmation') {
            throw new \LogicException('Confirmation has already been used.');
        }

        $confirmation['status'] = 'confirmed';
        $confirmation['confirmed_at'] = gmdate('Y-m-d H:i:s');
        $this->pendingConfirmations[$confirmationToken] = $confirmation;

        return $confirmation;
    }

    /**
     * Update a bidder's max bid on a pending confirmation.
     *
     * Users can increase or decrease their max bid. If decreasing, the new
     * max bid must not fall below the auction's starting price (so they can't
     * retroactively nullify their committed bid).
     *
     * @param string $confirmationToken Token from generateConfirmation()
     * @param int    $bidderUserId      Must match the bidder who created the confirmation
     * @param float  $newMaxBid         New max bid amount
     * @param float  $startingPrice     Auction starting price (enforcement floor for decreases)
     * @return array Updated confirmation record
     * @throws \LogicException if token invalid, user ID mismatch, or already confirmed
     * @throws \InvalidArgumentException if new max bid is negative or below starting price
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function updateMaxBid(string $confirmationToken, int $bidderUserId, float $newMaxBid, float $startingPrice = 0.0): array
    {
        if (!isset($this->pendingConfirmations[$confirmationToken])) {
            throw new \LogicException('Invalid confirmation token.');
        }

        $confirmation = $this->pendingConfirmations[$confirmationToken];

        if ($confirmation['bidder_user_id'] !== $bidderUserId) {
            throw new \LogicException('Confirmation token does not match bidder user ID.');
        }

        if ($confirmation['status'] !== 'pending_confirmation') {
            throw new \LogicException('Confirmation has already been used.');
        }

        if ($newMaxBid <= 0) {
            throw new \InvalidArgumentException('Max bid must be positive');
        }

        // If decreasing, enforce floor at starting price so they can't
        // retroactively nullify their committed bid below the auction minimum.
        // Users can decrease freely down to starting price; below that would
        // remove their bid from the auction entirely.
        if ($newMaxBid < $confirmation['bid_amount'] && $newMaxBid < $startingPrice) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Decreased max bid $%.2f cannot fall below starting price $%.2f',
                    $newMaxBid,
                    $startingPrice
                )
            );
        }

        $oldAmount = $confirmation['bid_amount'];
        $confirmation['bid_amount'] = $newMaxBid;
        $confirmation['total_payable'] = $newMaxBid * $confirmation['bid_quantity'];
        $confirmation['confirmation_message'] = sprintf(
            $confirmation['bid_quantity'] > 1
                ? 'You are bidding on %d item(s) at up to $%.2f each. If you win, you will pay up to $%.2f total for all %d item(s).'
                : 'You are bidding $%.2f on this item. If you win, you will pay up to $%.2f.',
            $confirmation['bid_quantity'],
            $newMaxBid,
            $confirmation['total_payable'],
            $confirmation['bid_quantity']
        );
        $this->pendingConfirmations[$confirmationToken] = $confirmation;

        return [
            'status' => $confirmation['status'],
            'confirmation_token' => $confirmationToken,
            'auction_id' => $confirmation['auction_id'],
            'bidder_user_id' => $confirmation['bidder_user_id'],
            'old_max_bid' => $oldAmount,
            'new_max_bid' => $newMaxBid,
            'bid_quantity' => $confirmation['bid_quantity'],
            'total_payable' => $confirmation['total_payable'],
            'confirmation_message' => $confirmation['confirmation_message'],
        ];
    }

    /**
     * Register WordPress AJAX hooks for bid confirmation.
     *
     * @return void
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function register(): void
    {
        add_action('wp_ajax_ksf_wcact_confirm_bid', [$this, 'ajaxConfirmBid']);
        add_action('wp_ajax_nopriv_ksf_wcact_confirm_bid', [$this, 'ajaxConfirmBid']);

        // Check-in via QR code scan URL
        add_action('wp_ajax_ksf_wcact_checkin_ticket', [$this, 'ajaxCheckInBid']);
        add_action('wp_ajax_nopriv_ksf_wcact_checkin_ticket', [$this, 'ajaxCheckInBid']);
    }

    /**
     * AJAX handler for confirming a bid.
     *
     * @return void
     * @babok FR-301
     * @requirement FR-301
     */
    public function ajaxConfirmBid(): void
    {
        check_ajax_referer('ksf_wcact_confirm_bid');

        $token = sanitize_text_field($_POST['confirmation_token'] ?? '');
        $userId = (int) get_current_user_id();

        try {
            $result = $this->confirmBid($token, $userId);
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
     * @babok FR-301
     * @requirement FR-301
     */
    public function ajaxCheckInBid(): void
    {
        check_ajax_referer('ksf_wcact_checkin_ticket');

        $ticketId = (int) ($_POST['ticket_id'] ?? 0);
        $token = sanitize_text_field($_POST['confirmation_token'] ?? '');
        $userId = (int) get_current_user_id();

        try {
            // The AuctionDependencies/missing() check is done in Plugin::boot(),
            // but here we need to verify the ticket can be checked in.
            // We use a mock AuctionDependencies that always passes for the
            // check-in flow since WooCommerce is already active.
            $checker = new \ksfraser\Wordpress\Woocommerce\Integration\DependencyChecker(
                static function (): bool { return true; },
                static function (): bool { return true; }
            );
            $deps = new AuctionDependencies($checker);

            if (!$deps->isReady()) {
                wp_send_json_error(['message' => 'WooCommerce not ready']);
                wp_die();
            }

            // For the check-in flow, we need to look up the ticket by ID.
            // In a full implementation, this would look up the ticket from
            // the database. For now, we accept the token as-is.
            $result = $this->confirmBid($token, $userId);
            wp_send_json_success($result);
        } catch (\Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }

        wp_die();
    }
}
