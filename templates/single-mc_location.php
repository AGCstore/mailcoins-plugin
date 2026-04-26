<?php
/**
 * Template: single location.
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="primary" class="mailcoins-location">
	<?php echo do_shortcode( '[mailcoins_breadcrumbs]' ); ?>
	<?php
	while ( have_posts() ) :
		the_post();
		$post_id  = get_the_ID();
		$flagship = (bool) get_post_meta( $post_id, '_mc_flagship', true );
		$address  = get_post_meta( $post_id, '_mc_address', true );
		$city     = get_post_meta( $post_id, '_mc_city', true );
		$region   = get_post_meta( $post_id, '_mc_region', true );
		$postal   = get_post_meta( $post_id, '_mc_postal_code', true );
		$phone    = get_post_meta( $post_id, '_mc_phone', true );
		$email    = get_post_meta( $post_id, '_mc_email', true );
		$hours    = get_post_meta( $post_id, '_mc_hours', true );
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'mailcoins-location__card' ); ?>>
			<header class="mailcoins-location__header">
				<h1><?php the_title(); ?></h1>
				<?php if ( $flagship ) : ?>
					<span class="mailcoins-badge mailcoins-badge--flagship"><?php esc_html_e( 'Flagship', 'mailcoins' ); ?></span>
				<?php endif; ?>
			</header>

			<dl class="mailcoins-location__details">
				<?php if ( $address || $city ) : ?>
					<dt><?php esc_html_e( 'Address', 'mailcoins' ); ?></dt>
					<dd>
						<?php
						$parts = array_filter(
							array(
								$address,
								trim( $city . ( $region ? ', ' . $region : '' ) . ( $postal ? ' ' . $postal : '' ) ),
							)
						);
						echo esc_html( implode( ' • ', $parts ) );
						?>
					</dd>
				<?php endif; ?>
				<?php if ( $phone ) : ?>
					<dt><?php esc_html_e( 'Phone', 'mailcoins' ); ?></dt>
					<dd><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></dd>
				<?php endif; ?>
				<?php if ( $email ) : ?>
					<dt><?php esc_html_e( 'Email', 'mailcoins' ); ?></dt>
					<dd><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></dd>
				<?php endif; ?>
				<?php if ( $hours ) : ?>
					<dt><?php esc_html_e( 'Hours', 'mailcoins' ); ?></dt>
					<dd><?php echo esc_html( $hours ); ?></dd>
				<?php endif; ?>
			</dl>

			<div class="mailcoins-location__content">
				<?php the_content(); ?>
			</div>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
