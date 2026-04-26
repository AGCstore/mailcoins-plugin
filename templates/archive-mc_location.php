<?php
/**
 * Template: locations archive.
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="primary" class="mailcoins-location-archive">
	<?php echo do_shortcode( '[mailcoins_breadcrumbs]' ); ?>
	<header class="mailcoins-archive__header">
		<h1><?php post_type_archive_title(); ?></h1>
		<p class="mailcoins-archive__lede">
			<?php esc_html_e( 'Visit one of our shops or schedule a private appointment.', 'mailcoins' ); ?>
		</p>
	</header>

	<?php if ( have_posts() ) : ?>
		<ul class="mailcoins-location-list">
			<?php
			while ( have_posts() ) :
				the_post();
				$post_id  = get_the_ID();
				$flagship = (bool) get_post_meta( $post_id, '_mc_flagship', true );
				$city     = get_post_meta( $post_id, '_mc_city', true );
				$region   = get_post_meta( $post_id, '_mc_region', true );
				?>
				<li <?php post_class( 'mailcoins-location-list__item' ); ?>>
					<h2>
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
						<?php if ( $flagship ) : ?>
							<span class="mailcoins-badge mailcoins-badge--flagship"><?php esc_html_e( 'Flagship', 'mailcoins' ); ?></span>
						<?php endif; ?>
					</h2>
					<?php if ( $city ) : ?>
						<p class="mailcoins-location-list__city"><?php echo esc_html( trim( $city . ( $region ? ', ' . $region : '' ) ) ); ?></p>
					<?php endif; ?>
					<p><?php echo esc_html( get_the_excerpt() ); ?></p>
				</li>
			<?php endwhile; ?>
		</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Locations are coming soon.', 'mailcoins' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
