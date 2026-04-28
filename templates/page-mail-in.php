<?php
/**
 * Template: Mail-In landing page.
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="primary" class="mailcoins-page mailcoins-page--mail-in">
	<?php echo do_shortcode( '[mailcoins_breadcrumbs]' ); ?>
	<?php while ( have_posts() ) : the_post(); ?>
		<article class="mailcoins-mail-in__intro">
			<header>
				<h1><?php the_title(); ?></h1>
			</header>
			<div class="mailcoins-mail-in__copy">
				<?php the_content(); ?>
			</div>
		</article>
	<?php endwhile; ?>

	<?php echo do_shortcode( '[' . MailCoins_Mail_In::SHORTCODE . ']' ); ?>

	<aside class="mailcoins-mail-in__how-it-works">
		<h2><?php esc_html_e( 'How it works', 'mailcoins' ); ?></h2>
		<ol>
			<li><?php esc_html_e( 'Tell us about your coins using the form above.', 'mailcoins' ); ?></li>
			<li><?php esc_html_e( 'We mail you a free, insured shipping kit.', 'mailcoins' ); ?></li>
			<li><?php esc_html_e( 'Our numismatists appraise the coins and send a written offer.', 'mailcoins' ); ?></li>
			<li><?php esc_html_e( 'Accept the offer and we wire payment, or we ship your coins back free of charge.', 'mailcoins' ); ?></li>
		</ol>
	</aside>
</main>
<?php
get_footer();
