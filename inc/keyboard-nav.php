<?php
/**
 * Signal & Noise — keyboard navigation for single notes (C5).
 *
 * On a single note: j = next note, k = previous note (the neighbors core
 * names in the page's head), and ? opens a keyboard cheat-sheet overlay. All
 * behaviors are progressive enhancement: the visible prev/next links and the
 * command palette work without this script. Conditionally enqueued on single
 * posts only, footer + deferred, so it never blocks first paint.
 *
 * Mirrors the footer/note-share/article-toc conditional-enqueue idiom plus
 * the command palette's kill-switch + SN_*_TEST sentinel.
 *
 * @package SignalNoise
 * @since 10.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/sn-keys.php'; // the shared keyboard helper this script depends on.

/**
 * Whether keyboard navigation is active. Default true; a host can disable it
 * via the sn_keyboard_nav_enabled filter (e.g. the companion plugin mapping a
 * theme setting). Mirrors sn_cmdk_enabled().
 *
 * @return bool
 */
function sn_keyboard_nav_enabled() {
	return (bool) apply_filters( 'sn_keyboard_nav_enabled', true );
}

/**
 * Enqueue keyboard-nav CSS + JS on single posts.
 *
 * Singular-post-only: only a single note has neighbors, and core prints them
 * as rel=prev and rel=next. The script self-gates further (the cheat-sheet
 * only builds on demand). Named (not a closure) so the conditional wiring is
 * testable; mirrors sn_enqueue_discography / sn_enqueue_article_toc.
 */
function sn_keyboard_nav_enqueue() {
	if ( ! sn_keyboard_nav_enabled() ) {
		return;
	}
	if ( ! is_singular( 'post' ) ) {
		return;
	}
	wp_enqueue_style(
		'sn-keyboard-nav',
		get_theme_file_uri( 'assets/css/keyboard-nav.css' ),
		array( 'sn-components' ),
		sn_asset_ver( 'assets/css/keyboard-nav.css' )
	);
	sn_keys_register();
	wp_enqueue_script(
		'sn-keyboard-nav',
		get_theme_file_uri( 'assets/js/keyboard-nav.js' ),
		array( 'sn-keys' ),
		sn_asset_ver( 'assets/js/keyboard-nav.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	// j and k go to the neighbors this names.
	add_action( 'wp_head', 'adjacent_posts_rel_link_wp_head' );
}

if ( ! defined( 'SN_KBD_NAV_TEST' ) || ! SN_KBD_NAV_TEST ) {
	add_action( 'wp_enqueue_scripts', 'sn_keyboard_nav_enqueue', 30 );
}
