<?php
/**
 * Admin functionality
 *
 * @package QuoteGenerator
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Quote_Generator_Admin Class
 *
 * Handles all admin-related functionality including settings page.
 *
 * @since 1.0.0
 */
class Quote_Generator_Admin {

	/**
	 * Settings option name
	 *
	 * @var string
	 */
	const OPTION_NAME = 'qg_settings';

	/**
	 * Constructor
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Add admin menu page
	 *
	 * @since 1.0.0
	 */
	public function add_admin_menu() {
		add_options_page(
			__( 'Quote Generator Settings', 'quote-generator' ),
			__( 'Quote Generator', 'quote-generator' ),
			'manage_options',
			'quote-generator',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register plugin settings
	 *
	 * @since 1.0.0
	 */
	public function register_settings() {
		register_setting(
			'qg_settings_group',
			self::OPTION_NAME,
			array( $this, 'sanitize_settings' )
		);

		// Styling Section.
		add_settings_section(
			'qg_styling_section',
			__( 'Appearance Settings', 'quote-generator' ),
			array( $this, 'render_styling_section' ),
			'quote-generator'
		);

		// Quote text color.
		add_settings_field(
			'quote_color',
			__( 'Quote Text Color', 'quote-generator' ),
			array( $this, 'render_color_field' ),
			'quote-generator',
			'qg_styling_section',
			array(
				'id'          => 'quote_color',
				'default'     => '#333333',
				'description' => __( 'Color for the quote text.', 'quote-generator' ),
			)
		);

		// Author text color.
		add_settings_field(
			'author_color',
			__( 'Author Text Color', 'quote-generator' ),
			array( $this, 'render_color_field' ),
			'quote-generator',
			'qg_styling_section',
			array(
				'id'          => 'author_color',
				'default'     => '#666666',
				'description' => __( 'Color for the author name.', 'quote-generator' ),
			)
		);

		// Button text.
		add_settings_field(
			'button_text',
			__( 'Button Text', 'quote-generator' ),
			array( $this, 'render_text_field' ),
			'quote-generator',
			'qg_styling_section',
			array(
				'id'          => 'button_text',
				'default'     => __( 'Get New Quote', 'quote-generator' ),
				'description' => __( 'Text displayed on the generate button.', 'quote-generator' ),
			)
		);

		// Button background color.
		add_settings_field(
			'button_bg_color',
			__( 'Button Background Color', 'quote-generator' ),
			array( $this, 'render_color_field' ),
			'quote-generator',
			'qg_styling_section',
			array(
				'id'          => 'button_bg_color',
				'default'     => '#0073aa',
				'description' => __( 'Background color for the button.', 'quote-generator' ),
			)
		);

		// Button text color.
		add_settings_field(
			'button_text_color',
			__( 'Button Text Color', 'quote-generator' ),
			array( $this, 'render_color_field' ),
			'quote-generator',
			'qg_styling_section',
			array(
				'id'          => 'button_text_color',
				'default'     => '#ffffff',
				'description' => __( 'Text color for the button.', 'quote-generator' ),
			)
		);
	}

	/**
	 * Render settings page
	 *
	 * @since 1.0.0
	 */
	public function render_settings_page() {
		// Check user capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'quote-generator' ) );
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<div class="qg-admin-info" style="background: #fff; border-left: 4px solid #0073aa; padding: 15px; margin: 20px 0; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
				<h2 style="margin-top: 0;"><?php esc_html_e( 'How to Use', 'quote-generator' ); ?></h2>
				<p><?php esc_html_e( 'Display the quote generator anywhere on your site using the shortcode:', 'quote-generator' ); ?></p>
				<p><code style="background: #f0f0f0; padding: 5px 10px; font-size: 14px;">[quote_generator]</code></p>
				<p><?php esc_html_e( 'Customize the appearance below to match your site\'s design.', 'quote-generator' ); ?></p>
			</div>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'qg_settings_group' );
				do_settings_sections( 'quote-generator' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render styling section description
	 *
	 * @since 1.0.0
	 */
	public function render_styling_section() {
		echo '<p>' . esc_html__( 'Customize the appearance of the quote generator to match your site design.', 'quote-generator' ) . '</p>';
	}

	/**
	 * Render color field
	 *
	 * @since 1.0.0
	 * @param array $args Field arguments.
	 */
	public function render_color_field( $args ) {
		$settings = get_option( self::OPTION_NAME, array() );
		$value    = isset( $settings[ $args['id'] ] ) ? $settings[ $args['id'] ] : $args['default'];
		?>
		<input
			type="color"
			id="<?php echo esc_attr( $args['id'] ); ?>"
			name="<?php echo esc_attr( self::OPTION_NAME . '[' . $args['id'] . ']' ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
			class="qg-color-field"
		/>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render text field
	 *
	 * @since 1.0.0
	 * @param array $args Field arguments.
	 */
	public function render_text_field( $args ) {
		$settings = get_option( self::OPTION_NAME, array() );
		$value    = isset( $settings[ $args['id'] ] ) ? $settings[ $args['id'] ] : $args['default'];
		?>
		<input
			type="text"
			id="<?php echo esc_attr( $args['id'] ); ?>"
			name="<?php echo esc_attr( self::OPTION_NAME . '[' . $args['id'] . ']' ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
			class="regular-text"
		/>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Sanitize settings
	 *
	 * @since 1.0.0
	 * @param array $input Raw input data.
	 * @return array Sanitized data.
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Sanitize color fields.
		$color_fields = array( 'quote_color', 'author_color', 'button_bg_color', 'button_text_color' );
		foreach ( $color_fields as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$sanitized[ $field ] = sanitize_hex_color( $input[ $field ] );
			}
		}

		// Sanitize button text.
		if ( isset( $input['button_text'] ) ) {
			$sanitized['button_text'] = sanitize_text_field( $input['button_text'] );
		}

		return $sanitized;
	}

	/**
	 * Get a setting value
	 *
	 * @since 1.0.0
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value.
	 * @return mixed Setting value or default.
	 */
	public static function get_setting( $key, $default = '' ) {
		$settings = get_option( self::OPTION_NAME, array() );
		return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
	}
}
