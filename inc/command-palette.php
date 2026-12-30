<?php
/**
 * Signal & Noise — reader-facing Notes-scoped command palette.
 *
 * ⌘/Ctrl-K or "/" (outside form fields) opens an accessible overlay: search
 * notes (→ /notes/?s=), jump to recent notes, jump to pillar pages. Front-end
 * only — distinct from the plugin's wp-admin @wordpress/commands palette (they
 * never coexist on one document). The data island uses JSON_HEX_TAG so a note
 * titled "</script>" can't break out of the inline tag.
 *
 * @package SignalNoise
 * @since 9.11.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once __DIR__ . '/sn-keys.php'; // the shared keyboard helper this script depends on.

/** The id of the JSON data island assets/js/command-palette.js reads. */
const SN_CMDK_ISLAND_ID = 'sn-cmdk-data';

/**
 * Build the JS data island. Pure + testable.
 *
 * Pillars come from the theme's own sn_theme_pillar_descriptors().
 *
 * v11.2.0: `notes` carries ALL published notes as {t,u} so the JS can rank
 * client-side with plain token arithmetic (no model ever ships to the reader's
 * browser — the site's standing commitment). Hard-clamped at 200 titles+URLs
 * (~3-4 KB inline at the current ~34-note corpus); date DESC so the JS gets a
 * stable recency tiebreak for equal scores. `recent` is the start of that list:
 * 8 notes unless the sn_palette_recent_count filter says otherwise.
 *
 * On a Spanish page a note or a paper is its Spanish version when there is one.
 * A title in English carries `l`, its language, and the search goes to the Spanish list
 * (`notesUrl`) under the name that list reads (`search`).
 *
 * @return array{notesUrl:string, search?:string, recent:array<int,array{t:string,u:string,l?:string}>, pillars:array<int,array{t:string,u:string,l?:string}>, notes:array<int,array{t:string,u:string,l?:string}>}
 */
function sn_cmdk_build_data() {
	$es      = sn_theme_is_spanish();
	$es_list = $es ? sn_lang_spanish_url_for( '/notes' ) : '';
	$english = $es ? array( 'l' => 'en' ) : array();
	$pillars = array();
	foreach ( sn_theme_pillar_descriptors() as $d ) {
		$shown     = sn_essay_shown( $d );
		$pillars[] = array(
			// v11.4.6: decode like recent/notes. The script writes labels as plain
			// text, so an encoded character in a title would show as its code.
			't' => html_entity_decode( $shown['title'], ENT_QUOTES ),
			'u' => $shown['url'],
		) + ( '' !== $shown['title_lang'] ? $english : array() );
	}

	// Full corpus for the JS ranker: every published note as {t,u}, bounded.
	$notes = array();
	$nq    = new WP_Query( array(
		'post_type'              => 'post',
		'post_status'            => 'publish',
		'posts_per_page'         => min( 200, max( 1, (int) apply_filters( 'sn_palette_notes_cap', 200 ) ) ),
		'orderby'                => 'date',
		'order'                  => 'DESC',
		'no_found_rows'          => true,
		'ignore_sticky_posts'    => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
		'has_password'           => false, // An entry with a password stays out of the list.
	) );
	if ( $es ) {
		sn_notes_es_prime( $nq->posts );
	}
	foreach ( $nq->posts as $p ) {
		$shown   = $es ? sn_notes_es_shown( $p ) : $p;
		$notes[] = array(
			't' => html_entity_decode( get_the_title( $shown ), ENT_QUOTES ),
			'u' => get_permalink( $shown ),
		) + ( $shown === $p ? $english : array() );
	}
	wp_reset_postdata();

	return array(
		'notesUrl' => $es_list ? $es_list : home_url( '/notes/' ),
		'recent'   => array_slice( $notes, 0, (int) apply_filters( 'sn_palette_recent_count', 8 ) ),
		'pillars'  => $pillars,
		'notes'    => $notes,
	) + ( $es_list ? array( 'search' => 'buscar' ) : array() );
}

/**
 * Whether the reader command palette is active. Default true; the companion
 * plugin supplies sn_setting('theme.palette_enabled') via this filter.
 */
function sn_cmdk_enabled() {
	return (bool) apply_filters( 'sn_palette_enabled', true );
}

/**
 * Add sn-cmdk-off to <body> when the palette is disabled, so the static footer
 * trigger (parts/footer.html) is hidden via the combined stylesheet (the rule
 * moved from critical.css to assets/css/article.css in v10.49.0) even though the palette
 * stylesheet is not enqueued.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function sn_cmdk_body_class( $classes ) {
	if ( ! sn_cmdk_enabled() ) {
		$classes[] = 'sn-cmdk-off';
	}
	return $classes;
}

/**
 * Enqueue palette CSS + JS site-wide (no is_singular guard — palette is global).
 * The list of notes and pillars is printed apart, at wp_footer (SN_CMDK_ISLAND_ID).
 * Skipped entirely when the palette is disabled (sn_palette_enabled=false).
 */
function sn_cmdk_enqueue() {
	if ( ! sn_cmdk_enabled() ) {
		return;
	}
	// v10.21.6: the combined stylesheet (inc/asset-combine.php) already
	// carries command-palette.css; only enqueue the separate file in the
	// combiner's fail-open fallback mode (where the sn-components
	// dependency handle also exists again).
	$combined = function_exists( 'sn_css_ensure_combined' ) ? sn_css_ensure_combined() : null;
	if ( null === $combined ) {
		wp_enqueue_style(
			'sn-command-palette',
			get_theme_file_uri( 'assets/css/command-palette.css' ),
			array( 'sn-components' ),
			sn_asset_ver( 'assets/css/command-palette.css' )
		);
	}
	sn_keys_register();
	wp_enqueue_script(
		'sn-command-palette',
		get_theme_file_uri( 'assets/js/command-palette.js' ),
		array( 'sn-keys' ),
		sn_asset_ver( 'assets/js/command-palette.js' ),
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);
	// A JSON data island, not an inline script: it is not executable, so the
	// CSP script-src needs no 'unsafe-inline' for it (2026-10-16).
	// JSON_HEX_TAG keeps "<" out of it, so no title can close the tag.
	$json = wp_json_encode( sn_cmdk_build_data(), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES );
	if ( false === $json ) {
		return;
	}
	$tag = wp_get_inline_script_tag( $json, array( 'type' => 'application/json', 'id' => SN_CMDK_ISLAND_ID ) );
	add_action(
		'wp_footer',
		static function () use ( $tag ) {
			echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_inline_script_tag() output; JSON_HEX_TAG data.
		},
		1
	);
}

// The visible trigger button is server-rendered in the footer utility bar
// (parts/footer.html, wp:html block) rather than injected as a position:fixed
// wp_footer overlay — the floating button collided with the footer colophon
// (v9.11.3). command-palette.js binds it by the .sn-cmdk-trigger class, so its
// location is immaterial to the wiring. ⌘K / Ctrl-K / "/" still open it globally.

if ( ! defined( 'SN_CMDK_TEST' ) || ! SN_CMDK_TEST ) {
	add_action( 'wp_enqueue_scripts', 'sn_cmdk_enqueue', 30 );
	add_filter( 'body_class', 'sn_cmdk_body_class' );
}
