<?php
/**
 * FAQ shortcodes that render accessible Q&A and emit FAQPage JSON-LD.
 *
 * Usage:
 *   [mailcoins_faq]
 *     [mailcoins_faq_item q="How long does an appraisal take?"]
 *       Most mail-in submissions are appraised within 3-5 business days.
 *     [/mailcoins_faq_item]
 *   [/mailcoins_faq]
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MailCoins_FAQ {

	const SHORTCODE_GROUP = 'mailcoins_faq';
	const SHORTCODE_ITEM  = 'mailcoins_faq_item';

	/**
	 * FAQ items collected during shortcode rendering.
	 *
	 * Stack of arrays so multiple [mailcoins_faq] groups on a single page each get their own bucket.
	 *
	 * @var array
	 */
	private $stack = array();

	/**
	 * Items collected for the current view, used to emit JSON-LD in wp_footer.
	 *
	 * @var array
	 */
	private $page_items = array();

	public function __construct() {
		add_shortcode( self::SHORTCODE_GROUP, array( $this, 'render_group' ) );
		add_shortcode( self::SHORTCODE_ITEM, array( $this, 'render_item' ) );
		add_action( 'wp_footer', array( $this, 'output_schema' ) );
	}

	/**
	 * Render an FAQ group.
	 *
	 * @param array       $atts    Shortcode attrs.
	 * @param string|null $content Inner content (the items).
	 * @return string
	 */
	public function render_group( $atts, $content = null ) {
		$atts = shortcode_atts(
			array(
				'heading' => '',
			),
			$atts,
			self::SHORTCODE_GROUP
		);

		array_push( $this->stack, array() );
		$inner = do_shortcode( (string) $content );
		$items = array_pop( $this->stack );

		if ( empty( $items ) ) {
			return '';
		}

		// Track for schema emission.
		foreach ( $items as $item ) {
			$this->page_items[] = $item;
		}

		$out  = '<section class="mailcoins-faq">';
		if ( ! empty( $atts['heading'] ) ) {
			$out .= '<h2 class="mailcoins-faq__heading">' . esc_html( $atts['heading'] ) . '</h2>';
		}
		$out .= '<div class="mailcoins-faq__list">';
		foreach ( $items as $item ) {
			$out .= sprintf(
				'<details class="mailcoins-faq__item"><summary>%s</summary><div class="mailcoins-faq__answer">%s</div></details>',
				esc_html( $item['q'] ),
				wpautop( wp_kses_post( $item['a_html'] ) )
			);
		}
		$out .= '</div></section>';
		return $out;
	}

	/**
	 * Render an individual FAQ item. Captures its content into the active group.
	 *
	 * @param array       $atts    Shortcode attrs.
	 * @param string|null $content Answer body.
	 * @return string
	 */
	public function render_item( $atts, $content = null ) {
		$atts = shortcode_atts(
			array(
				'q'        => '',
				'question' => '',
			),
			$atts,
			self::SHORTCODE_ITEM
		);
		$question = $atts['q'] ? $atts['q'] : $atts['question'];
		$answer   = (string) $content;
		if ( '' === trim( $question ) || '' === trim( wp_strip_all_tags( $answer ) ) ) {
			return '';
		}

		$entry = array(
			'q'      => wp_strip_all_tags( $question ),
			'a_html' => trim( $answer ),
		);

		if ( ! empty( $this->stack ) ) {
			$this->stack[ count( $this->stack ) - 1 ][] = $entry;
			return '';
		}

		// Standalone item (no surrounding [mailcoins_faq]) — render inline.
		$this->page_items[] = $entry;
		return sprintf(
			'<details class="mailcoins-faq__item"><summary>%s</summary><div class="mailcoins-faq__answer">%s</div></details>',
			esc_html( $entry['q'] ),
			wpautop( wp_kses_post( $entry['a_html'] ) )
		);
	}

	/**
	 * Emit FAQPage JSON-LD for any items rendered on the current page.
	 */
	public function output_schema() {
		if ( empty( $this->page_items ) ) {
			return;
		}
		$entities = array();
		foreach ( $this->page_items as $item ) {
			$entities[] = array(
				'@type'          => 'Question',
				'name'           => $item['q'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => trim( wp_strip_all_tags( $item['a_html'] ) ),
				),
			);
		}
		$payload = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $entities,
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $payload ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
