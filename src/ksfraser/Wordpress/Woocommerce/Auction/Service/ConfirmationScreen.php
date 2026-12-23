<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Service;

/**
 * Manages 2nd confirmation screen for multi-item bids.
 *
 * When a bidder bids on X items in a multi-item auction, they must confirm
 * that they understand they could win X items and will pay their max bid
 * × X items. The confirmation generates a token; the bid is only finalized
 * when the token is presented with the matching bidder user ID.
 *
 * @requirement FR-301
 * @babok FR-301
 *
 * Class Relationships:
 *   ConfirmationScreen --creates--> Confirmation records (in-memory)
 */
final class ConfirmationScreen
{
    /** @var array<string, array> */
    private $confirmations = [];

    /**
     * Generate a confirmation screen for a multi-item bid.
     *
     * @param int    $auctionId          Auction product ID
     * @param int    $bidderUserId       User placing the bid
     * @param float  $bidAmount          Max bid amount per item
     * @param int    $bidQuantity        Number of items to bid on
     * @param int    $totalItemsAvailable Total items available in auction
     * @param string $auctionStart       Auction start datetime
     * @param string $auctionEnd         Auction end datetime
     * @return array Confirmation data including token and message
     * @throws \InvalidArgumentException if quantity <= 0 or > total items
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function generateConfirmation(
        int $auctionId,
        int $bidderUserId,
        float $bidAmount,
        int $bidQuantity,
        int $totalItemsAvailable = 0,
        string $auctionStart = '',
        string $auctionEnd = ''
    ): array {
        if ($bidQuantity <= 0) {
            throw new \InvalidArgumentException('Bid quantity must be positive');
        }

        if ($totalItemsAvailable > 0 && $bidQuantity > $totalItemsAvailable) {
            throw new \InvalidArgumentException(
                sprintf('Bid quantity %d exceeds available items %d', $bidQuantity, $totalItemsAvailable)
            );
        }

        $token = bin2hex(random_bytes(16));
        $totalPayable = $bidAmount * $bidQuantity;

        $isMultiItem = $bidQuantity > 1;
        $status = 'pending_confirmation';
        if ($isMultiItem) {
            $confirmationMessage = sprintf(
                'You are bidding on %d item(s) at up to $%.2f each. If you win, you will pay up to $%.2f total for all %d item(s).',
                $bidQuantity,
                $bidAmount,
                $totalPayable,
                $bidQuantity
            );
        } else {
            $confirmationMessage = sprintf(
                'You are bidding $%.2f on this item. If you win, you will pay up to $%.2f.',
                $bidAmount,
                $totalPayable
            );
        }

        $confirmation = [
            'confirmation_token' => $token,
            'auction_id' => $auctionId,
            'bidder_user_id' => $bidderUserId,
            'bid_amount' => $bidAmount,
            'bid_quantity' => $bidQuantity,
            'total_payable' => $totalPayable,
            'total_items_available' => $totalItemsAvailable,
            'auction_start' => $auctionStart,
            'auction_end' => $auctionEnd,
            'status' => $status,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'confirmation_message' => $confirmationMessage,
        ];

        $this->confirmations[$token] = $confirmation;

        return $confirmation;
    }

    /**
     * Confirm a bid using the confirmation token and bidder user ID.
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
        if (!isset($this->confirmations[$confirmationToken])) {
            throw new \LogicException('Invalid confirmation token.');
        }

        $confirmation = $this->confirmations[$confirmationToken];

        if ($confirmation['bidder_user_id'] !== $bidderUserId) {
            throw new \LogicException('Confirmation token does not match bidder user ID.');
        }

        if ($confirmation['status'] !== 'pending_confirmation') {
            throw new \LogicException('Confirmation has already been used.');
        }

        $confirmation['status'] = 'confirmed';
        $confirmation['confirmed_at'] = gmdate('Y-m-d H:i:s');
        $this->confirmations[$confirmationToken] = $confirmation;

        return $confirmation;
    }

    /**
     * Get a confirmation by token (for inspection).
     *
     * @param string $confirmationToken
     * @return array|null
     *
     * @requirement FR-301
     * @babok FR-301
     */
    public function getConfirmation(string $confirmationToken): ?array
    {
        return $this->confirmations[$confirmationToken] ?? null;
    }
}
