/**
 * Quote Generator - Frontend JavaScript
 *
 * Handles AJAX quote fetching and DOM updates.
 *
 * @package QuoteGenerator
 * @since 1.0.0
 */

(function($) {
	'use strict';

	/**
	 * Quote Generator Handler
	 */
	const QuoteGenerator = {
		/**
		 * Initialize
		 */
		init: function() {
			this.cacheElements();
			this.bindEvents();
		},

		/**
		 * Cache DOM elements
		 */
		cacheElements: function() {
			this.$container = $('.qg-container');
			this.$button = this.$container.find('.qg-button');
			this.$quoteText = this.$container.find('.qg-quote-text');
			this.$quoteAuthor = this.$container.find('.qg-quote-author');
			this.$loading = this.$container.find('.qg-loading');
		},

		/**
		 * Bind event handlers
		 */
		bindEvents: function() {
			this.$button.on('click', this.fetchNewQuote.bind(this));
		},

		/**
		 * Fetch new quote via AJAX
		 */
		fetchNewQuote: function(e) {
			e.preventDefault();

			// Disable button and show loading state.
			this.$button.prop('disabled', true);
			this.$loading.fadeIn(200);
			this.$container.addClass('qg-loading-state');

			// Make AJAX request.
			$.ajax({
				url: qgData.ajaxUrl,
				type: 'POST',
				data: {
					action: 'qg_fetch_quote',
					nonce: qgData.nonce
				},
				success: this.handleSuccess.bind(this),
				error: this.handleError.bind(this),
				complete: this.handleComplete.bind(this)
			});
		},

		/**
		 * Handle successful response
		 *
		 * @param {Object} response AJAX response
		 */
		handleSuccess: function(response) {
			if (response.success && response.data) {
				// Fade out current quote.
				this.$quoteText.fadeOut(200, function() {
					$(this).text(response.data.quote).fadeIn(200);
				});

				this.$quoteAuthor.fadeOut(200, function() {
					$(this).text('— ' + response.data.author).fadeIn(200);
				});
			} else {
				this.showError(response.data ? response.data.message : qgData.strings.error);
			}
		},

		/**
		 * Handle AJAX error
		 *
		 * @param {Object} jqXHR jQuery XHR object
		 * @param {string} textStatus Status text
		 * @param {string} errorThrown Error message
		 */
		handleError: function(jqXHR, textStatus, errorThrown) {
			console.error('Quote Generator Error:', textStatus, errorThrown);
			this.showError(qgData.strings.error);
		},

		/**
		 * Handle request completion (success or error)
		 */
		handleComplete: function() {
			// Re-enable button and hide loading.
			this.$button.prop('disabled', false);
			this.$loading.fadeOut(200);
			this.$container.removeClass('qg-loading-state');
		},

		/**
		 * Show error message
		 *
		 * @param {string} message Error message
		 */
		showError: function(message) {
			// Temporarily show error in quote area.
			const $errorDiv = $('<div class="qg-error-message"></div>').text(message);
			this.$container.prepend($errorDiv);

			// Remove after 5 seconds.
			setTimeout(function() {
				$errorDiv.fadeOut(300, function() {
					$(this).remove();
				});
			}, 5000);
		}
	};

	/**
	 * Initialize on document ready
	 */
	$(document).ready(function() {
		if ($('.qg-container').length) {
			QuoteGenerator.init();
		}
	});

})(jQuery);
