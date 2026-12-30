<?php
/**
 * Signal & Noise: the header and footer in Spanish on the Spanish pages.
 *
 * On a page the companion plugin calls Spanish (inc/bilingual.php there), the
 * shared chrome speaks Spanish: the header nav labels, each pointing at the
 * Spanish page where one is published (Música → /musica/) and at the English
 * page otherwise; the logo link goes to /inicio/; the menu, search,
 * theme-toggle and footer meta-nav labels switch. A link that stays English
 * carries hreflang="en". The pages those footer links reach stay English, and
 * their names say so.
 * English pages render byte for byte as before. Owner, 2026-10-15.
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A string in the page's language. The Spanish is Argentine (voseo).
 *
 * @param string $en English.
 * @param string $es Spanish.
 * @return string
 */
function sn_theme_t( $en, $es ) {
	return sn_theme_is_spanish() ? $es : $en;
}

/**
 * The header nav's Spanish labels, by the English link's path.
 *
 * @return array<string,string>
 */
function sn_lang_nav_labels() {
	return array(
		'/'         => 'Inicio',
		'/about'    => 'Sobre mí',
		'/resume'   => 'Curriculum vitae',
		'/music'    => 'Música',
		'/services' => 'Servicios',
		'/notes'    => 'Notas',
		'/contact'  => 'Contacto',
	);
}

/**
 * The published Spanish page for an English path, or 0 when there is none.
 *
 * @param string $path English path, e.g. "/music" or "/".
 * @return int Spanish Page id, or 0.
 */
function sn_lang_spanish_page_id( $path ) {
	if ( ! function_exists( 'sn_lang_es_counterpart' ) ) {
		return 0;
	}
	$page = '/' === $path ? null : get_page_by_path( ltrim( (string) $path, '/' ) );
	$id   = '/' === $path ? (int) get_option( 'page_on_front' ) : (int) ( $page->ID ?? 0 );
	return $id ? (int) sn_lang_es_counterpart( $id ) : 0;
}

/**
 * The address of that page, or ''.
 *
 * @param string $path English path, e.g. "/music" or "/".
 * @return string Spanish URL, or ''.
 */
function sn_lang_spanish_url_for( $path ) {
	$es = function_exists( 'sn_lang_page_url' ) ? sn_lang_spanish_page_id( $path ) : 0;
	return $es ? (string) sn_lang_page_url( $es ) : '';
}

/**
 * One header nav link in Spanish: its label, its href (the Spanish page when
 * there is one) and aria-current when that href is this page. Runs after
 * inc/nav-current.php, which compares the English URL. Pure over its inputs.
 *
 * @param string $html     Rendered navigation-link.
 * @param string $label    The link's English label.
 * @param string $path     The link's English path.
 * @param string $es_url   The Spanish URL, or '' to keep the English href.
 * @param string $request  The request's path.
 * @return string
 */
function sn_lang_nav_link_html( $html, $label, $path, $es_url, $request ) {
	$labels = sn_lang_nav_labels();
	if ( ! isset( $labels[ $path ] ) ) {
		return $html;
	}
	$html = str_replace( '>' . esc_html( $label ) . '</span>', '>' . esc_html( $labels[ $path ] ) . '</span>', $html );
	if ( '' === $es_url ) {
		// The English page under a Spanish label (Notas -> /notes/, while there is
		// no published /notas/): hreflang says so to a machine, and the name of Notas says it
		// to a screen reader, starting with the visible text (WCAG 2.5.3).
		// Nothing shows it (owner, 2026-12-29).
		$tags = new WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag( 'A' ) && null !== $tags->get_attribute( 'href' ) ) {
			if ( null === $tags->get_attribute( 'hreflang' ) ) {
				$tags->set_attribute( 'hreflang', 'en' );
			}
			if ( '/notes' === $path ) {
				$tags->set_attribute( 'aria-label', 'Notas (en inglés): podés leerlas con el traductor del navegador.' );
			}
		}
		return $tags->get_updated_html();
	}
	// Core's HTML API, not a regex: the href is found and written as an
	// attribute, so quoting, entities, a ">" inside a value, and "$1" or "\\1"
	// in the URL are core's problem (2026-10-16 audit). set_attribute() runs
	// href through esc_url() itself, and a new attribute lands right after the
	// tag name, which is where aria-current always went.
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( ! $tags->next_tag( 'A' ) ) {
		return $html;
	}
	if ( null !== $tags->get_attribute( 'href' ) ) {
		$tags->set_attribute( 'href', $es_url );
	}
	$es_path = rtrim( (string) wp_parse_url( $es_url, PHP_URL_PATH ), '/' );
	if ( '' !== $es_path && $es_path === $request && null === $tags->get_attribute( 'aria-current' ) ) {
		$tags->set_attribute( 'aria-current', 'page' );
	}
	return $tags->get_updated_html();
}

add_filter(
	'render_block_core/navigation-link',
	static function ( $html, $block ) {
		if ( ! sn_theme_is_spanish() ) {
			return $html;
		}
		$path = sn_nav_current_path( (string) ( $block['attrs']['url'] ?? '' ) );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared only.
		$request = (string) sn_nav_current_path( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '' );
		return null === $path ? $html : sn_lang_nav_link_html( $html, (string) ( $block['attrs']['label'] ?? '' ), $path, sn_lang_spanish_url_for( $path ), $request );
	},
	11,
	2
);

/**
 * The fixed English strings of the header and footer chrome, in Spanish. Pure.
 *
 * The logo is core/site-title now; inc/site-title-logo.php names it.
 *
 * @param string $html Rendered markup.
 * @return string
 */
function sn_lang_chrome_strings( $html ) {
	$labels = array(
		'Main navigation' => 'Navegación principal',
		'Open menu'       => 'Abrir el menú',
		'Close menu'      => 'Cerrar el menú',
	);
	// Core's HTML API: an attribute is found by name and value and written as
	// an attribute, so order, quoting and extra classes do not matter.
	$tags  = new WP_HTML_Tag_Processor( (string) $html );
	$label = false; // Inside the command palette trigger's label span.
	while ( $tags->next_token() ) {
		if ( '#text' === $tags->get_token_type() ) {
			if ( $label && 'Search' === $tags->get_modifiable_text() ) {
				$tags->set_modifiable_text( 'Buscar' );
			}
			$label = false;
			continue;
		}
		if ( '#tag' !== $tags->get_token_type() || $tags->is_tag_closer() ) {
			$label = false;
			continue;
		}
		$aria  = $tags->get_attribute( 'aria-label' );
		$label = 'SPAN' === $tags->get_tag() && $tags->has_class( 'sn-cmdk-trigger-label' );
		if ( is_string( $aria ) && isset( $labels[ $aria ] ) ) {
			$tags->set_attribute( 'aria-label', $labels[ $aria ] );
		}
	}
	return $tags->get_updated_html();
}

foreach ( array( 'core/navigation', 'core/html' ) as $sn_chrome_block ) {
	add_filter(
		'render_block_' . $sn_chrome_block,
		static function ( $html ) {
			if ( ! sn_theme_is_spanish() ) {
				return $html;
			}
			return sn_lang_chrome_strings( (string) $html );
		}
	);
}
unset( $sn_chrome_block );

require_once __DIR__ . '/lang-chrome-footer.php';
require_once __DIR__ . '/lang-skip-link.php';
