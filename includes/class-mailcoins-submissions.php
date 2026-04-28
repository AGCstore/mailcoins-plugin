<?php
/**
 * Mail-in submissions: a private CPT that stores each request, generates a
 * tracking ID, and powers a printable label / QR page for staff.
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MailCoins_Submissions {

	const POST_TYPE = 'mc_mailin_submission';

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'mailcoins_mail_in_submitted', array( $this, 'record_submission' ), 10, 1 );
		add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ) );
		add_action( 'admin_post_mailcoins_print_label', array( $this, 'render_label' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'admin_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'admin_column_value' ), 10, 2 );
	}

	/**
	 * Register the submission CPT (hidden from the front-end, admin-only).
	 */
	public function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Mail-In Submissions', 'mailcoins' ),
					'singular_name' => __( 'Mail-In Submission', 'mailcoins' ),
					'menu_name'     => __( 'Mail-In', 'mailcoins' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'mailcoins',
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'supports'        => array( 'title' ),
				'rewrite'         => false,
				'has_archive'     => false,
				'show_in_rest'    => false,
			)
		);
	}

	/**
	 * Persist a submission record after the mail-in flow fires its action.
	 *
	 * @param array $data Submission data (name, email, phone, coins, sent).
	 */
	public function record_submission( $data ) {
		$data = wp_parse_args(
			$data,
			array(
				'name'     => '',
				'email'    => '',
				'phone'    => '',
				'coins'    => '',
				'sent'     => false,
				'tracking' => '',
			)
		);

		$tracking = $data['tracking'] ? $data['tracking'] : $this->generate_tracking_id();
		$post_id  = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => sprintf( '%s — %s', $tracking, $data['name'] ? $data['name'] : __( '(no name)', 'mailcoins' ) ),
			),
			true
		);
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			return;
		}

		update_post_meta( $post_id, '_mc_tracking', $tracking );
		update_post_meta( $post_id, '_mc_name', sanitize_text_field( $data['name'] ) );
		update_post_meta( $post_id, '_mc_email', sanitize_email( $data['email'] ) );
		update_post_meta( $post_id, '_mc_phone', sanitize_text_field( $data['phone'] ) );
		update_post_meta( $post_id, '_mc_coins', sanitize_textarea_field( $data['coins'] ) );
		update_post_meta( $post_id, '_mc_email_sent', $data['sent'] ? 1 : 0 );
		update_post_meta( $post_id, '_mc_status', 'received' );
	}

	/**
	 * Build a 7-character tracking code prefixed with MC- (e.g. MC-7H2K9PA).
	 *
	 * @return string
	 */
	public function generate_tracking_id() {
		$alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // No 0/O/1/I.
		$len      = strlen( $alphabet );
		$out      = '';
		for ( $i = 0; $i < 7; $i++ ) {
			$out .= $alphabet[ random_int( 0, $len - 1 ) ];
		}
		return 'MC-' . $out;
	}

	/**
	 * Register the submission detail meta box.
	 */
	public function register_meta_box() {
		add_meta_box(
			'mailcoins_submission_details',
			__( 'Submission details', 'mailcoins' ),
			array( $this, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Render the submission meta box (read-only summary plus a label link).
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_meta_box( $post ) {
		$tracking = get_post_meta( $post->ID, '_mc_tracking', true );
		$name     = get_post_meta( $post->ID, '_mc_name', true );
		$email    = get_post_meta( $post->ID, '_mc_email', true );
		$phone    = get_post_meta( $post->ID, '_mc_phone', true );
		$coins    = get_post_meta( $post->ID, '_mc_coins', true );
		$status   = get_post_meta( $post->ID, '_mc_status', true );
		$sent     = (bool) get_post_meta( $post->ID, '_mc_email_sent', true );

		$label_url = wp_nonce_url(
			add_query_arg(
				array(
					'action'        => 'mailcoins_print_label',
					'submission_id' => $post->ID,
				),
				admin_url( 'admin-post.php' )
			),
			'mailcoins_print_label_' . $post->ID
		);
		?>
		<table class="form-table">
			<tr><th><?php esc_html_e( 'Tracking ID', 'mailcoins' ); ?></th><td><code><?php echo esc_html( $tracking ); ?></code></td></tr>
			<tr><th><?php esc_html_e( 'Status', 'mailcoins' ); ?></th><td><?php echo esc_html( $status ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Name', 'mailcoins' ); ?></th><td><?php echo esc_html( $name ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Email', 'mailcoins' ); ?></th><td><?php echo esc_html( $email ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Phone', 'mailcoins' ); ?></th><td><?php echo esc_html( $phone ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Notification email sent', 'mailcoins' ); ?></th><td><?php echo $sent ? esc_html__( 'Yes', 'mailcoins' ) : esc_html__( 'No', 'mailcoins' ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Coins', 'mailcoins' ); ?></th><td><pre style="white-space:pre-wrap;margin:0;"><?php echo esc_html( $coins ); ?></pre></td></tr>
		</table>
		<p>
			<a href="<?php echo esc_url( $label_url ); ?>" class="button button-primary" target="_blank" rel="noopener">
				<?php esc_html_e( 'Print label', 'mailcoins' ); ?>
			</a>
		</p>
		<?php
	}

	/**
	 * Add a Tracking column to the submissions list table.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function admin_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['mc_tracking'] = __( 'Tracking', 'mailcoins' );
				$new['mc_status']   = __( 'Status', 'mailcoins' );
			}
		}
		return $new;
	}

	/**
	 * Populate the custom columns.
	 *
	 * @param string $column  Column slug.
	 * @param int    $post_id Post ID.
	 */
	public function admin_column_value( $column, $post_id ) {
		if ( 'mc_tracking' === $column ) {
			echo '<code>' . esc_html( get_post_meta( $post_id, '_mc_tracking', true ) ) . '</code>';
		} elseif ( 'mc_status' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_mc_status', true ) );
		}
	}

	/**
	 * Render the printable label / QR page (admin-only, nonce-protected).
	 */
	public function render_label() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'mailcoins' ) );
		}
		$post_id = isset( $_GET['submission_id'] ) ? absint( $_GET['submission_id'] ) : 0;
		if ( ! $post_id ) {
			wp_die( esc_html__( 'Missing submission.', 'mailcoins' ) );
		}
		check_admin_referer( 'mailcoins_print_label_' . $post_id );

		$post = get_post( $post_id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			wp_die( esc_html__( 'Submission not found.', 'mailcoins' ) );
		}

		$tracking = get_post_meta( $post_id, '_mc_tracking', true );
		$name     = get_post_meta( $post_id, '_mc_name', true );
		$email    = get_post_meta( $post_id, '_mc_email', true );
		$business = class_exists( 'MailCoins_Settings' ) ? MailCoins_Settings::get( 'business_name', get_bloginfo( 'name' ) ) : get_bloginfo( 'name' );
		$qr_url   = $this->qr_url( $tracking );

		nocache_headers();
		?><!doctype html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<title><?php printf( esc_html__( 'MailCoins label %s', 'mailcoins' ), esc_html( $tracking ) ); ?></title>
<style>
	body { font: 14px/1.5 -apple-system, system-ui, Segoe UI, Roboto, sans-serif; color: #111; padding: 1.5rem; background: #fff; }
	.label { border: 2px solid #111; border-radius: 8px; padding: 1.25rem; max-width: 480px; }
	.label h1 { font-size: 1.4rem; margin: 0 0 0.5rem; }
	.label .row { display: flex; gap: 1rem; align-items: center; }
	.label .qr { flex: 0 0 auto; }
	.label .meta { flex: 1; }
	.label .tracking { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 1.25rem; letter-spacing: 0.05em; }
	.print-btn { margin: 1rem 0; }
	@media print { .print-btn { display: none; } body { padding: 0; } }
</style>
</head>
<body>
<div class="label">
	<h1><?php echo esc_html( $business ); ?></h1>
	<p><?php esc_html_e( 'Mail-in coin appraisal', 'mailcoins' ); ?></p>
	<div class="row">
		<div class="qr">
			<?php if ( $qr_url ) : ?>
				<img src="<?php echo esc_url( $qr_url ); ?>" alt="<?php echo esc_attr( $tracking ); ?>" width="160" height="160" />
			<?php endif; ?>
		</div>
		<div class="meta">
			<div class="tracking"><?php echo esc_html( $tracking ); ?></div>
			<div><?php echo esc_html( $name ); ?></div>
			<div><?php echo esc_html( $email ); ?></div>
		</div>
	</div>
</div>
<button class="print-btn" type="button" onclick="window.print()"><?php esc_html_e( 'Print', 'mailcoins' ); ?></button>
</body>
</html>
		<?php
		exit;
	}

	/**
	 * Build the QR image URL for a tracking code via the configured endpoint.
	 *
	 * @param string $tracking Tracking ID.
	 * @return string
	 */
	private function qr_url( $tracking ) {
		$default  = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&data={code}';
		$endpoint = class_exists( 'MailCoins_Settings' )
			? MailCoins_Settings::get( 'qr_endpoint', $default )
			: $default;

		$payload = $tracking;
		$pattern = class_exists( 'MailCoins_Settings' ) ? MailCoins_Settings::get( 'tracking_pattern', '' ) : '';
		if ( $pattern ) {
			$payload = str_replace( '{code}', rawurlencode( $tracking ), $pattern );
		}
		return str_replace( '{code}', rawurlencode( $payload ), $endpoint );
	}
}
