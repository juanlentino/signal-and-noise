<?php
/**
 * The skip link, in Spanish on Spanish pages.
 *
 * Core prints "Skip to content" before every block template
 * (wp-includes/block-template.php), and the theme prints the same string on
 * the pages that render whole from PHP (inc/frontend-filters.php). Core runs
 * as en_US on every request, so a page marked lang="es-AR" carried that one
 * English string, and a screen reader read it in a Spanish voice.
 *
 * Core stays the one that prints the link. This only answers core's own
 * translation filter for that one string, in core's own text domain, the way
 * a language pack would. A full es_AR pack was weighed and not used: core
 * updates it by itself, and it would replace wording the owner approved.
 *
 * Owner, 2026-12-16: "Saltar al contenido".
 *
 * @package signal-and-noise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core's skip link text on a Spanish page. Pure but for the page language.
 *
 * @param string $translation What core would print.
 * @param string $text        The source string.
 * @return string
 */
function sn_lang_skip_link_text( $translation, $text ) {
	if ( 'Skip to content' !== $text || ! function_exists( 'sn_theme_is_spanish' ) || ! sn_theme_is_spanish() ) {
		return $translation;
	}
	return 'Saltar al contenido';
}
add_filter( 'gettext_default', 'sn_lang_skip_link_text', 10, 2 );
