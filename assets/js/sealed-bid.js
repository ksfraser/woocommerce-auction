/**
 * Sealed-bid auction client-side encryption and submission.
 *
 * Encrypts the bid amount using AES-256-GCM (Web Crypto API) before sending
 * to the server, so the bid amount is never transmitted or stored in plaintext.
 *
 * Requires ksfSealedBid object localized by the frontend:
 *   ksfSealedBid.ajaxurl  - admin-ajax.php URL
 *   ksfSealedBid.nonce    - AJAX nonce for sealed-bid actions
 *   ksfSealedBid.masterKey - AES-256 master key (32 bytes)
 */

jQuery(document).ready(function ($) {
    'use strict';

    if (typeof ksfSealedBid === 'undefined' || !ksfSealedBid.masterKey) {
        return;
    }

    var $form = $('#ksf-wcact-sealed-bid-form');
    if (!$form.length) {
        return;
    }

    var $bidInput = $('#_sealed_actual_bid');
    var $status = $('#ksf-wcact-sealed-status');
    var $submitBtn = $('.sealed_auction_bid');

    /**
     * Convert a string to a Uint8Array.
     */
    function strToUint8Array(str) {
        var encoder = new TextEncoder();
        return encoder.encode(str);
    }

    /**
     * Convert a Uint8Array to base64 string.
     */
    function uint8ArrayToBase64(bytes) {
        var binary = '';
        var len = bytes.byteLength;
        for (var i = 0; i < len; i++) {
            binary += String.fromCharCode(bytes[i]);
        }
        return window.btoa(binary);
    }

    /**
     * Convert base64 string to Uint8Array.
     */
    function base64ToUint8Array(base64) {
        var binary = window.atob(base64);
        var len = binary.length;
        var bytes = new Uint8Array(len);
        for (var i = 0; i < len; i++) {
            bytes[i] = binary.charCodeAt(i);
        }
        return bytes;
    }

    /**
     * Show status message in the sealed-bid status area.
     */
    function showStatus(message, type) {
        $status.removeClass('ksf-wcact-sealed-success ksf-wcact-sealed-error');
        if (type === 'success') {
            $status.addClass('ksf-wcact-sealed-success');
        } else if (type === 'error') {
            $status.addClass('ksf-wcact-sealed-error');
        }
        $status.text(message);
    }

    /**
     * Import the master key as an AES-GCM crypto key.
     */
    function importMasterKey() {
        var keyBytes = strToUint8Array(ksfSealedBid.masterKey);
        return window.crypto.subtle.importKey(
            'raw',
            keyBytes,
            { name: 'AES-GCM', length: 256 },
            false,
            ['encrypt']
        );
    }

    /**
     * Encrypt a bid amount string using AES-256-GCM.
     * Returns base64(IV + ciphertext + tag).
     */
    function encryptBid(bidAmountStr) {
        return importMasterKey().then(function (key) {
            var iv = window.crypto.getRandomValues(new Uint8Array(12));
            var plaintext = strToUint8Array(bidAmountStr);

            return window.crypto.subtle.encrypt(
                { name: 'AES-GCM', iv: iv },
                key,
                plaintext
            ).then(function (encrypted) {
                // Web Crypto returns ciphertext + tag concatenated
                var encryptedBytes = new Uint8Array(encrypted);
                var combined = new Uint8Array(12 + encryptedBytes.byteLength);
                combined.set(iv, 0);
                combined.set(encryptedBytes, 12);
                return uint8ArrayToBase64(combined);
            });
        });
    }

    /**
     * Compute SHA-256 hash of a string, returned as hex.
     */
    function hashBid(bidAmountStr) {
        var data = strToUint8Array(bidAmountStr);
        return window.crypto.subtle.digest('SHA-256', data).then(function (hash) {
            var hashBytes = new Uint8Array(hash);
            var hex = '';
            for (var i = 0; i < hashBytes.byteLength; i++) {
                hex += hashBytes[i].toString(16).padStart(2, '0');
            }
            return hex;
        });
    }

    /**
     * Handle sealed-bid form submission.
     */
    $form.on('click', '.sealed_auction_bid', function (e) {
        e.preventDefault();

        var bidAmount = $bidInput.val();
        if (!bidAmount || isNaN(parseFloat(bidAmount)) || parseFloat(bidAmount) <= 0) {
            showStatus('Please enter a valid bid amount.', 'error');
            return;
        }

        $submitBtn.prop('disabled', true).text('Encrypting...');
        showStatus('');

        var productId = $('#time').data('product');

        encryptBid(bidAmount).then(function (encryptedBase64) {
            return hashBid(bidAmount).then(function (hashHex) {
                return { encrypted: encryptedBase64, hash: hashHex };
            });
        }).then(function (result) {
            return $.ajax({
                type: 'POST',
                url: ksfSealedBid.ajaxurl,
                data: {
                    action: 'submit_sealed_bid',
                    auction_id: productId,
                    bid_amount: bidAmount,
                    encrypted_bid: result.encrypted,
                    bid_hash: result.hash,
                    nonce: ksfSealedBid.nonce
                }
            });
        }).then(function (response) {
            if (response.success) {
                showStatus('Your sealed bid has been submitted successfully.', 'success');
                $bidInput.prop('disabled', true);
                $submitBtn.prop('disabled', true).text('Bid Submitted');
            } else {
                showStatus(response.data || 'Failed to submit sealed bid.', 'error');
                $submitBtn.prop('disabled', false).text('Submit Sealed Bid');
            }
        }).fail(function (xhr) {
            var msg = 'An error occurred while submitting your sealed bid.';
            if (xhr.responseJSON && xhr.responseJSON.data) {
                msg = xhr.responseJSON.data;
            }
            showStatus(msg, 'error');
            $submitBtn.prop('disabled', false).text('Submit Sealed Bid');
        });
    });
});
