<?php
/**
 * Learning Center: coin guides CPT, taxonomy, and seed importer.
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MailCoins_Learning_Center {

	const POST_TYPE = 'mc_coin_guide';
	const TAXONOMY  = 'mc_coin_topic';

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'init', array( $this, 'register_taxonomy' ) );
		add_action( 'admin_post_mailcoins_seed_guides', array( $this, 'seed_from_json' ) );
	}

	/**
	 * Register the coin guides CPT.
	 */
	public function register_post_type() {
		$labels = array(
			'name'          => __( 'Coin Guides', 'mailcoins' ),
			'singular_name' => __( 'Coin Guide', 'mailcoins' ),
			'add_new_item'  => __( 'Add New Coin Guide', 'mailcoins' ),
			'edit_item'     => __( 'Edit Coin Guide', 'mailcoins' ),
			'all_items'     => __( 'All Coin Guides', 'mailcoins' ),
			'menu_name'     => __( 'Learning Center', 'mailcoins' ),
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => $labels,
				'public'       => true,
				'has_archive'  => 'learning-center',
				'rewrite'      => array( 'slug' => 'learning-center' ),
				'menu_icon'    => 'dashicons-book',
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
				'show_in_rest' => true,
			)
		);
	}

	/**
	 * Register the topic taxonomy.
	 */
	public function register_taxonomy() {
		register_taxonomy(
			self::TAXONOMY,
			self::POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Topics', 'mailcoins' ),
					'singular_name' => __( 'Topic', 'mailcoins' ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array( 'slug' => 'coin-topic' ),
			)
		);
	}

	/**
	 * Import seed coin guides from data/coin-guides-sample.json.
	 */
	public function seed_from_json() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'mailcoins' ) );
		}
		check_admin_referer( 'mailcoins_seed_guides' );

		$file = MAILCOINS_DIR . 'data/coin-guides-sample.json';
		if ( ! file_exists( $file ) ) {
			wp_die( esc_html__( 'Seed file missing.', 'mailcoins' ) );
		}
		$rows = json_decode( file_get_contents( $file ), true );
		if ( ! is_array( $rows ) ) {
			wp_die( esc_html__( 'Seed file is not valid JSON.', 'mailcoins' ) );
		}

		$created = 0;
		foreach ( $rows as $row ) {
			$title = isset( $row['title'] ) ? sanitize_text_field( $row['title'] ) : '';
			if ( '' === $title ) {
				continue;
			}
			$existing = get_page_by_title( $title, OBJECT, self::POST_TYPE );
			if ( $existing ) {
				continue;
			}
			$post_id = wp_insert_post(
				array(
					'post_type'    => self::POST_TYPE,
					'post_status'  => 'publish',
					'post_title'   => $title,
					'post_content' => isset( $row['content'] ) ? wp_kses_post( $row['content'] ) : '',
					'post_excerpt' => isset( $row['excerpt'] ) ? sanitize_text_field( $row['excerpt'] ) : '',
				)
			);
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				continue;
			}
			if ( ! empty( $row['topics'] ) && is_array( $row['topics'] ) ) {
				wp_set_object_terms( $post_id, array_map( 'sanitize_text_field', $row['topics'] ), self::TAXONOMY );
			}
			++$created;
		}

		wp_safe_redirect( add_query_arg( array( 'mailcoins_seeded' => $created ), admin_url( 'edit.php?post_type=' . self::POST_TYPE ) ) );
		exit;
	}
}
