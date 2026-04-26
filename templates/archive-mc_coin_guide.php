<?php
/**
 * Template: coin guides archive (Learning Center).
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="primary" class="mailcoins-guide-archive">
	<?php echo do_shortcode( '[mailcoins_breadcrumbs]' ); ?>
	<header class="mailcoins-archive__header">
		<h1><?php esc_html_e( 'Learning Center', 'mailcoins' ); ?></h1>
		<p class="mailcoins-archive__lede">
			<?php esc_html_e( 'Plain-English coin guides from our numismatists.', 'mailcoins' ); ?>
		</p>
	</header>

	<?php if ( have_posts() ) : ?>
		<ul class="mailcoins-guide-list">
			<?php while ( have_posts() ) : the_post(); ?>
				<li <?php post_class( 'mailcoins-guide-list__item' ); ?>>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<p><?php echo esc_html( get_the_excerpt() ); ?></p>
				</li>
			<?php endwhile; ?>
		</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'New guides are on the way.', 'mailcoins' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
