<?php
/**
 * Store locations CPT, meta, and seed importer.
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MailCoins_Locations {

	const POST_TYPE = 'mc_location';

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_meta' ), 10, 2 );
		add_action( 'admin_post_mailcoins_seed_locations', array( $this, 'seed_from_json' ) );
	}

	/**
	 * Register the locations CPT.
	 */
	public function register_post_type() {
		$labels = array(
			'name'          => __( 'Locations', 'mailcoins' ),
			'singular_name' => __( 'Location', 'mailcoins' ),
			'add_new_item'  => __( 'Add New Location', 'mailcoins' ),
			'edit_item'     => __( 'Edit Location', 'mailcoins' ),
			'all_items'     => __( 'All Locations', 'mailcoins' ),
			'menu_name'     => __( 'Locations', 'mailcoins' ),
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => $labels,
				'public'       => true,
				'has_archive'  => 'locations',
				'rewrite'      => array( 'slug' => 'locations' ),
				'menu_icon'    => 'dashicons-location-alt',
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
				'show_in_rest' => true,
			)
		);
	}

	/**
	 * Register a meta box for address / hours / contact.
	 */
	public function register_meta_box() {
		add_meta_box(
			'mailcoins_location_details',
			__( 'Location details', 'mailcoins' ),
			array( $this, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Render the location meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( 'mailcoins_save_location', 'mailcoins_location_nonce' );
		$fields = $this->meta_fields();
		foreach ( $fields as $key => $label ) {
			$value = get_post_meta( $post->ID, $key, true );
			printf(
				'<p><label for="%1$s"><strong>%2$s</strong></label><br /><input type="text" id="%1$s" name="%1$s" value="%3$s" class="widefat" /></p>',
				esc_attr( $key ),
				esc_html( $label ),
				esc_attr( $value )
			);
		}
		$flagship = (bool) get_post_meta( $post->ID, '_mc_flagship', true );
		printf(
			'<p><label><input type="checkbox" name="_mc_flagship" value="1" %s /> %s</label></p>',
			checked( $flagship, true, false ),
			esc_html__( 'Flagship location', 'mailcoins' )
		);
	}

	/**
	 * Map of meta keys to labels.
	 *
	 * @return array
	 */
	private function meta_fields() {
		return array(
			'_mc_address'     => __( 'Street address', 'mailcoins' ),
			'_mc_city'        => __( 'City', 'mailcoins' ),
			'_mc_region'      => __( 'State / region', 'mailcoins' ),
			'_mc_postal_code' => __( 'Postal code', 'mailcoins' ),
			'_mc_country'     => __( 'Country', 'mailcoins' ),
			'_mc_phone'       => __( 'Phone', 'mailcoins' ),
			'_mc_email'       => __( 'Email', 'mailcoins' ),
			'_mc_hours'       => __( 'Hours (one line)', 'mailcoins' ),
			'_mc_lat'         => __( 'Latitude', 'mailcoins' ),
			'_mc_lng'         => __( 'Longitude', 'mailcoins' ),
		);
	}

	/**
	 * Save location meta.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function save_meta( $post_id, $post ) {
		if ( ! isset( $_POST['mailcoins_location_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['mailcoins_location_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'mailcoins_save_location' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( array_keys( $this->meta_fields() ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
			}
		}
		update_post_meta( $post_id, '_mc_flagship', ! empty( $_POST['_mc_flagship'] ) ? 1 : 0 );
	}

	/**
	 * Import seed locations from data/locations.json. Admin-only, nonce-protected.
	 */
	public function seed_from_json() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'mailcoins' ) );
		}
		check_admin_referer( 'mailcoins_seed_locations' );

		$file = MAILCOINS_DIR . 'data/locations.json';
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
			foreach ( array_keys( $this->meta_fields() ) as $key ) {
				$short = ltrim( $key, '_mc_' );
				if ( isset( $row[ $short ] ) ) {
					update_post_meta( $post_id, $key, sanitize_text_field( $row[ $short ] ) );
				}
			}
			update_post_meta( $post_id, '_mc_flagship', ! empty( $row['flagship'] ) ? 1 : 0 );
			++$created;
		}

		wp_safe_redirect( add_query_arg( array( 'mailcoins_seeded' => $created ), admin_url( 'edit.php?post_type=' . self::POST_TYPE ) ) );
		exit;
	}
}
