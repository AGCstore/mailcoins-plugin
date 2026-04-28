<?php
/**
 * Navigation: register a menu location and provide breadcrumbs.
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MailCoins_Nav {

	const MENU_LOCATION = 'mailcoins_primary';

	public function __construct() {
		add_action( 'after_setup_theme', array( $this, 'register_menu_location' ) );
		add_shortcode( 'mailcoins_breadcrumbs', array( $this, 'breadcrumbs' ) );
	}

	/**
	 * Register a primary menu location for themes that opt in.
	 */
	public function register_menu_location() {
		register_nav_menu( self::MENU_LOCATION, __( 'MailCoins Primary', 'mailcoins' ) );
	}

	/**
	 * Render breadcrumbs as a shortcode.
	 *
	 * @return string
	 */
	public function breadcrumbs() {
		$crumbs = array(
			array(
				'label' => __( 'Home', 'mailcoins' ),
				'url'   => home_url( '/' ),
			),
		);

		if ( is_singular( 'mc_location' ) ) {
			$crumbs[] = array(
				'label' => __( 'Locations', 'mailcoins' ),
				'url'   => get_post_type_archive_link( 'mc_location' ),
			);
			$crumbs[] = array(
				'label' => get_the_title(),
				'url'   => '',
			);
		} elseif ( is_post_type_archive( 'mc_location' ) ) {
			$crumbs[] = array(
				'label' => __( 'Locations', 'mailcoins' ),
				'url'   => '',
			);
		} elseif ( is_singular( 'mc_coin_guide' ) ) {
			$crumbs[] = array(
				'label' => __( 'Learning Center', 'mailcoins' ),
				'url'   => get_post_type_archive_link( 'mc_coin_guide' ),
			);
			$crumbs[] = array(
				'label' => get_the_title(),
				'url'   => '',
			);
		} elseif ( is_post_type_archive( 'mc_coin_guide' ) ) {
			$crumbs[] = array(
				'label' => __( 'Learning Center', 'mailcoins' ),
				'url'   => '',
			);
		} elseif ( is_singular() ) {
			$crumbs[] = array(
				'label' => get_the_title(),
				'url'   => '',
			);
		}

		$out = '<nav class="mailcoins-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'mailcoins' ) . '"><ol>';
		$last = count( $crumbs ) - 1;
		foreach ( $crumbs as $i => $c ) {
			if ( $i === $last || empty( $c['url'] ) ) {
				$out .= '<li aria-current="page">' . esc_html( $c['label'] ) . '</li>';
			} else {
				$out .= '<li><a href="' . esc_url( $c['url'] ) . '">' . esc_html( $c['label'] ) . '</a></li>';
			}
		}
		$out .= '</ol></nav>';
		return $out;
	}
}
