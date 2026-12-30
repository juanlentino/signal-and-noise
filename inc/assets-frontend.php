<?php
/**
 * Signal & Noise — Frontend asset delivery.
 *
 * Loads CSS, JS and fonts on the public side. The theme's favicon links and
 * `theme-color` are in inc/dark-mode.php.
 *
 * Performance goals:
 *   - critical.css inlined in <head> for first paint + interaction-timing
 *     chrome only (the single-note article styles are assets/css/article.css,
 *     last in the combined cascade)
 *   - the modular stylesheets ship as ONE combined render-blocking file
 *     (inc/asset-combine.php), with per-file enqueues as the fail-open
 *     fallback
 *   - one file of the heading font and one of the body font preloaded; core
 *     prints the @font-face rules
 *   - core's per-block CSS inlined by core itself, with the budget raised to
 *     64 KB (styles_inline_size_limit) so the navigation sheet lands in the
 *     same inline block instead of a separate render-blocking request
 *   - Script modules from @wordpress/* load at fetchpriority="low": core
 *     sets that itself (script-modules.php)
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/sn-copy.php'; // sn_copy_register(): the clipboard helper the share row and section links depend on.
require_once __DIR__ . '/components-css.php'; // sn_components_css_parts(): the per-file fallback loads the component layer in cascade order.

/**
 * Asset cache-busting via file mtime.
 *
 * Returns a stable version string for an asset that auto-changes whenever
 * the file is modified on disk. Used as the `$ver` argument to
 * wp_enqueue_style / wp_enqueue_script so that browsers, Cloudflare, and
 * Breeze all see a fresh URL the moment a CSS or JS file changes — no
 * theme Version: bump required.
 *
 * Falls back to the theme Version if the file is missing or filemtime()
 * fails, so we never emit a versionless URL.
 *
 * @param string $relative_path Path relative to theme root, e.g. 'assets/css/base.css'.
 * @return string Cache-bust token.
 */
function sn_asset_ver( $relative_path ) {
	$file = get_theme_file_path( $relative_path );
	if ( file_exists( $file ) ) {
		$mtime = filemtime( $file );
		if ( $mtime ) {
			return (string) $mtime;
		}
	}
	return wp_get_theme()->get( 'Version' );
}

/**
 * Performance: Inline only critical above-the-fold + interaction-timing CSS.
 * The rest of the theme CSS ships as the combined render-blocking stylesheet
 * enqueued below (inc/asset-combine.php).
 *
 * SAFETY CONTRACT: assets/css/critical.css is theme-owned, ships in the
 * repo, and MUST never be programmatically rewritten by user-influenced
 * input. The file's rules are echoed as they are into <style>, without its
 * notes (sn_css_minify(), about 22 KB less in a page); any
 * future module that programmatically writes to critical.css would
 * inject straight into <head>. If such a
 * module is ever added, it must sanitize inputs at the WRITE site, not
 * here — strip-on-read is the wrong layer because the file is already
 * trusted-by-construction by the rest of the loader chain (Breeze
 * minification, Cloudflare edge cache, etc.).
 */
add_action( 'wp_head', function() {
	$css_file = get_theme_file_path( 'assets/css/critical.css' );
	if ( file_exists( $css_file ) ) {
		// Core's inline-style API (2026-11-10): a src-less handle carries the
		// CSS and is printed here, at priority 50, so its place in <head> does
		// not move. Core prints it as <style id="sn-critical-inline-css">.
		wp_register_style( 'sn-critical', false, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- no file, nothing to version.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- repo-shipped, theme-owned CSS file (assets/css/critical.css); trusted by construction.
		wp_add_inline_style( 'sn-critical', sn_css_minify( (string) file_get_contents( $css_file ) ) );
		wp_print_styles( 'sn-critical' );
	}
}, 50 );

/**
 * Performance: serve the modular stylesheets as ONE combined + minified
 * file (inc/asset-combine.php). Critical CSS (above) covers first paint;
 * the combined sheet fills in the rest.
 *
 * Fail-open: when the combiner returns null (a missing source, an uploads
 * folder it cannot write to, a relative url()), load the separate files in
 * cascade order: base, layout, components, responsive, article. Responsive
 * @media rules must override the layout and component defaults, and article.css
 * stays last. Keep this list in sync with sn_css_combine_sources() and with
 * add_editor_style() in inc/setup.php. The command palette's sheet is in the
 * combined file too; its own fallback is in inc/command-palette.php.
 */
add_action( 'wp_enqueue_scripts', function() {
	$combined = function_exists( 'sn_css_ensure_combined' ) ? sn_css_ensure_combined() : null;
	if ( null !== $combined ) {
		wp_enqueue_style( 'sn-styles', $combined['url'], array(), $combined['ver'] );
		// Other modules (keyboard navigation, /index, /notes, the page
		// stylesheets) declare a dependency on 'sn-components', a handle that
		// only the fallback below registers. WP_Dependencies silently drops any
		// handle whose dependency is unregistered (no <link>, only a
		// _doing_it_wrong), so it is registered here too. A false src makes it
		// a pure alias: it prints nothing and resolves dependents to sn-styles.
		wp_register_style( 'sn-components', false, array( 'sn-styles' ) );
		return;
	}
	wp_enqueue_style( 'sn-base',       get_theme_file_uri( 'assets/css/base.css' ),       array(),                  sn_asset_ver( 'assets/css/base.css' ) );
	wp_enqueue_style( 'sn-layout',     get_theme_file_uri( 'assets/css/layout.css' ),     array( 'sn-base' ),       sn_asset_ver( 'assets/css/layout.css' ) );
	// The component layer is its ordered parts (inc/components-css.php), each
	// depending on the one before. The LAST part is 'sn-components', the
	// handle every other sheet depends on, so the whole layer loads first.
	$sn_parts = sn_components_css_parts();
	$sn_prev  = 'sn-layout';
	foreach ( $sn_parts as $sn_i => $sn_rel ) {
		$sn_handle = count( $sn_parts ) - 1 === $sn_i ? 'sn-components' : 'sn-components-' . ( $sn_i + 1 );
		wp_enqueue_style( $sn_handle, get_theme_file_uri( $sn_rel ), array( $sn_prev ), sn_asset_ver( $sn_rel ) );
		$sn_prev = $sn_handle;
	}
	wp_enqueue_style( 'sn-responsive', get_theme_file_uri( 'assets/css/responsive.css' ), array( 'sn-components' ), sn_asset_ver( 'assets/css/responsive.css' ) );
	wp_enqueue_style( 'sn-article',    get_theme_file_uri( 'assets/css/article.css' ),    array( 'sn-responsive' ), sn_asset_ver( 'assets/css/article.css' ) );
}, 10 );

/**
 * Performance: Preload critical font files.
 */
add_action( 'wp_head', function() {
	// theme-color and the theme's favicon links come from inc/dark-mode.php only,
	// so no second value can disagree. v11.13.0 moved them there: a single
	// brand-red bar read as a notification, and a single near-black icon could
	// not be seen on a dark tab strip.
	// The first face of each font role: theme.json lists the Latin letters first.
	// Of its files the .woff2 one, which core puts first in the @font-face rule.
	$fonts = sn_theme_served_fonts();
	$files = array();
	foreach ( array( 'heading', 'body' ) as $role ) {
		$src     = (array) ( $fonts[ $role ]['fontFace'][0]['src'] ?? '' );
		$files[] = (string) current( preg_grep( '/\.woff2$/', $src ) ?: $src );
	}
	foreach ( array_unique( array_filter( $files ) ) as $file ) {
		$url = str_starts_with( $file, 'file:./' ) ? get_theme_file_uri( substr( $file, 7 ) ) : $file;
		echo '<link rel="preload" href="' . esc_url( $url ) . '" as="font" type="' . esc_attr( 'font/' . pathinfo( (string) wp_parse_url( $file, PHP_URL_PATH ), PATHINFO_EXTENSION ) ) . '" crossorigin>' . "\n";
	}
}, 1 );

/*
 * No hand-printed @font-face: core prints theme.json's fontFace entries inline
 * in <head> through wp_print_font_faces(), at the URLs the preloads above name.
 */

/**
 * Performance: inline the navigation block's stylesheet with the rest of
 * core's block CSS.
 *
 * On a block theme core inlines each block's stylesheet, smallest first, up
 * to the byte budget `styles_inline_size_limit` exposes (40,000 since 6.9;
 * wp_maybe_inline_styles() in wp-includes/script-loader.php). The navigation
 * sheet is 20,776 bytes and the base set measured 23,363 on the home page and
 * 21,580 on a Note (2026-09-20), so it was the one sheet that overflowed the
 * budget and fell out to a render-blocking <link>, the request 10.38.1 saw
 * poisoned at the edge and papered over with a copy of core's rules in
 * critical.css. At 64 KB every measured page inlines it; there is no nav
 * request left to drop, and the copy is gone.
 */
add_filter( 'styles_inline_size_limit', static fn() => 65536 );

/**
 * v9.3.0: footnote hover-popover progressive enhancement.
 *
 * Only loads on single-note posts where core/footnotes might appear.
 * Footnotes work without this JS via WP's default scroll-to-footnote
 * behavior; this module adds a hover-preview so readers don't lose
 * their reading position. Mobile / coarse pointer: the JS itself
 * detects + skips early.
 */
add_action( 'wp_enqueue_scripts', function() {
	if ( is_singular( SN_THEME_NOTE_TYPES ) ) {
		wp_enqueue_script(
			'sn-footnotes-popover',
			get_theme_file_uri( 'assets/js/footnotes-popover.js' ),
			array(),
			sn_asset_ver( 'assets/js/footnotes-popover.js' ),
			array( 'in_footer' => true, 'strategy' => 'defer' )
		);
	}
}, 30 );

/**
 * v9.10.0: print / save-as-PDF stylesheet for single posts + pages.
 *
 * Enqueued with media="print" so it only applies when the reader prints
 * or saves a single note/page as PDF — it never affects on-screen render.
 * Strips chrome (header/footer/nav/share/skip-link), forces black-on-white,
 * and reveals external link URLs inline. Singular-only so list/archive
 * views (which print poorly anyway) are left to the browser default.
 *
 * Named (not an anonymous closure) so the conditional wiring is testable —
 * see tests/print-styles.php.
 */
function sn_enqueue_print_styles() {
	if ( is_singular( array( ...SN_THEME_NOTE_TYPES, 'page' ) ) ) {
		wp_enqueue_style(
			'sn-print',
			get_theme_file_uri( 'assets/css/print.css' ),
			array(),
			sn_asset_ver( 'assets/css/print.css' ),
			'print'
		);
	}
}
add_action( 'wp_enqueue_scripts', 'sn_enqueue_print_styles', 30 );

/**
 * v9.10.0: copy-permalink + native Web Share progressive enhancement.
 *
 * REGISTERED, not enqueued (#384). blocks/note-share/block.json names this
 * handle as its `viewScript`, and core enqueues a block's view script when
 * the block renders (wp-includes/class-wp-block.php, render()), so the
 * script loads wherever the block sits in a template: parts/post-closing.html,
 * which templates/single.html carries for every singular it serves. That
 * is notes, and any singular with no template of its own (attachment pages
 * today); there the block's render callback (inc/post-share.php) returns ''
 * and core still enqueues the handle, and the script no-ops without its
 * row. The `is_singular( 'post' )` gate that used to live here repeated
 * the renderer's predicate; the manifest is the one place the dependency
 * is declared now.
 * The share buttons are server-rendered and inert without this JS: the
 * script wires clipboard copy and reveals the native SHARE button when
 * navigator.share exists. Footer so it never blocks first paint.
 *
 * Named (not an anonymous closure) so the wiring is testable
 * (tests/block-view-scripts.php pins the handle, its arguments and the
 * absence of any page gate).
 */
function sn_register_note_share() {
	sn_copy_register();
	wp_register_script(
		'sn-note-share',
		get_theme_file_uri( 'assets/js/note-share.js' ),
		array( 'sn-copy' ),
		sn_asset_ver( 'assets/js/note-share.js' ),
		// Deferred (2026-11-22): the script has no inline dependent; a blocking
		// dependent made core print sn-copy blocking too.
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);
}
add_action( 'init', 'sn_register_note_share' );

/**
 * v9.13.0: discography click-to-play lazy Spotify embed (/music only).
 *
 * The [sn_discography] timeline (inc/discography-render.php) renders no Spotify
 * iframe: the cover of a playable release (.sn-disco-cover-wrap) is a button,
 * and this script puts the embed in it on demand. Loaded only on the /music
 * Page where the shortcode lives, footer + deferred so it never blocks
 * first paint. The timeline is fully usable without it (the Credits link
 * + the page's Muso CTA still work) — pure progressive enhancement.
 *
 * Named (not an anonymous closure) so the conditional wiring is testable —
 * mirrors sn_enqueue_print_styles above.
 */
function sn_enqueue_discography() {
	// /musica/ (the Spanish page, paired by the plugin) carries the same timeline.
	// sn_lang_is_page() means the top-level page; a bare is_page( 'music' ) is
	// also true on /services/music/, which shares the slug.
	if ( function_exists( 'sn_lang_is_page' ) ? sn_lang_is_page( 'music' ) : is_page( 'music' ) ) {
		wp_enqueue_script(
			'sn-discography',
			get_theme_file_uri( 'assets/js/discography.js' ),
			array(),
			sn_asset_ver( 'assets/js/discography.js' ),
			array( 'in_footer' => true, 'strategy' => 'defer' )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'sn_enqueue_discography', 30 );

/**
 * In-article TOC smooth-scroll and focus (single notes). The reading-progress
 * indicator is the CSS tuning dial now (inc/article-toc.php); this script no
 * longer draws a bar.
 *
 * Loaded only on single posts, footer + deferred so it never blocks first
 * paint. The script self-gates on the presence of the server-rendered
 * <nav class="sn-article-toc"> (inc/article-toc.php). Pure progressive enhancement: the TOC and its anchor
 * links work with this script absent. Named (not a closure) and mirrors
 * sn_enqueue_discography above.
 */
function sn_enqueue_article_toc() {
	if ( is_singular( SN_THEME_NOTE_TYPES ) ) {
		sn_copy_register(); // the section links copy (2026-10-31).
		wp_enqueue_script(
			'sn-article-toc',
			get_theme_file_uri( 'assets/js/article-toc.js' ),
			array( 'sn-copy' ),
			sn_asset_ver( 'assets/js/article-toc.js' ),
			array( 'in_footer' => true, 'strategy' => 'defer' )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'sn_enqueue_article_toc', 30 );
