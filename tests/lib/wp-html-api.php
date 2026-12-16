<?php
/**
 * Load WordPress's HTML API (WP_HTML_Tag_Processor) into a standalone suite.
 *
 * NOT a suite - tests/run.sh globs tests/*.php non-recursively, so nothing in
 * tests/lib/ is swept. Since #383 the four rewrite modules (inc/article-toc.php,
 * inc/note-link-previews.php, inc/blocks-view-transitions.php and the oEmbed
 * filter in inc/frontend-filters.php) read and write rendered markup through
 * core's own HTML API, and a suite that stubs its own WordPress has no
 * WordPress to load that class from. This resolves wp-includes/html-api the way
 * the plugin's tests/openstation-host.php does: SNT_WP_HTML_API=<dir> first
 * (tools/fetch-wp-test-core.sh fetches the files from wordpress-develop at
 * the branch the theme runs against; ci.yml runs it and exports this), then a normally installed theme
 * (wp-content/themes/<theme>/tests is four levels below the WordPress root).
 *
 * A suite that cannot load the API MUST NOT be green over an empty group:
 * every behavioural pin in those four suites runs through the processor, so
 * with nothing loaded there is nothing to assert. snt_require_wp_html_api()
 * therefore prints the fix and a RED summary line and exits; tests/run.sh
 * reads the summary line, and "0 passed, 1 failed" is what a missing
 * WordPress looks like, locally and in CI alike.
 */

// The globals the processor reaches for. Each is guarded so a suite that
// carries its own stub keeps it; these are the shapes core has.
if ( ! function_exists( '__' ) ) {
	function __( $s, $d = null ) { return $s; }
}
if ( ! function_exists( '_doing_it_wrong' ) ) {
	// Loud on purpose: the processor calls this only on misuse (a bad
	// attribute name, an unknown bookmark, a seek storm), none of which a
	// green pin should be able to hide.
	function _doing_it_wrong( $f, $m, $v ) { throw new RuntimeException( "$f: $m ($v)" ); }
}
if ( ! function_exists( 'wp_has_noncharacters' ) ) {
	function wp_has_noncharacters( string $text ): bool { return false; }
}
if ( ! function_exists( 'wp_kses_uri_attributes' ) ) {
	function wp_kses_uri_attributes() { return array( 'href', 'src', 'action', 'formaction', 'cite', 'longdesc', 'usemap', 'profile', 'xmlns' ); }
}
if ( ! function_exists( 'esc_url' ) ) {
	// set_attribute() passes a URI attribute (src, href) through esc_url(),
	// whose display step is wp_kses_normalize_entities() then '&amp;' to
	// '&#038;': together they turn a bare '&' into '&#038;'. That is the byte
	// the live src carries, so the stub says the same and a pin on it is a
	// pin on what ships, not on the stub.
	function esc_url( $url ) { return str_replace( '&', '&#038;', (string) $url ); }
}

/**
 * WordPress's html-api directory, or '' when this machine has none.
 *
 * @return string
 */
function snt_wp_html_api_dir() {
	$candidates = array();
	$env        = getenv( 'SNT_WP_HTML_API' );
	if ( is_string( $env ) && '' !== $env ) {
		$candidates[] = rtrim( $env, '/' );
	}
	// A normally-installed theme: wp-content/themes/<theme>/tests, up four.
	$candidates[] = dirname( __DIR__, 5 ) . '/wp-includes/html-api';
	foreach ( $candidates as $dir ) {
		if ( is_file( $dir . '/class-wp-html-tag-processor.php' ) ) {
			return $dir;
		}
	}
	return '';
}

/**
 * Load the API, or end the suite RED with the fix printed.
 */
function snt_require_wp_html_api() {
	if ( class_exists( 'WP_HTML_Tag_Processor', false ) ) {
		return;
	}
	$dir = snt_wp_html_api_dir();
	if ( '' === $dir ) {
		echo "FAIL: WordPress's wp-includes/html-api is not on this machine, so every rewrite pin below would assert nothing.\n";
		echo "      Fetch it: bash tools/fetch-wp-test-core.sh <dir>, then export SNT_WP_HTML_API=<dir>/html-api.\n";
		echo "\nResult: 0 passed, 1 failed.\n";
		exit( 1 );
	}
	require_once dirname( $dir ) . '/class-wp-token-map.php';
	require_once $dir . '/class-wp-html-span.php';
	require_once $dir . '/class-wp-html-text-replacement.php';
	require_once $dir . '/class-wp-html-attribute-token.php';
	require_once $dir . '/html5-named-character-references.php';
	require_once $dir . '/class-wp-html-decoder.php';
	require_once $dir . '/class-wp-html-tag-processor.php';
}

/**
 * What a browser would build from $html: every token as (type, name, closer?,
 * attributes sorted by name with DECODED values, decoded text). Two markups
 * with the same shape paint the same DOM whatever their attribute order or
 * escaping form, which is the identical-output proof for a port whose bytes
 * may legally move (set_attribute() places a new attribute after the tag name
 * and encodes the value itself).
 *
 * @param string $html
 * @return array<int, array<string, mixed>>
 */
function snt_html_shape( $html ) {
	$shape = array();
	$tags  = new WP_HTML_Tag_Processor( (string) $html );
	while ( $tags->next_token() ) {
		$token = array(
			'type'   => $tags->get_token_type(),
			'name'   => $tags->get_token_name(),
			'closer' => $tags->is_tag_closer(),
			'text'   => $tags->get_modifiable_text(),
		);
		if ( '#tag' === $token['type'] && ! $token['closer'] ) {
			$attrs = array();
			foreach ( (array) $tags->get_attribute_names_with_prefix( '' ) as $name ) {
				$attrs[ $name ] = $tags->get_attribute( $name );
			}
			ksort( $attrs );
			$token['attrs'] = $attrs;
		}
		$shape[] = $token;
	}
	return $shape;
}

/**
 * Load core's Interactivity API server-side processor on top of the HTML
 * API, or end the suite RED. Lives beside the html-api directory in a
 * WordPress checkout and in the CI fetch (`interactivity-api/`).
 */
function snt_require_wp_interactivity_api() {
	if ( class_exists( 'WP_Interactivity_API', false ) ) {
		return;
	}
	snt_require_wp_html_api();
	$dir = dirname( snt_wp_html_api_dir() ) . '/interactivity-api';
	if ( ! is_file( $dir . '/class-wp-interactivity-api.php' ) ) {
		echo "FAIL: WordPress's wp-includes/interactivity-api is not beside the html-api on this machine, so the directive pins below would assert nothing.\n";
		echo "      Fetch them next to html-api: bash tools/fetch-wp-test-core.sh <dir>.\n";
		echo "\nResult: 0 passed, 1 failed.\n";
		exit( 1 );
	}
	// Core 7.1 calls PHP 8.5's array_first()/array_last() and ships them in
	// wp-includes/compat.php, which nothing here loads. Core's own bodies,
	// guarded: on 8.5 the natives win. (Caught by the PHP 8.4 production-parity
	// job; a local 8.5 masks it.)
	if ( ! function_exists( 'array_first' ) ) {
		function array_first( array $array ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.arrayFound
			foreach ( $array as $value ) { return $value; }
			return null;
		}
	}
	if ( ! function_exists( 'array_last' ) ) {
		function array_last( array $array ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.arrayFound
			return empty( $array ) ? null : $array[ array_key_last( $array ) ];
		}
	}
	// Core 7.2's directives processor (data-wp-text and friends) also calls
	// PHP 8.4's array_find(); compat.php has carried it since 6.8. Core's body,
	// guarded the same way. (CI's 8.3 jobs lack it; 7.1 never called it here.)
	if ( ! function_exists( 'array_find' ) ) {
		function array_find( array $array, callable $callback ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.arrayFound
			foreach ( $array as $key => $value ) {
				if ( $callback( $value, $key ) ) {
					return $value;
				}
			}
			return null;
		}
	}
	// The directives processor calls one static of the full HTML Processor,
	// is_void(), which sits in a 6,500-line class with its own dependency
	// tree. This is that one method, its list verbatim from core 7.2.0
	// (class-wp-html-processor.php, unchanged since 7.1), guarded so a real checkout wins.
	if ( ! class_exists( 'WP_HTML_Processor', false ) ) {
		class WP_HTML_Processor {
			public static function is_void( $tag_name ): bool {
				return in_array( strtoupper( (string) $tag_name ), array( 'AREA', 'BASE', 'BASEFONT', 'BGSOUND', 'BR', 'COL', 'EMBED', 'FRAME', 'HR', 'IMG', 'INPUT', 'KEYGEN', 'LINK', 'META', 'PARAM', 'SOURCE', 'TRACK', 'WBR' ), true );
			}
		}
	}
	require_once $dir . '/class-wp-interactivity-api-directives-processor.php';
	require_once $dir . '/class-wp-interactivity-api.php';
	require_once $dir . '/interactivity-api.php';
}

/**
 * Load core's speculative loading (WP_Speculation_Rules, its URL pattern
 * prefixer and wp_get_speculation_rules()), or end the suite RED. These sit in
 * wp-includes itself, beside html-api/, in a WordPress checkout and in the CI
 * fetch. The suite stubs the WordPress functions they call.
 */
function snt_require_wp_speculation_rules() {
	if ( class_exists( 'WP_Speculation_Rules', false ) ) {
		return;
	}
	$dir = snt_wp_html_api_dir();
	$dir = '' === $dir ? '' : dirname( $dir );
	if ( '' === $dir || ! is_file( $dir . '/class-wp-speculation-rules.php' ) ) {
		echo "FAIL: WordPress's wp-includes/class-wp-speculation-rules.php is not on this machine, so the emitted rules below would assert nothing.\n";
		echo "      Fetch it: bash tools/fetch-wp-test-core.sh <dir>, then export SNT_WP_HTML_API=<dir>/html-api.\n";
		echo "\nResult: 0 passed, 1 failed.\n";
		exit( 1 );
	}
	require_once $dir . '/class-wp-speculation-rules.php';
	require_once $dir . '/class-wp-url-pattern-prefixer.php';
	require_once $dir . '/speculative-loading.php';
}

/**
 * Load core's feed functions (wp_get_feed_namespaces() and the 7.2
 * wp_feed_namespaces filter), or end the suite RED. feed.php sits in
 * wp-includes itself, beside html-api/. The suite stubs what it calls.
 */
function snt_require_wp_feed() {
	if ( function_exists( 'wp_get_feed_namespaces' ) ) {
		return;
	}
	$dir = snt_wp_html_api_dir();
	$dir = '' === $dir ? '' : dirname( $dir );
	if ( '' === $dir || ! is_file( $dir . '/feed.php' ) ) {
		echo "FAIL: WordPress's wp-includes/feed.php is not on this machine, so the namespace pins below would assert nothing.\n";
		echo "      Fetch it: bash tools/fetch-wp-test-core.sh <dir>, then export SNT_WP_HTML_API=<dir>/html-api.\n";
		echo "\nResult: 0 passed, 1 failed.\n";
		exit( 1 );
	}
	require_once $dir . '/feed.php';
}
