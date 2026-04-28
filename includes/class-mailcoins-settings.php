<?php
/**
 * Plugin settings screen using the Settings API.
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MailCoins_Settings {

	const OPTION_GROUP = 'mailcoins_settings';
	const OPTION_NAME  = 'mailcoins_options';
	const PAGE_SLUG    = 'mailcoins';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'mailcoins_mail_in_recipient', array( $this, 'filter_recipient' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MAILCOINS_FILE ), array( $this, 'plugin_action_links' ) );
	}

	/**
	 * Get a single option value with default fallback.
	 *
	 * @param string $key     Option key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public static function get( $key, $default = '' ) {
		$options = get_option( self::OPTION_NAME, array() );
		if ( is_array( $options ) && isset( $options[ $key ] ) && '' !== $options[ $key ] ) {
			return $options[ $key ];
		}
		return $default;
	}

	/**
	 * Default option values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'recipient_email'  => get_option( 'admin_email' ),
			'business_name'    => get_bloginfo( 'name' ),
			'tracking_pattern' => '',
			'qr_endpoint'      => 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&data={code}',
		);
	}

	/**
	 * Replace the mail-in recipient with the configured address.
	 *
	 * @param string $recipient Default recipient.
	 * @return string
	 */
	public function filter_recipient( $recipient ) {
		$configured = self::get( 'recipient_email' );
		if ( $configured && is_email( $configured ) ) {
			return $configured;
		}
		return $recipient;
	}

	/**
	 * Add a top-level admin menu for MailCoins.
	 */
	public function register_menu() {
		add_menu_page(
			__( 'MailCoins', 'mailcoins' ),
			__( 'MailCoins', 'mailcoins' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' ),
			'dashicons-money-alt',
			58
		);
	}

	/**
	 * Register settings, sections, and fields.
	 */
	public function register_settings() {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);

		add_settings_section(
			'mailcoins_general',
			__( 'General', 'mailcoins' ),
			'__return_false',
			self::PAGE_SLUG
		);

		$fields = array(
			'business_name'    => array(
				'label' => __( 'Business name', 'mailcoins' ),
				'desc'  => __( 'Used in email subjects and JSON-LD output.', 'mailcoins' ),
				'type'  => 'text',
			),
			'recipient_email'  => array(
				'label' => __( 'Mail-in notification email', 'mailcoins' ),
				'desc'  => __( 'Where mail-in submissions are sent. Defaults to the site admin email.', 'mailcoins' ),
				'type'  => 'email',
			),
			'tracking_pattern' => array(
				'label' => __( 'Tracking URL pattern', 'mailcoins' ),
				'desc'  => __( 'Use {code} as the placeholder for the tracking ID. Leave blank to use the on-site tracking page.', 'mailcoins' ),
				'type'  => 'text',
			),
			'qr_endpoint'      => array(
				'label' => __( 'QR code image endpoint', 'mailcoins' ),
				'desc'  => __( 'Image URL with a {code} placeholder. The default uses qrserver.com.', 'mailcoins' ),
				'type'  => 'text',
			),
		);

		foreach ( $fields as $key => $field ) {
			add_settings_field(
				$key,
				$field['label'],
				array( $this, 'render_field' ),
				self::PAGE_SLUG,
				'mailcoins_general',
				array_merge( $field, array( 'key' => $key ) )
			);
		}
	}

	/**
	 * Sanitize submitted options.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public function sanitize( $input ) {
		$clean = self::defaults();
		if ( ! is_array( $input ) ) {
			return $clean;
		}
		if ( isset( $input['business_name'] ) ) {
			$clean['business_name'] = sanitize_text_field( $input['business_name'] );
		}
		if ( isset( $input['recipient_email'] ) ) {
			$email = sanitize_email( $input['recipient_email'] );
			if ( $email && is_email( $email ) ) {
				$clean['recipient_email'] = $email;
			}
		}
		if ( isset( $input['tracking_pattern'] ) ) {
			$clean['tracking_pattern'] = esc_url_raw( trim( $input['tracking_pattern'] ) );
		}
		if ( isset( $input['qr_endpoint'] ) ) {
			$clean['qr_endpoint'] = esc_url_raw( trim( $input['qr_endpoint'] ) );
		}
		return $clean;
	}

	/**
	 * Render an individual settings field.
	 *
	 * @param array $args Field args.
	 */
	public function render_field( $args ) {
		$key   = $args['key'];
		$type  = isset( $args['type'] ) ? $args['type'] : 'text';
		$value = self::get( $key, '' );
		printf(
			'<input type="%1$s" id="%2$s" name="%3$s[%2$s]" value="%4$s" class="regular-text" />',
			esc_attr( $type ),
			esc_attr( $key ),
			esc_attr( self::OPTION_NAME ),
			esc_attr( $value )
		);
		if ( ! empty( $args['desc'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['desc'] ) );
		}
	}

	/**
	 * Render the settings page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::OPTION_GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Add a Settings link on the plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		$url = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'mailcoins' ) . '</a>' );
		return $links;
	}
}
