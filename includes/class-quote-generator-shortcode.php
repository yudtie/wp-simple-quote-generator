<?php
/**
 * Shortcode functionality
 *
 * @package QuoteGenerator
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Quote_Generator_Shortcode Class
 *
 * Handles shortcode registration and rendering.
 *
 * @since 1.0.0
 */
class Quote_Generator_Shortcode {

	/**
	 * Constructor
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_shortcode( 'quote_generator', array( $this, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue frontend assets
	 *
	 * @since 1.0.0
	 */
	public function enqueue_assets() {
		// Only enqueue if shortcode is used on the page.
		global $post;
		if ( ! is_a( $post, 'WP_Post' ) || ! has_shortcode( $post->post_content, 'quote_generator' ) ) {
			return;
		}

		// Enqueue CSS.
		wp_enqueue_style(
			'quote-generator',
			QG_PLUGIN_URL . 'assets/css/quote-generator.css',
			array(),
			QG_VERSION
		);

		// Enqueue JavaScript.
		wp_enqueue_script(
			'quote-generator',
			QG_PLUGIN_URL . 'assets/js/quote-generator.js',
			array( 'jquery' ),
			QG_VERSION,
			true
		);

		// Pass data to JavaScript.
		wp_localize_script(
			'quote-generator',
			'qgData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'qg_fetch_quote_nonce' ),
				'strings' => array(
					'loading' => __( 'Loading...', 'quote-generator' ),
					'error'   => __( 'Failed to load quote. Please try again.', 'quote-generator' ),
				),
			)
		);

		// Add inline CSS for customization.
		$this->add_inline_styles();
	}

	/**
	 * Add inline CSS based on settings
	 *
	 * @since 1.0.0
	 */
	private function add_inline_styles() {
		$quote_color       = Quote_Generator_Admin::get_setting( 'quote_color', '#333333' );
		$author_color      = Quote_Generator_Admin::get_setting( 'author_color', '#666666' );
		$button_bg_color   = Quote_Generator_Admin::get_setting( 'button_bg_color', '#0073aa' );
		$button_text_color = Quote_Generator_Admin::get_setting( 'button_text_color', '#ffffff' );

		$custom_css = "
			.qg-quote-text {
				color: {$quote_color};
			}
			.qg-quote-author {
				color: {$author_color};
			}
			.qg-button {
				background-color: {$button_bg_color};
				color: {$button_text_color};
			}
			.qg-button:hover {
				background-color: {$button_bg_color};
				opacity: 0.9;
			}
		";

		wp_add_inline_style( 'quote-generator', $custom_css );
	}

	/**
	 * Render the shortcode
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Shortcode output.
	 */
	public function render_shortcode( $atts ) {
		// Parse attributes (for future extensibility).
		$atts = shortcode_atts(
			array(
				// No attributes for now, but ready for future expansion.
			),
			$atts,
			'quote_generator'
		);

		// Get initial quote (always returns a quote, uses fallback on error).
		$quote_generator = quote_generator();
		$initial_quote   = $quote_generator->fetch_quote_from_api();

		// Get button text from settings.
		$button_text = Quote_Generator_Admin::get_setting(
			'button_text',
			__( 'Get New Quote', 'quote-generator' )
		);

		// Build output.
		ob_start();
		?>
		<div class="qg-container">
			<div class="qg-quote-wrapper">
				<div class="qg-quote-mark">"</div>
				<p class="qg-quote-text"><?php echo esc_html( $initial_quote['quote'] ); ?></p>
				<p class="qg-quote-author">— <?php echo esc_html( $initial_quote['author'] ); ?></p>
			</div>
			<button class="qg-button" type="button">
				<?php echo esc_html( $button_text ); ?>
			</button>
			<div class="qg-loading" style="display: none;">
				<?php esc_html_e( 'Loading...', 'quote-generator' ); ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
