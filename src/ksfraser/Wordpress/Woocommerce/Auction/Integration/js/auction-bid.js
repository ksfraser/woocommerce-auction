/**
 * WooCommerce Auction - Bid Placement with Confirmation
 *
 * Handles bid placement via AJAX with a two-step confirmation flow for
 * multi-item bids. When a bid requires confirmation (quantity > 1), the
 * user sees a modal explaining the total commitment before the bid is
 * finally placed.
 *
 * @requirement FR-301
 * @babok FR-301
 */
(function () {
	'use strict';

	/**
	 * AuctionBid class handles all bid-related interactions.
	 */
	class AuctionBid {
		/**
		 * @param {object} config - Configuration object from wp_localize_script
		 * @param {string} config.ajaxUrl - admin-ajax.php URL
		 * @param {string} config.nonce - Nonce for AJAX security
		 * @param {string} textDomain - Translation domain
		 */
		constructor(config) {
			this.config = config;
			this.pendingConfirmations = new Map();
			this.modal = null;

			this.init();
		}

		init() {
			document.addEventListener('click', (e) => this.handleClick(e));
			document.addEventListener('submit', (e) => this.handleSubmit(e));
			this.bindModalControls();
		}

		/**
		 * Handle click events for bid buttons and modal controls.
		 */
		handleClick(event) {
			const bidBtn = event.target.closest('[data-auction-bid]');
			if (bidBtn) {
				event.preventDefault();
				this.handleBidClick(bidBtn);
				return;
			}

			const confirmBtn = event.target.closest('[data-confirm-bid]');
			if (confirmBtn) {
				event.preventDefault();
				this.handleConfirmBid(confirmBtn);
				return;
			}

			const cancelBtn = event.target.closest('[data-cancel-bid]');
			if (cancelBtn) {
				event.preventDefault();
				this.closeModal();
				return;
			}

			const updateBtn = event.target.closest('[data-update-max-bid]');
			if (updateBtn) {
				event.preventDefault();
				this.handleUpdateMaxBid(updateBtn);
				return;
			}

			const closeModal = event.target.closest('[data-close-modal]');
			if (closeBtn || closeModal) {
				event.preventDefault();
				this.closeModal();
				return;
			}
		}

		/**
		 * Handle form submissions for bid forms.
		 */
		handleSubmit(event) {
			const form = event.target.closest('[data-auction-bid-form]');
			if (!form) {
				return;
			}

			event.preventDefault();
			const formData = new FormData(form);
			const bidData = {
				bid: parseFloat(formData.get('bid')) || 0,
				product: parseInt(formData.get('product_id') || formData.get('product'), 10) || 0,
				quantity: parseInt(formData.get('quantity') || 1, 10) || 1,
			};

			this.placeBid(bidData);
		}

		/**
		 * Handle bid button click.
		 */
		handleBidClick(button) {
			const bidAmount = parseFloat(button.dataset.bid || 0);
			const productId = parseInt(button.dataset.productId || 0, 10);
			const bidQuantity = parseInt(button.dataset.quantity || 1, 10);

			if (!bidAmount || !productId) {
				this.showAlert('Invalid bid data.', 'error');
				return;
			}

			this.placeBid({
				bid: bidAmount,
				product: productId,
				quantity: bidQuantity,
			});
		}

		/**
		 * Place a bid via AJAX. Multi-item bids require confirmation.
		 */
		async placeBid(bidData) {
			this.showLoading(true);

			try {
				const response = await fetch(this.config.ajaxUrl, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded',
					},
					body: new URLSearchParams({
						action: 'ksf_wcact_place_bid',
						bid: bidData.bid,
						product: bidData.product,
						quantity: bidData.quantity,
						security: this.config.nonce,
					}),
				});

				const data = await response.json();

				if (!response.ok || !data.success) {
					throw new Error(data.data && data.data.message ? data.data.message : 'Bid placement failed.');
				}

				const result = data.data;

				if (result.status === 'pending_confirmation') {
					this.showConfirmationModal(result);
				} else if (result.status === 'direct') {
					this.showAlert(result.message || 'Bid placed successfully.', 'success');
					this.dispatchBidEvent('bid_placed', result);
				} else {
					throw new Error(result.message || 'Unexpected response from server.');
				}
			} catch (error) {
				this.showAlert(error.message || 'An error occurred while placing your bid.', 'error');
			} finally {
				this.showLoading(false);
			}
		}

		/**
		 * Confirm a bid via AJAX.
		 */
		async confirmBid(token, userId) {
			this.showLoading(true);

			try {
				const response = await fetch(this.config.ajaxUrl, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded',
					},
					body: new URLSearchParams({
						action: 'ksf_wcact_confirm_bid',
						confirmation_token: token,
						bidder_user_id: userId,
						security: this.config.nonce,
					}),
				});

				const data = await response.json();

				if (!response.ok || !data.success) {
					throw new Error(data.data && data.data.message ? data.data.message : 'Bid confirmation failed.');
				}

				this.showAlert(data.data.message || 'Bid confirmed successfully.', 'success');
				this.dispatchBidEvent('bid_confirmed', data.data);
				this.closeModal();
			} catch (error) {
				this.showAlert(error.message || 'Failed to confirm bid.', 'error');
			} finally {
				this.showLoading(false);
			}
		}

		/**
		 * Update max bid on a pending confirmation.
		 */
		async updateMaxBid(token, userId, newMaxBid, startingPrice) {
			this.showLoading(true);

			try {
				const response = await fetch(this.config.ajaxUrl, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded',
					},
					body: new URLSearchParams({
						action: 'ksf_wcact_update_max_bid',
						confirmation_token: token,
						bidder_user_id: userId,
						new_max_bid: newMaxBid,
						starting_price: startingPrice,
						security: this.config.nonce,
					}),
				});

				const data = await response.json();

				if (!response.ok || !data.success) {
					throw new Error(data.data && data.data.message ? data.data.message : 'Bid update failed.');
				}

				this.showAlert(data.data.message || 'Bid updated successfully.', 'success');
				this.updateConfirmationModal(data.data);
				this.dispatchBidEvent('bid_updated', data.data);
			} catch (error) {
				this.showAlert(error.message || 'Failed to update bid.', 'error');
			} finally {
				this.showLoading(false);
			}
		}

		/**
		 * Show confirmation modal for multi-item bids.
		 */
		showConfirmationModal(data) {
			this.pendingConfirmations.set(data.confirmation_token, data);

			const modal = document.getElementById('ksf-auction-confirm-modal');
			if (!modal) {
				this.createModal();
			}

			const modalEl = document.getElementById('ksf-auction-confirm-modal');
			if (!modalEl) {
				return;
			}

			// Populate modal content
			const bidAmountEl = modalEl.querySelector('[data-bid-amount]');
			const bidQuantityEl = modalEl.querySelector('[data-bid-quantity]');
			const totalPayableEl = modalEl.querySelector('[data-total-payable]');
			const confirmBtn = modalEl.querySelector('[data-confirm-bid]');

			if (bidAmountEl) bidAmountEl.textContent = parseFloat(data.bid_amount).toFixed(2);
			if (bidQuantityEl) bidQuantityEl.textContent = data.bid_quantity;
			if (totalPayableEl) totalPayableEl.textContent = parseFloat(data.total_payable).toFixed(2);

			confirmBtn.dataset.token = data.confirmation_token;
			confirmBtn.dataset.userId = data.bidder_user_id;

			modalEl.classList.add('is-open');
			document.body.style.overflow = 'hidden';
		}

		/**
		 * Update confirmation modal with new bid data.
		 */
		updateConfirmationModal(data) {
			const confirmBtn = document.querySelector('[data-confirm-bid]');
			if (!confirmBtn) return;

			confirmBtn.dataset.token = data.confirmation_token;
			confirmBtn.dataset.userId = data.bidder_user_id;

			const bidAmountEl = document.querySelector('[data-bid-amount]');
			const totalPayableEl = document.querySelector('[data-total-payable]');
			if (bidAmountEl) bidAmountEl.textContent = parseFloat(data.new_max_bid).toFixed(2);
			if (totalPayableEl) totalPayableEl.textContent = parseFloat(data.total_payable).toFixed(2);
		}

		/**
		 * Confirm bid from modal.
		 */
		async confirmBidFromModal() {
			const confirmBtn = document.querySelector('[data-confirm-bid]');
			if (!confirmBtn) return;

			const token = confirmBtn.dataset.token;
			const userId = confirmBtn.dataset.userId;

			await this.confirmBid(token, userId);
		}

		/**
		 * Close modal.
		 */
		closeModal() {
			const modal = document.getElementById('ksf-auction-confirm-modal');
			if (modal) {
				modal.classList.remove('is-open');
			}
			document.body.style.overflow = '';
		}

		/**
		 * Bind modal control events.
		 */
		bindModalControls() {
			const modal = document.getElementById('ksf-auction-confirm-modal');
			if (!modal) return;

			modal.addEventListener('click', (e) => {
				if (e.target.closest('[data-confirm-bid]')) {
					e.preventDefault();
					this.confirmBidFromModal();
				}
				if (e.target.closest('[data-cancel-bid]') || e.target.closest('[data-close-modal]') || e.target === modal) {
					e.preventDefault();
					this.closeModal();
				}
			});

			modal.addEventListener('keydown', (e) => {
				if (e.key === 'Escape') {
					this.closeModal();
				}
				if (e.key === 'Enter' && modal.classList.contains('is-open')) {
					e.preventDefault();
					const confirmBtn = modal.querySelector('[data-confirm-bid]');
					if (confirmBtn) confirmBtn.click();
				}
			});
		}

		/**
		 * Create modal markup if it doesn't exist.
		 */
		createModal() {
			const modal = document.createElement('div');
			modal.id = 'ksf-auction-confirm-modal';
			modal.className = 'ksf-auction-modal';
			modal.innerHTML = `
				<div class="ksf-auction-modal__overlay"></div>
				<div class="ksf-auction-modal__content">
					<button class="ksf-auction-modal__close" data-close-modal aria-label="Close"></button>
					<div class="ksf-auction-modal__body">
						<h3 id="ksf-auction-confirm-title">Confirm Your Bid</h3>
						<div class="ksf-auction-modal__details">
							<p><strong>${this.config.textBidAmount}:</strong> <span data-bid-amount>0.00</span></p>
							<p><strong>${this.config.textBidQuantity}:</strong> <span data-bid-quantity>1</span></p>
							<p><strong>${this.config.textTotalPayable}:</strong> <span data-total-payable>0.00</span></p>
						</div>
						<div class="ksf-auction-modal__actions">
							<button type="button" class="ksf-auction-modal__btn ksf-auction-modal__btn--cancel" data-cancel-bid>${this.config.textCancel}</button>
							<button type="button" class="ksf-auction-modal__btn ksf-auction-modal__btn--confirm" data-confirm-bid data-token="" data-user-id="">${this.config.textConfirmBid}</button>
						</div>
					</div>
				</div>
			`;
			document.body.appendChild(modal);
			this.bindModalControls();
		}

		/**
		 * Show alert message.
		 */
		showAlert(message, type = 'info') {
			const alert = document.createElement('div');
			alert.className = `ksf-auction-alert ksf-auction-alert--${type}`;
			alert.textContent = message;
			document.body.appendChild(alert);

			setTimeout(() => {
				alert.classList.add('ksf-auction-alert--hide');
				setTimeout(() => alert.remove(), 300);
			}, 5000);
		}

		/**
		 * Show loading overlay.
		 */
		showLoading(show) {
			let loader = document.getElementById('ksf-auction-loading');
			if (show && !loader) {
				loader = document.createElement('div');
				loader.id = 'ksf-auction-loading';
				loader.className = 'ksf-auction-loading';
				loader.innerHTML = '<div class="ksf-auction-loading__spinner"></div>';
				document.body.appendChild(loader);
			} else if (!show && loader) {
				loader.remove();
			}
		}

		/**
		 * Dispatch custom event for bid events.
		 */
		dispatchBidEvent(eventType, data) {
			const event = new CustomEvent('ksfAuctionBidEvent', {
				detail: { eventType, data },
				bubbles: true,
			});
			document.dispatchEvent(event);
		}
	}

	// Initialize on DOM ready
	document.addEventListener('DOMContentLoaded', () => {
		const config = window.ksfAuctionConfig;
		if (config) {
			new AuctionBid(config);
		}
	});
})();
