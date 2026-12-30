<?php
/**
 * Signal & Noise: the footer meta-nav and the feed link on a Spanish page.
 * Each leads to the Spanish page, or feed, when that is published. One that is
 * not keeps its English address, carries hreflang="en" and says so in its
 * name, for a screen reader; nothing shows it.
 * The footer has no language link: the header's EN | ES switch is the one
 * place (owner, 2026-10-15). Loaded by inc/lang-chrome.php.
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The meta-nav in Spanish. The English markup comes from
 * blocks/meta-nav/render.php untouched.
 *
 * @param string $html The meta-nav's markup.
 * @return string
 */
function sn_lang_meta_nav( $html ) {
	$links = array(
		// The name starts with the hint, the words a reader sees (WCAG 2.5.3).
		'/now/'            => array( 'Ahora (en inglés): en qué estoy', 'Ahora' ),
		'/accessibility/'  => array( 'Accesibilidad (en inglés): declaración', 'Accesibilidad' ),
		'/colophon/'       => array( 'Colofón (en inglés): cómo está hecho este sitio', 'Colofón' ),
		'/stats/'          => array( 'Estadísticas (en inglés): qué se lee acá', 'Estadísticas' ),
		'/privacy-policy/' => array( 'Privacidad (en inglés): política', 'Privacidad' ),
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
		$es = sn_lang_spanish_url_for( rtrim( $href, '/' ) );
		$tags->set_attribute( '' === $es ? 'hreflang' : 'href', '' === $es ? 'en' : $es );
		$tags->set_attribute( 'aria-label', '' === $es ? $links[ $href ][0] : str_replace( ' (en inglés)', '', $links[ $href ][0] ) );
		$tags->set_attribute( 'data-hint', $links[ $href ][1] );
	}
	return $tags->get_updated_html();
}

/**
 * The footer's RSS link in Spanish (owner, 2026-11-22). parts/footer.html
 * keeps its English label; this rewrites what core/social-link rendered from
 * it: the label's text, and an aria-label or title that repeats it, whole
 * values only, and the address when the Spanish notes have a feed. Pure.
 *
 * @param string $html A rendered core/social-link.
 * @param string $feed The feed of the Spanish notes, or '' to keep the English one.
 * @return string
 */
function sn_lang_feed_link( $html, $feed = '' ) {
	$en   = 'Subscribe via RSS';
	$es   = '' === $feed ? 'Suscribite por RSS (en inglés)' : 'Suscribite por RSS';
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
		if ( '' !== $feed && str_contains( (string) $tags->get_attribute( 'href' ), '/notes/feed/' ) ) {
			$tags->set_attribute( 'href', $feed );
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
		return sn_theme_is_spanish() ? sn_lang_feed_link( (string) $html, sn_notes_es_feed_url() ) : $html;
	}
);
