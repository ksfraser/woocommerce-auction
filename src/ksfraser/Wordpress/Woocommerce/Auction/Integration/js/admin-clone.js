/**
 * WooCommerce Auction - Admin Clone Screen
 *
 * Handles the admin product cloning form for creating auction products
 * from existing WooCommerce products.
 *
 * @requirement FR-305
 * @babok FR-405
 */
(function () {
	'use strict';

	/**
	 * AuctionCloneAdmin class handles admin clone form interactions.
	 */
	class AuctionCloneAdmin {
		/**
		 * @param {object} config - Configuration object from wp_localize_script
		 * @param {string} config.ajaxUrl - admin-ajax.php URL
		 * @param {string} config.nonce - Nonce for AJAX security
		 */
		constructor(config) {
			this.config = config;
			this.init();
		}

		init() {
			this.bindFormSubmit();
			this.bindStockTypeChange();
		}

		/**
		 * Bind form submission.
		 */
		bindFormSubmit() {
			const form = document.getElementById('ksf-auction-clone-form');
			if (!form) return;

			form.addEventListener('submit', (e) => {
				e.preventDefault();
				this.handleCloneSubmit(form);
			});
		}

		/**
		 * Bind stock type change to show/hide hold quantity.
		 */
		bindStockTypeChange() {
			const stockTypeSelect = document.getElementById('stock_type');
			const holdQuantityGroup = document.getElementById('ksf-auction-hold-quantity-group');

			if (!stockTypeSelect || !holdQuantityGroup) return;

			stockTypeSelect.addEventListener('change', () => {
				if (stockTypeSelect.value === 'regular') {
					holdQuantityGroup.style.display = 'block';
				} else {
					holdQuantityGroup.style.display = 'none';
				}
			});

			// Trigger on load to set initial state
			stockTypeSelect.dispatchEvent(new Event('change'));
		}

		/**
		 * Handle clone form submission.
		 */
		async handleCloneSubmit(form) {
			const submitBtn = form.querySelector('button[type="submit"]');
			const originalBtnText = submitBtn.textContent;

			this.showLoading(submitBtn, true);

			try {
				const formData = new FormData(form);
				const response = await fetch(this.config.ajaxUrl, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded',
					},
					body: new URLSearchParams({
						action: 'ksf_wcact_clone_product',
						source_product_id: formData.get('source_product_id'),
						auction_start: formData.get('auction_start'),
						auction_end: formData.get('auction_end'),
						auction_start_price: formData.get('auction_start_price'),
						auction_reserve_price: formData.get('auction_reserve_price') || '',
						stock_type: formData.get('stock_type'),
						hold_quantity: formData.get('hold_quantity') || 0,
						security: this.config.nonce,
					}),
				});

				const data = await response.json();

				if (!response.ok || !data.success) {
					throw new Error(data.data && data.data.message ? data.data.message : 'Clone failed.');
				}

				this.showAlert(data.data.message || 'Auction product cloned successfully.', 'success');

				// Redirect to the cloned product edit page if product ID returned
				if (data.data && data.data.new_product_id) {
					setTimeout(() => {
						window.location.href = `post.php?post=${data.data.new_product_id}&action=edit`;
					}, 1500);
				} else {
					form.reset();
				}
			} catch (error) {
				this.showAlert(error.message || 'Failed to clone auction product.', 'error');
			} finally {
				this.showLoading(submitBtn, false);
			}
		}

		/**
		 * Show alert message.
		 */
		showAlert(message, type = 'info') {
			const existing = document.querySelector('.ksf-auction-clone-alert');
			if (existing) existing.remove();

			const alert = document.createElement('div');
			alert.className = `ksf-auction-clone-alert ksf-auction-clone-alert--${type}`;
			alert.textContent = message;
			form.parentElement.insertBefore(alert, form);

			setTimeout(() => {
				alert.classList.add('ksf-auction-clone-alert--hide');
				setTimeout(() => alert.remove(), 300);
			}, 5000);
		}

		/**
		 * Show loading state on button.
		 */
		showLoading(button, show) {
			if (show) {
				button.disabled = true;
				button.dataset.originalText = button.textContent;
				button.textContent = this.config.textCloning || 'Cloning...';
				button.classList.add('ksf-auction-clone--loading');
			} else {
				button.disabled = false;
				button.textContent = button.dataset.originalText || button.textContent;
				button.classList.remove('ksf-auction-clone--loading');
			}
		}
	}

	// Initialize on DOM ready
	document.addEventListener('DOMContentLoaded', () => {
		const config = window.ksfAuctionCloneConfig;
		if (config && document.getElementById('ksf-auction-clone-form')) {
			new AuctionCloneAdmin(config);
		}
	});
})();
