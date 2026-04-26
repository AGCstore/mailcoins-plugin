<?php
/**
 * Lightweight SEO output for MailCoins post types.
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MailCoins_SEO {

	public function __construct() {
		add_action( 'wp_head', array( $this, 'output_meta' ), 5 );
		add_action( 'wp_head', array( $this, 'output_schema' ), 20 );
	}

	/**
	 * Print meta description and canonical for our objects.
	 */
	public function output_meta() {
		if ( ! is_singular( array( 'mc_location', 'mc_coin_guide' ) ) ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post ) {
			return;
		}
		$description = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( $post->post_content ), 30, '…' );
		printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );
		printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( get_permalink( $post ) ) );
	}

	/**
	 * Print JSON-LD schema for locations and coin guides.
	 */
	public function output_schema() {
		if ( is_singular( 'mc_location' ) ) {
			echo $this->location_schema(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}
		if ( is_singular( 'mc_coin_guide' ) ) {
			echo $this->guide_schema(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Build LocalBusiness schema for the current location.
	 *
	 * @return string
	 */
	private function location_schema() {
		$post_id = get_queried_object_id();
		if ( ! $post_id ) {
			return '';
		}
		$data = array(
			'@context' => 'https://schema.org',
			'@type'    => 'CoinDealer',
			'name'     => get_the_title( $post_id ),
			'url'      => get_permalink( $post_id ),
			'address'  => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => get_post_meta( $post_id, '_mc_address', true ),
				'addressLocality' => get_post_meta( $post_id, '_mc_city', true ),
				'addressRegion'   => get_post_meta( $post_id, '_mc_region', true ),
				'postalCode'      => get_post_meta( $post_id, '_mc_postal_code', true ),
				'addressCountry'  => get_post_meta( $post_id, '_mc_country', true ),
			),
			'telephone'      => get_post_meta( $post_id, '_mc_phone', true ),
			'email'          => get_post_meta( $post_id, '_mc_email', true ),
			'openingHours'   => get_post_meta( $post_id, '_mc_hours', true ),
		);
		$lat = get_post_meta( $post_id, '_mc_lat', true );
		$lng = get_post_meta( $post_id, '_mc_lng', true );
		if ( $lat && $lng ) {
			$data['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => $lat,
				'longitude' => $lng,
			);
		}
		return $this->wrap( $data );
	}

	/**
	 * Build Article schema for the current coin guide.
	 *
	 * @return string
	 */
	private function guide_schema() {
		$post = get_queried_object();
		if ( ! $post ) {
			return '';
		}
		$data = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'Article',
			'headline'      => get_the_title( $post ),
			'datePublished' => get_the_date( DATE_W3C, $post ),
			'dateModified'  => get_the_modified_date( DATE_W3C, $post ),
			'author'        => array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
			),
			'mainEntityOfPage' => get_permalink( $post ),
		);
		$thumb = get_the_post_thumbnail_url( $post, 'large' );
		if ( $thumb ) {
			$data['image'] = $thumb;
		}
		return $this->wrap( $data );
	}

	/**
	 * Wrap a JSON-LD payload in a script tag.
	 *
	 * @param array $data Schema data.
	 * @return string
	 */
	private function wrap( $data ) {
		return '<script type="application/ld+json">' . wp_json_encode( $data ) . '</script>' . "\n";
	}
}
