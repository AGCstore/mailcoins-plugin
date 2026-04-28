<?php
/**
 * Mail-in coin appraisal flow: shortcode, AJAX handler, email.
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MailCoins_Mail_In {

	const NONCE_ACTION = 'mailcoins_mail_in';
	const SHORTCODE    = 'mailcoins_mail_in_form';

	public function __construct() {
		add_shortcode( self::SHORTCODE, array( $this, 'render_form' ) );
		add_action( 'wp_ajax_mailcoins_submit_mail_in', array( $this, 'handle_submit' ) );
		add_action( 'wp_ajax_nopriv_mailcoins_submit_mail_in', array( $this, 'handle_submit' ) );
	}

	/**
	 * Render the mail-in submission form.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_form( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'heading' => __( 'Mail in your coins for a free appraisal', 'mailcoins' ),
			),
			$atts,
			self::SHORTCODE
		);

		ob_start();
		?>
		<section class="mailcoins-mail-in" aria-labelledby="mailcoins-mail-in-heading">
			<h2 id="mailcoins-mail-in-heading"><?php echo esc_html( $atts['heading'] ); ?></h2>
			<form class="mailcoins-mail-in__form" method="post" novalidate>
				<?php wp_nonce_field( self::NONCE_ACTION, 'mailcoins_nonce' ); ?>
				<input type="hidden" name="action" value="mailcoins_submit_mail_in" />
				<div class="mailcoins-field">
					<label for="mc-name"><?php esc_html_e( 'Full name', 'mailcoins' ); ?></label>
					<input id="mc-name" name="name" type="text" required autocomplete="name" />
				</div>
				<div class="mailcoins-field">
					<label for="mc-email"><?php esc_html_e( 'Email', 'mailcoins' ); ?></label>
					<input id="mc-email" name="email" type="email" required autocomplete="email" />
				</div>
				<div class="mailcoins-field">
					<label for="mc-phone"><?php esc_html_e( 'Phone', 'mailcoins' ); ?></label>
					<input id="mc-phone" name="phone" type="tel" autocomplete="tel" />
				</div>
				<div class="mailcoins-field">
					<label for="mc-coins"><?php esc_html_e( 'Describe your coins', 'mailcoins' ); ?></label>
					<textarea id="mc-coins" name="coins" rows="6" required></textarea>
				</div>
				<div class="mailcoins-field mailcoins-field--honeypot" aria-hidden="true">
					<label for="mc-website"><?php esc_html_e( 'Leave this empty', 'mailcoins' ); ?></label>
					<input id="mc-website" name="website" type="text" tabindex="-1" autocomplete="off" />
				</div>
				<button type="submit" class="mailcoins-button">
					<?php esc_html_e( 'Request a mail-in kit', 'mailcoins' ); ?>
				</button>
				<p class="mailcoins-mail-in__status" role="status" aria-live="polite"></p>
			</form>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Handle the AJAX form submission.
	 */
	public function handle_submit() {
		check_ajax_referer( self::NONCE_ACTION, 'mailcoins_nonce' );

		// Honeypot: silently accept and discard bots.
		if ( ! empty( $_POST['website'] ) ) {
			wp_send_json_success( array( 'message' => __( 'Thanks! We will be in touch.', 'mailcoins' ) ) );
		}

		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$coins = isset( $_POST['coins'] ) ? sanitize_textarea_field( wp_unslash( $_POST['coins'] ) ) : '';

		if ( '' === $name || '' === $coins || ! is_email( $email ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Please provide your name, a valid email, and describe your coins.', 'mailcoins' ) ),
				400
			);
		}

		$tracking = '';
		if ( class_exists( 'MailCoins_Submissions' ) ) {
			$tracking = ( new MailCoins_Submissions() )->generate_tracking_id();
		}

		$to      = apply_filters( 'mailcoins_mail_in_recipient', get_option( 'admin_email' ) );
		$subject = sprintf(
			/* translators: 1: customer name 2: tracking id */
			__( 'New MailCoins mail-in request from %1$s [%2$s]', 'mailcoins' ),
			$name,
			$tracking
		);
		$body    = sprintf(
			"Tracking: %s\nName: %s\nEmail: %s\nPhone: %s\n\nCoins:\n%s\n",
			$tracking,
			$name,
			$email,
			$phone,
			$coins
		);
		$headers = array( 'Reply-To: ' . $name . ' <' . $email . '>' );

		$sent = wp_mail( $to, $subject, $body, $headers );

		do_action(
			'mailcoins_mail_in_submitted',
			compact( 'name', 'email', 'phone', 'coins', 'sent', 'tracking' )
		);

		if ( ! $sent ) {
			wp_send_json_error(
				array( 'message' => __( 'We could not send your request. Please call the shop or try again.', 'mailcoins' ) ),
				500
			);
		}

		wp_send_json_success(
			array(
				'message'  => sprintf(
					/* translators: %s: tracking id */
					__( 'Thanks! Your tracking ID is %s. We will email you a prepaid mail-in kit shortly.', 'mailcoins' ),
					$tracking
				),
				'tracking' => $tracking,
			)
		);
	}
}
