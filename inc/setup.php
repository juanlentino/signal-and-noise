<?php
/**
 * Signal & Noise — Theme setup.
 *
 * Editor styles, the [current_year] shortcode, and an empty [sn_reading_path]
 * for a site without the plugin. The global render_block filter that once
 * re-resolved [current_year] is gone (#389): core runs do_shortcode() on a
 * template part's raw markup before do_blocks() (wp-includes/blocks.php,
 * _wp_apply_block_content_filters), so the filter never found [current_year]
 * on the front end. The footer line is a signal-noise/site-field binding now
 * (inc/block-bindings.php).
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/components-css.php'; // sn_components_css_parts(): the editor loads the component layer in cascade order.

/**
 * Theme setup: register editor styles to match the frontend cascade.
 *
 * i18n bootstrap intentionally absent — see v8.1.1 hygiene pass:
 * single-author surface, no translation files will ever be produced,
 * and the prior `load_theme_textdomain()` call pointed at a non-existent
 * directory. The `Text Domain: signal-noise` header in style.css is
 * retained as passive metadata.
 */
function signal_noise_after_setup_theme() {
	// Editor styles — same modular stylesheets used on the public side, in
	// the same cascade order. Keep this list in sync with the wp_enqueue
	// chain in inc/assets-frontend.php and sn_css_combine_sources().
	add_editor_style( array_merge( array(
		'assets/css/base.css',
		'assets/css/layout.css',
	), sn_components_css_parts(), array(
		'assets/css/critical.css',
		'assets/css/responsive.css',
		// v10.49.0: the article back half moved from critical.css to
		// article.css. The pull-quote block's frame is still in it, so without
		// it that block renders unstyled in the editor canvas; the sidenote's
		// rules ship with the block since #391 (block.json `style`, which
		// core enqueues in the canvas on enqueue_block_assets). Last, matching
		// its combined-cascade position.
		'assets/css/article.css',
	) ) );

	// Title tag emission — required by WP core's _wp_render_title_tag()
	// to take over <title> rendering after The SEO Framework is
	// deactivated (Phase 13 TSF cutover, companion plugin v2.0.0).
	// Block themes don't auto-declare this; verified against
	// wp-includes/theme.php on trunk. Without this, deactivating TSF
	// would leave the page with no <title> tag at all.
	add_theme_support( 'title-tag' );

	// The theme draws the notes in Spanish (inc/notes-es.php): their list and
	// the page of one. The companion plugin asks before it publishes them.
	add_theme_support( 'sn-notes-in-spanish' );
	// And the Pages, the tags of the notes and their feed (inc/pages-es.php,
	// inc/essay-es.php, inc/notes-es-tags.php).
	add_theme_support( 'sn-pages-in-spanish' );
}
add_action( 'after_setup_theme', 'signal_noise_after_setup_theme' );

/**
 * Shortcode: [current_year]
 *
 * Uses wp_date() (not date()) so the year respects the WordPress site
 * timezone setting, not the server timezone. On a US-hosted WordPress
 * configured with a non-US timezone, plain date() can disagree with
 * wp_date() for a few hours each year around 2026-12-31 / 2027-01-01.
 */
function signal_noise_current_year() {
	return wp_date( 'Y' );
}
add_shortcode( 'current_year', 'signal_noise_current_year' );

/**
 * The reading-path slot of templates/single.html is empty without the plugin:
 * [sn_reading_path] prints nothing unless the plugin has registered it.
 */
add_action( 'init', static function () {
	if ( ! shortcode_exists( 'sn_reading_path' ) ) {
		add_shortcode( 'sn_reading_path', '__return_empty_string' );
	}
}, 99 );
