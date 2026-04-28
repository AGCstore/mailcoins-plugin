<?php
/**
 * Core plugin orchestrator.
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MailCoins_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var MailCoins_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Module instances keyed by short name.
	 *
	 * @var array
	 */
	private $modules = array();

	/**
	 * Get / create the singleton.
	 *
	 * @return MailCoins_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Wire up modules.
	 */
	private function __construct() {
		load_plugin_textdomain( 'mailcoins', false, dirname( plugin_basename( MAILCOINS_FILE ) ) . '/languages' );

		$this->modules['mail_in']          = new MailCoins_Mail_In();
		$this->modules['locations']        = new MailCoins_Locations();
		$this->modules['learning_center']  = new MailCoins_Learning_Center();
		$this->modules['seo']              = new MailCoins_SEO();
		$this->modules['nav']              = new MailCoins_Nav();
		$this->modules['assets']           = new MailCoins_Assets();
		$this->modules['settings']         = new MailCoins_Settings();
		$this->modules['faq']              = new MailCoins_FAQ();
		$this->modules['submissions']      = new MailCoins_Submissions();

		add_filter( 'template_include', array( $this, 'template_include' ) );
	}

	/**
	 * Get a registered module.
	 *
	 * @param string $name Module key.
	 * @return object|null
	 */
	public function module( $name ) {
		return isset( $this->modules[ $name ] ) ? $this->modules[ $name ] : null;
	}

	/**
	 * Resolve plugin templates for our CPTs and the mail-in page.
	 *
	 * @param string $template Theme-resolved template path.
	 * @return string
	 */
	public function template_include( $template ) {
		if ( is_singular( 'mc_location' ) ) {
			return $this->locate_template( 'single-mc_location.php', $template );
		}
		if ( is_post_type_archive( 'mc_location' ) ) {
			return $this->locate_template( 'archive-mc_location.php', $template );
		}
		if ( is_singular( 'mc_coin_guide' ) ) {
			return $this->locate_template( 'single-mc_coin_guide.php', $template );
		}
		if ( is_post_type_archive( 'mc_coin_guide' ) ) {
			return $this->locate_template( 'archive-mc_coin_guide.php', $template );
		}
		if ( is_page() && get_post_meta( get_queried_object_id(), '_mailcoins_mail_in_page', true ) ) {
			return $this->locate_template( 'page-mail-in.php', $template );
		}
		return $template;
	}

	/**
	 * Allow themes to override plugin templates.
	 *
	 * @param string $file     Template file name.
	 * @param string $fallback Original template path.
	 * @return string
	 */
	private function locate_template( $file, $fallback ) {
		$theme = locate_template( array( 'mailcoins/' . $file ) );
		if ( $theme ) {
			return $theme;
		}
		$plugin = MAILCOINS_DIR . 'templates/' . $file;
		return file_exists( $plugin ) ? $plugin : $fallback;
	}

	/**
	 * Activation: register CPTs once and flush rewrites.
	 */
	public static function activate() {
		require_once MAILCOINS_DIR . 'includes/class-mailcoins-locations.php';
		require_once MAILCOINS_DIR . 'includes/class-mailcoins-learning-center.php';
		require_once MAILCOINS_DIR . 'includes/class-mailcoins-submissions.php';
		( new MailCoins_Locations() )->register_post_type();
		( new MailCoins_Learning_Center() )->register_post_type();
		( new MailCoins_Submissions() )->register_post_type();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation: flush rewrites so our slugs stop resolving.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
