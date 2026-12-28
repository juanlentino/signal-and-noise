<?php
/**
 * Signal & Noise: the footer meta-nav's labels in Spanish on a Spanish page
 * (the pages stay English, so each link says so and carries hreflang="en").
 * The footer has no language link: the header's EN | ES switch is the one
 * place (owner, 2026-10-15). Loaded by inc/lang-chrome.php.
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The meta-nav in Spanish. Pure; the English markup comes from
 * blocks/meta-nav/render.php untouched.
 *
 * @param string $html The meta-nav's markup.
 * @return string
 */
function sn_lang_meta_nav( $html ) {
	$links = array(
		// The name starts with the hint, the words a reader sees (WCAG 2.5.3).
		'/now/'            => array( 'Ahora (en inglés): en qué estoy', 'Ahora (en inglés)' ),
		'/accessibility/'  => array( 'Accesibilidad (en inglés): declaración', 'Accesibilidad (en inglés)' ),
		'/colophon/'       => array( 'Colofón (en inglés): cómo está hecho este sitio', 'Colofón (en inglés)' ),
		'/stats/'          => array( 'Estadísticas (en inglés): qué se lee acá', 'Estadísticas (en inglés)' ),
		'/privacy-policy/' => array( 'Privacidad (en inglés): política', 'Privacidad (en inglés)' ),
	);
	// Keyed on the nav's label and each link's href with the HTML API, so an
	// attribute reorder or an added class cannot stop the switch.
	$tags = new WP_HTML_Tag_Processor( (string) $html );
	while ( $tags->next_tag() ) {
		if ( 'NAV' === $tags->get_tag() && 'Site meta' === $tags->get_attribute( 'aria-label' ) ) {
			$tags->set_attribute( 'aria-label', 'Información del sitio' );
			continue;
		}
		$href = 'A' === $tags->get_tag() ? $tags->get_attribute( 'href' ) : null;
		if ( ! is_string( $href ) || ! isset( $links[ $href ] ) ) {
			continue;
		}
		$tags->set_attribute( 'hreflang', 'en' );
		$tags->set_attribute( 'aria-label', $links[ $href ][0] );
		$tags->set_attribute( 'data-hint', $links[ $href ][1] );
	}
	// The icons have no text at rest, so the row ends with what all five have in
	// common; each link's own name says it to a screen reader.
	return str_replace( '</nav>', '<span class="sn-en-tag" aria-hidden="true">(en inglés)</span></nav>', $tags->get_updated_html() );
}

/**
 * The footer's RSS link in Spanish (owner, 2026-11-22). parts/footer.html
 * keeps its English label; this rewrites what core/social-link rendered from
 * it: the label's text, and an aria-label or title that repeats it. Whole
 * values only, and the href is never touched. Pure.
 *
 * @param string $html A rendered core/social-link.
 * @return string
 */
function sn_lang_feed_link( $html ) {
	$en   = 'Subscribe via RSS';
	$es   = 'Suscribite por RSS (en inglés)';
	$tags = new WP_HTML_Tag_Processor( (string) $html );
	while ( $tags->next_token() ) {
		if ( '#text' === $tags->get_token_type() ) {
			if ( $en === $tags->get_modifiable_text() ) {
				$tags->set_modifiable_text( $es );
			}
			continue;
		}
		if ( '#tag' !== $tags->get_token_type() || $tags->is_tag_closer() ) {
			continue;
		}
		foreach ( array( 'aria-label', 'title' ) as $attr ) {
			if ( $en === $tags->get_attribute( $attr ) ) {
				$tags->set_attribute( $attr, $es );
			}
		}
	}
	return $tags->get_updated_html();
}

add_filter(
	'render_block_core/social-link',
	static function ( $html ) {
		return sn_theme_is_spanish() ? sn_lang_feed_link( (string) $html ) : $html;
	}
);
