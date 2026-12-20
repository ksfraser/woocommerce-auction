<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Integration;

use ksfraser\Wordpress\Woocommerce\Auction\Service\ConfirmationScreen;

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

        // Single-item bid passes through without confirmation
        if ($bidQuantity === 1) {
            return [
                'status' => 'direct',
                'auction_id' => $productId,
                'bidder_user_id' => $userId,
                'bid_amount' => $bidAmount,
                'bid_quantity' => $bidQuantity,
                'confirmation_token' => null,
            ];
        }

        // Multi-item bid requires confirmation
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
     * Register WordPress AJAX hooks for bid confirmation.
     *
     * @return void
     *
     * @requirement FR-301
     */
    public function register(): void
    {
        add_action('wp_ajax_ksf_wcact_confirm_bid', [$this, 'ajaxConfirmBid']);
        add_action('wp_ajax_nopriv_ksf_wcact_confirm_bid', [$this, 'ajaxConfirmBid']);
    }

    /**
     * AJAX handler for confirming a bid.
     *
     * @return void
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
}
