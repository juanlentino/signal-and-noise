<?php
/**
 * Signal & Noise — speculative loading tuning (WP 6.8+ Speculation Rules API).
 *
 * This filter is the FALLBACK, never the override (2026-12-16). The companion
 * plugin (signal-and-noise-tools, inc/speculation-rules.php) owns the choice:
 * its sn_speculation_configuration() reads the owner's
 * perf.speculative_loading switch and returns prerender/moderate when it is on,
 * core's own configuration when it is off. While that callback is registered
 * on the filter the theme returns what it was given, so the switch decides.
 * Before this the theme set its value after the plugin's and the off position
 * did nothing on the front end. The check runs when the filter runs, not when
 * this file loads, and does not depend on which of the two registered first.
 *
 * Without the plugin, the theme behaves as it always has. When speculative
 * loading is enabled at all (pretty permalinks, logged out), core sets mode
 * and eagerness to 'auto' (wp_get_speculation_rules_configuration() in
 * wp-includes/speculative-loading.php). 'auto' resolves to prefetch and
 * conservative, unless the host sets WP_SPECULATIVE_LOADING_DEFAULT_MODE or
 * WP_SPECULATIVE_LOADING_DEFAULT_EAGERNESS in wp-config. This filter sets
 * 'prerender'/'moderate' explicitly, which core says takes precedence over
 * those host defaults, so a note hovered on the index is rendered before the
 * click, not just prefetched. The constants are a host knob outside this repo.
 *
 * The block core prints is pinned by hash in the edge policy (docs/CSP.md), so
 * a change to what this filter returns is a change to that hash:
 * tests/speculation-defers-to-plugin.php pins the bytes for all three states.
 *
 * `null` must be passed through unchanged: it means speculative loading is
 * disabled (logged-in user, no pretty permalinks, or another filter callback
 * already opted the site out), and this module has no business turning it
 * back on.
 *
 * No href-exclude list is needed: pagination and search are both
 * query-string URLs, and under pretty permalinks core already excludes
 * every URL with a query string (`/*\?(.+)`, see
 * wp-includes/speculative-loading.php). `/notes` paginates with `?paged=N`
 * — a query string, already covered — and in URLPattern syntax an
 * unescaped `?` is the optional modifier, not a literal, so a hand-rolled
 * `/notes/page/*` or `/notes/?s=*` entry would be either redundant or wrong.
 *
 * @package SignalNoise
 * @since 13.1.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * wp_speculation_rules_configuration: prefetch/conservative → prerender/moderate,
 * unless the plugin's own callback is on the filter: then the value passes through.
 *
 * @param array<string, string>|null $config Associative array with 'mode' and
 *                                            'eagerness' keys, or null if
 *                                            speculative loading is disabled.
 * @return array<string, string>|null
 */
function sn_speculation_config( $config ) {
	if ( ! is_array( $config ) || false !== has_filter( 'wp_speculation_rules_configuration', 'sn_speculation_configuration' ) ) {
		return $config;
	}

	$config['mode']      = 'prerender';
	$config['eagerness'] = 'moderate';

	return $config;
}
add_filter( 'wp_speculation_rules_configuration', 'sn_speculation_config' );
