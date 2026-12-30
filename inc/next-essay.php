<?php
/**
 * Signal & Noise: the next essay, at the end of each pillar.
 *
 * The pillars read in order (sn_theme_pillar_sort over the descriptors the
 * plugin's _sn_pillar flags derive). On a pillar Page this names the next
 * one; on the last pillar, the hub, or any other page it renders nothing.
 * It lives in the template, never the content: the content is signed, and
 * a line in it would mint a ledger version.
 *
 * @package SignalNoise
 * @since 14.9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The pillar after the one at $uri, or null. 15.0.1 (Codex on #468): the
 * full page path, so two pages sharing a last segment cannot be confused.
 *
 * @param string $slug The current page's path (get_page_uri), e.g. provenance/as-substrate.
 * @return array|null Descriptor (slug, title, ...).
 */
function sn_next_essay_target( $slug ) {
	if ( '' === (string) $slug ) {
		return null;
	}
	$pillars = array_values( sn_theme_pillar_sort( sn_theme_pillar_descriptors() ) );
	foreach ( $pillars as $i => $d ) {
		if ( $d['slug'] === $slug ) {
			return $pillars[ $i + 1 ] ?? null;
		}
	}
	return null;
}

/**
 * The next-essay line for the queried Page, or ''.
 *
 * @return string
 */
function sn_next_essay_html() {
	$page = get_queried_object();
	if ( ! $page || 'page' !== ( $page->post_type ?? '' ) ) {
		return '';
	}
	$next = sn_next_essay_target( (string) get_page_uri( sn_essay_series_page_id( $page->ID ) ) );
	if ( null === $next || '' === $next['title'] ) {
		return '';
	}
	$shown = sn_essay_shown( $next );
	return '<nav class="sn-next-essay" aria-label="' . esc_attr( sn_theme_t( __( 'Next essay', 'signal-and-noise' ), 'Siguiente ensayo' ) ) . '">'
		. '<a class="sn-next-essay__link" href="' . esc_url( $shown['url'] ) . '"' . $shown['hreflang'] . ' data-sn-goal="next_essay">'
		. '<span class="sn-next-essay__dir">' . esc_html( sn_theme_t( __( 'Next essay →', 'signal-and-noise' ), 'Siguiente ensayo →' ) ) . '</span> '
		. '<span class="sn-next-essay__title"' . $shown['title_lang'] . '>' . esc_html( $shown['title'] ) . '</span></a></nav>';
}
