<?php
/**
 * Enqueue front-end CSS and JS, only on pages that need them.
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MailCoins_Assets {

	const HANDLE_CSS = 'mailcoins';
	const HANDLE_JS  = 'mailcoins';

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Register and enqueue plugin assets where they're useful.
	 */
	public function enqueue() {
		wp_register_style(
			self::HANDLE_CSS,
			MAILCOINS_URL . 'assets/css/mailcoins.css',
			array(),
			MAILCOINS_VERSION
		);
		wp_register_script(
			self::HANDLE_JS,
			MAILCOINS_URL . 'assets/js/mailcoins.js',
			array(),
			MAILCOINS_VERSION,
			true
		);

		$needs_assets = is_singular( array( 'mc_location', 'mc_coin_guide' ) )
			|| is_post_type_archive( array( 'mc_location', 'mc_coin_guide' ) )
			|| $this->is_mail_in_page()
			|| $this->post_has_shortcode( array( MailCoins_Mail_In::SHORTCODE, MailCoins_FAQ::SHORTCODE_GROUP, MailCoins_FAQ::SHORTCODE_ITEM ) );

		if ( ! $needs_assets ) {
			return;
		}

		wp_enqueue_style( self::HANDLE_CSS );
		wp_enqueue_script( self::HANDLE_JS );
		wp_localize_script(
			self::HANDLE_JS,
			'mailcoinsConfig',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			)
		);
	}

	/**
	 * Whether the current view is a flagged mail-in page.
	 *
	 * @return bool
	 */
	private function is_mail_in_page() {
		return is_page() && (bool) get_post_meta( get_queried_object_id(), '_mailcoins_mail_in_page', true );
	}

	/**
	 * Whether the current singular post embeds any of the given shortcodes.
	 *
	 * @param array $tags Shortcode tags to test.
	 * @return bool
	 */
	private function post_has_shortcode( $tags ) {
		if ( ! is_singular() ) {
			return false;
		}
		$post = get_queried_object();
		if ( ! $post || empty( $post->post_content ) ) {
			return false;
		}
		foreach ( (array) $tags as $tag ) {
			if ( has_shortcode( $post->post_content, $tag ) ) {
				return true;
			}
		}
		return false;
	}
}
