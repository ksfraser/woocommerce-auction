/**
 * WooCommerce Auction - Check-in Scanner
 *
 * Provides QR code scanning and check-in URL functionality for auction tickets.
 * Supports both QR code scanning via camera and manual URL entry.
 *
 * @requirement FR-404
 * @babok FR-404
 */
(function () {
	'use strict';

	/**
	 * CheckInScanner class handles QR code scanning and check-in URL submission.
	 */
	class CheckInScanner {
		/**
		 * @param {object} config - Configuration object from wp_localize_script
		 * @param {string} config.ajaxUrl - admin-ajax.php URL
		 * @param {string} config.nonce - Nonce for AJAX security
		 * @param {string} textDomain - Translation domain
		 */
		constructor(config) {
			this.config = config;
			this.scanner = null;
			this.isScanning = false;

			this.init();
		}

		init() {
			this.bindScanButton();
			this.bindManualEntry();
		}

		/**
		 * Bind scan button click.
		 */
		bindScanButton() {
			const scanBtn = document.getElementById('ksf-auction-scan-btn');
			if (!scanBtn) return;

			scanBtn.addEventListener('click', () => {
				this.startScanner();
			});
		}

		/**
		 * Bind manual entry form.
		 */
		bindManualEntry() {
			const form = document.getElementById('ksf-auction-checkin-form');
			if (!form) return;

			form.addEventListener('submit', (e) => {
				e.preventDefault();
				const tokenInput = form.querySelector('[name="confirmation_token"]');
				const ticketIdInput = form.querySelector('[name="ticket_id"]');
				const userIdInput = form.querySelector('[name="user_id"]');

				if (!tokenInput || !ticketIdInput || !userIdInput) {
					this.showAlert('Missing required fields.', 'error');
					return;
				}

				const token = tokenInput.value.trim();
				const ticketId = parseInt(ticketIdInput.value, 10) || 0;
				const userId = parseInt(userIdInput.value, 10) || 0;

				if (!token || !ticketId || !userId) {
					this.showAlert('Please fill in all fields.', 'error');
					return;
				}

				this.checkInTicket(ticketId, token, userId);
			});
		}

		/**
		 * Start QR code scanner.
		 */
		async startScanner() {
			if (this.isScanning) return;

			try {
				const stream = await navigator.mediaDevices.getUserMedia({
					video: { facingMode: 'environment' },
				});

				this.isScanning = true;
				this.showScannerUI(true);

				const video = document.createElement('video');
				video.srcObject = stream;
				video.setAttribute('playsinline', true);
				video.style.display = 'none';
				document.body.appendChild(video);

				await video.play();

				const canvas = document.createElement('canvas');
				const ctx = canvas.getContext('2d');

				const scanFrame = () => {
					if (!this.isScanning) {
						video.srcObject.getTracks().forEach((track) => track.stop());
						video.srcObject = null;
						video.remove();
						canvas.remove();
						this.showScannerUI(false);
						return;
					}

					if (video.readyState === video.HAVE_ENOUGH_DATA) {
						canvas.height = video.videoHeight;
						canvas.width = video.videoWidth;
						ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
						const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
						const code = this.decodeQRCode(imageData);

						if (code) {
							this.isScanning = false;
							video.srcObject.getTracks().forEach((track) => track.stop());
							video.srcObject = null;
							video.remove();
							canvas.remove();
							this.showScannerUI(false);
							this.processQRCode(code);
							return;
						}
					}

					requestAnimationFrame(scanFrame);
				};

				scanFrame();
			} catch (err) {
				this.showAlert('Unable to access camera. Please enter the code manually.', 'error');
				console.error('Camera error:', err);
			}
		}

		/**
		 * Decode QR code from image data.
		 * Note: This is a basic placeholder. In production, use a library like
		 * jsQR or ZXing for reliable QR decoding.
		 */
		decodeQRCode(imageData) {
			// Basic QR code decoding requires a library like jsQR.
			// For now, we return null and rely on manual entry or
			// integration with a QR scanning library.
			// TODO: Integrate jsQR library for actual QR decoding
			return null;
		}

		/**
		 * Show/hide scanner UI.
		 */
		showScannerUI(show) {
			const overlay = document.getElementById('ksf-auction-scan-overlay');
			if (!overlay) return;

			if (show) {
				overlay.classList.add('is-open');
				document.body.style.overflow = 'hidden';
			} else {
				overlay.classList.remove('is-open');
				document.body.style.overflow = '';
			}
		}

		/**
		 * Process scanned QR code data.
		 */
		async processQRCode(code) {
			// Parse ticket data from QR code
			const ticketData = this.parseQRData(code);
			if (!ticketData) {
				this.showAlert('Invalid QR code format.', 'error');
				return;
			}

			this.checkInTicket(ticketId, token, userId);
		}

		/**
		 * Parse QR code data into ticket info.
		 * Expected format: ticket_id|event_id|token
		 */
		parseQRCode(code) {
			if (!code || typeof code !== 'string') return null;

			const parts = code.split('|');
			if (parts.length < 2) return null;

			const ticketId = parseInt(parts[0], 10);
			const eventId = parts[1];
			const token = parts[2] || null;

			if (!ticketId) return null;

			return {
				ticketId,
				eventId,
				token: token || null,
			};
		}

		/**
		 * Submit check-in via AJAX.
		 */
		async checkInTicket(ticketId, token, userId) {
			this.showLoading(true);

			try {
				const response = await fetch(this.config.ajaxUrl, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded',
					},
					body: new URLSearchParams({
						action: 'ksf_wcact_checkin_ticket',
						ticket_id: ticketId,
						confirmation_token: token,
						bidder_user_id: userId,
						security: this.config.nonce,
					}),
				});

				const data = await response.json();

				if (!response.ok || !data.success) {
					throw new Error(data.data && data.data.message ? data.data.message : 'Check-in failed.');
				}

				this.showSuccess(data.data);
			} catch (error) {
				this.showAlert(error.message || 'Check-in failed.', 'error');
			} finally {
				this.showLoading(false);
			}
		}

		/**
		 * Show check-in success message.
		 */
		showSuccess(data) {
			const modal = document.createElement('div');
			modal.className = 'ksf-auction-checkin-success';
			modal.innerHTML = `
				<div class="ksf-auction-checkin__icon">✓</div>
				<h3>${this.config.textCheckInSuccess}</h3>
				<p><strong>${this.config.textTicketId}:</strong> #${data.ticket_id}</td>
				<p><strong>${this.config.textBidAmount}:</strong> $${parseFloat(data.bid_amount).toFixed(2)}</p>
				<p><strong>${this.config.textBidQuantity}:</strong> ${data.bid_quantity}</p>
				<p><strong>${this.config.textTotalPayable}:</strong> $${parseFloat(data.total_payable).toFixed(2)}</p>
				<button class="ksf-auction-checkin__close" data-close-checkin>${this.config.textClose}</button>
			`;
			document.body.appendChild(modal);

			setTimeout(() => {
				modal.classList.add('ksf-auction-checkin--show');
			}, 10);

			modal.addEventListener('click', (e) => {
				if (e.target.closest('[data-close-checkin]') || e.target === modal) {
					modal.classList.remove('ksf-auction-checkin--show');
					setTimeout(() => modal.remove(), 300);
				}
			});
		}

		/**
		 * Show alert message.
		 */
		showAlert(message, type = 'error') {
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
			let loader = document.getElementById('ksf-auction-checkin-loading');
			if (show && !loader) {
				loader = document.createElement('div');
				loader.id = 'ksf-auction-checkin-loading';
				loader.className = 'ksf-auction-loading';
				loader.innerHTML = '<div class="ksf-auction-loading__spinner"></div>';
				document.body.appendChild(loader);
			} else if (!show && loader) {
				loader.remove();
			}
		}
	}

	/**
	 * Initialize check-in scanner on DOM ready.
	 */
	document.addEventListener('DOMContentLoaded', () => {
		const config = window.ksfAuctionCheckInConfig;
		if (config && document.getElementById('ksf-auction-checkin-form')) {
			new CheckInScanner(config);
		}
	});
})();
