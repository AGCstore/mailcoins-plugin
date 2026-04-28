<?php
/**
 * Template: single coin guide.
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="primary" class="mailcoins-guide">
	<?php echo do_shortcode( '[mailcoins_breadcrumbs]' ); ?>
	<?php while ( have_posts() ) : the_post(); ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'mailcoins-guide__article' ); ?>>
			<header class="mailcoins-guide__header">
				<h1><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="mailcoins-guide__lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
				<?php
				$topics = get_the_term_list( get_the_ID(), 'mc_coin_topic', '<ul class="mailcoins-topics"><li>', '</li><li>', '</li></ul>' );
				if ( ! is_wp_error( $topics ) && $topics ) {
					echo $topics; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</header>
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="mailcoins-guide__hero"><?php the_post_thumbnail( 'large' ); ?></figure>
			<?php endif; ?>
			<div class="mailcoins-guide__content">
				<?php the_content(); ?>
			</div>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
