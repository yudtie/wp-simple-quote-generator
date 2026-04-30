<?php
/**
 * Plugin Name: Simple Quote Generator
 * Plugin URI: https://github.com/yourusername/quote-generator
 * Description: Display random quotes from an external API with AJAX-powered quote generation. Use [quote_generator] shortcode to display.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: quote-generator
 * Domain Path: /languages
 *
 * @package QuoteGenerator
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Quote Generator Class
 *
 * @since 1.0.0
 */
final class Quote_Generator {

	/**
	 * Plugin version
	 *
	 * @var string
	 */
	const VERSION = '1.0.0';

	/**
	 * The single instance of the class
	 *
	 * @var Quote_Generator
	 */
	private static $instance = null;

	/**
	 * Main Quote_Generator Instance
	 *
	 * Ensures only one instance of Quote_Generator is loaded or can be loaded.
	 *
	 * @since 1.0.0
	 * @static
	 * @return Quote_Generator - Main instance.
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Quote_Generator Constructor.
	 */
	private function __construct() {
		$this->define_constants();
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Define plugin constants
	 *
	 * @since 1.0.0
	 */
	private function define_constants() {
		define( 'QG_VERSION', self::VERSION );
		define( 'QG_PLUGIN_FILE', __FILE__ );
		define( 'QG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
		define( 'QG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
		define( 'QG_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
	}

	/**
	 * Include required files
	 *
	 * @since 1.0.0
	 */
	private function includes() {
		// Admin functionality.
		require_once QG_PLUGIN_DIR . 'includes/class-quote-generator-admin.php';

		// Shortcode functionality.
		require_once QG_PLUGIN_DIR . 'includes/class-quote-generator-shortcode.php';
	}

	/**
	 * Initialize hooks
	 *
	 * @since 1.0.0
	 */
	private function init_hooks() {
		// Initialize admin.
		add_action( 'plugins_loaded', array( $this, 'init_admin' ) );

		// Initialize shortcode.
		add_action( 'plugins_loaded', array( $this, 'init_shortcode' ) );

		// Register AJAX handlers.
		add_action( 'wp_ajax_qg_fetch_quote', array( $this, 'ajax_fetch_quote' ) );
		add_action( 'wp_ajax_nopriv_qg_fetch_quote', array( $this, 'ajax_fetch_quote' ) );
	}

	/**
	 * Initialize admin functionality
	 *
	 * @since 1.0.0
	 */
	public function init_admin() {
		if ( is_admin() ) {
			new Quote_Generator_Admin();
		}
	}

	/**
	 * Initialize shortcode functionality
	 *
	 * @since 1.0.0
	 */
	public function init_shortcode() {
		new Quote_Generator_Shortcode();
	}

	/**
	 * AJAX handler to fetch a new quote from the API
	 *
	 * @since 1.0.0
	 */
	public function ajax_fetch_quote() {
		// Verify nonce for security.
		check_ajax_referer( 'qg_fetch_quote_nonce', 'nonce' );

		// Fetch quote from API (always returns a quote, uses fallback on error).
		$quote_data = $this->fetch_quote_from_api();

		// Always return success since we have fallback quotes.
		wp_send_json_success( $quote_data );
	}

	/**
	 * Fetch quote from quotable.io API
	 *
	 * @since 1.0.0
	 * @return array Quote data (never returns WP_Error, uses fallback on failure).
	 */
	public function fetch_quote_from_api() {
		$api_url = 'https://api.quotable.io/random';

		// Configure request arguments.
		$args = array(
			'timeout'     => 15,
			'httpversion' => '1.1',
			'user-agent'  => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . get_bloginfo( 'url' ),
			'headers'     => array(
				'Accept' => 'application/json',
			),
		);

		// SSL verification handling.
		// Always verify SSL on production for security.
		// Only disable for local development environments.
		if ( $this->is_local_environment() ) {
			$args['sslverify'] = false;
		} else {
			// Production: Use WordPress's certificate bundle.
			$args['sslverify'] = true;

			// Try to use WordPress's included CA bundle if available.
			if ( file_exists( ABSPATH . WPINC . '/certificates/ca-bundle.crt' ) ) {
				$args['sslcertificates'] = ABSPATH . WPINC . '/certificates/ca-bundle.crt';
			}
		}

		$response = wp_remote_get( $api_url, $args );

		// Check for errors.
		if ( is_wp_error( $response ) ) {
			// Log the actual error for debugging.
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Quote Generator API Error: ' . $response->get_error_message() );
			}

			// Return fallback quote instead of error.
			return $this->get_fallback_quote();
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $response_code ) {
			// Log response details for debugging.
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Quote Generator API Response Code: ' . $response_code );
				error_log( 'Quote Generator API Response Body: ' . wp_remote_retrieve_body( $response ) );
			}

			// Return fallback quote instead of error.
			return $this->get_fallback_quote();
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		// Debug the response data.
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'Quote Generator API Response: ' . print_r( $data, true ) );
		}

		if ( empty( $data['content'] ) ) {
			// Return fallback quote instead of error.
			return $this->get_fallback_quote();
		}

		return array(
			'quote'  => sanitize_text_field( $data['content'] ),
			'author' => isset( $data['author'] ) ? sanitize_text_field( $data['author'] ) : __( 'Unknown', 'quote-generator' ),
		);
	}

	/**
	 * Get a random fallback quote when API is unavailable
	 *
	 * @since 1.0.0
	 * @return array Quote data.
	 */
	private function get_fallback_quote() {
		$fallback_quotes = array(
			array(
				'quote'  => 'The only way to do great work is to love what you do.',
				'author' => 'Steve Jobs',
			),
			array(
				'quote'  => 'Innovation distinguishes between a leader and a follower.',
				'author' => 'Steve Jobs',
			),
			array(
				'quote'  => 'Life is what happens when you\'re busy making other plans.',
				'author' => 'John Lennon',
			),
			array(
				'quote'  => 'The future belongs to those who believe in the beauty of their dreams.',
				'author' => 'Eleanor Roosevelt',
			),
			array(
				'quote'  => 'It is during our darkest moments that we must focus to see the light.',
				'author' => 'Aristotle',
			),
			array(
				'quote'  => 'The way to get started is to quit talking and begin doing.',
				'author' => 'Walt Disney',
			),
			array(
				'quote'  => 'Don\'t let yesterday take up too much of today.',
				'author' => 'Will Rogers',
			),
			array(
				'quote'  => 'You learn more from failure than from success. Don\'t let it stop you. Failure builds character.',
				'author' => 'Unknown',
			),
			array(
				'quote'  => 'It\'s not whether you get knocked down, it\'s whether you get up.',
				'author' => 'Vince Lombardi',
			),
			array(
				'quote'  => 'If you are working on something that you really care about, you don\'t have to be pushed. The vision pulls you.',
				'author' => 'Steve Jobs',
			),
			array(
				'quote'  => 'People who are crazy enough to think they can change the world, are the ones who do.',
				'author' => 'Rob Siltanen',
			),
			array(
				'quote'  => 'Failure will never overtake me if my determination to succeed is strong enough.',
				'author' => 'Og Mandino',
			),
			array(
				'quote'  => 'We may encounter many defeats but we must not be defeated.',
				'author' => 'Maya Angelou',
			),
			array(
				'quote'  => 'Knowing is not enough; we must apply. Wishing is not enough; we must do.',
				'author' => 'Johann Wolfgang Von Goethe',
			),
			array(
				'quote'  => 'Imagine your life is perfect in every respect; what would it look like?',
				'author' => 'Brian Tracy',
			),
			array(
				'quote'  => 'We generate fears while we sit. We overcome them by action.',
				'author' => 'Dr. Henry Link',
			),
			array(
				'quote'  => 'Whether you think you can or think you can\'t, you\'re right.',
				'author' => 'Henry Ford',
			),
			array(
				'quote'  => 'The man who has confidence in himself gains the confidence of others.',
				'author' => 'Hasidic Proverb',
			),
			array(
				'quote'  => 'The only limit to our realization of tomorrow will be our doubts of today.',
				'author' => 'Franklin D. Roosevelt',
			),
			array(
				'quote'  => 'Creativity is intelligence having fun.',
				'author' => 'Albert Einstein',
			),
		);

		// Get random quote from fallback collection.
		$random_index = array_rand( $fallback_quotes );
		return $fallback_quotes[ $random_index ];
	}

	/**
	 * Check if running in a local development environment
	 *
	 * @since 1.0.0
	 * @return bool True if local environment.
	 */
	private function is_local_environment() {
		// Check for common local development indicators.
		$is_local = false;

		// Check if WP_DEBUG is enabled (common in local dev).
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$is_local = true;
		}

		// Check for local domains.
		$host = isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : '';
		$local_hosts = array(
			'.local',
			'localhost',
			'127.0.0.1',
			'::1',
			'.test',
			'.dev',
		);

		foreach ( $local_hosts as $local_host ) {
			if ( strpos( $host, $local_host ) !== false ) {
				$is_local = true;
				break;
			}
		}

		// Check for common local environment constants.
		if ( defined( 'WP_LOCAL_DEV' ) && WP_LOCAL_DEV ) {
			$is_local = true;
		}

		return $is_local;
	}
}

/**
 * Returns the main instance of Quote_Generator
 *
 * @since 1.0.0
 * @return Quote_Generator
 */
function quote_generator() {
	return Quote_Generator::instance();
}

// Initialize the plugin.
quote_generator();
