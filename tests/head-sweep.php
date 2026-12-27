<?php
/**
 * Standalone fixture tests for the <head> sweep (A4, theme v10.5.0).
 *
 * Two behaviours:
 *   1. inc/frontend-filters.php strips the legacy xmlrpc-era head links
 *      (rsd_link; wlwmanifest_link left with core in WP 6.3) via file-scope remove_action() — same
 *      mechanism as the existing wp_generator strip.
 *   2. inc/dark-mode.php emits a PAIR of <meta name="theme-color"> tags in a
 *      priority-1 wp_head closure, one per colour scheme, each pinned to the
 *      ground of the palette it describes so the two can never drift apart.
 *      (v11.13.0: was a single brand-red value emitted by
 *      inc/assets-frontend.php. Red painted the mobile browser bar the accent
 *      colour regardless of the page beneath it, which read as a notification
 *      rather than as chrome — and with a dark palette shipping, one value
 *      cannot describe two grounds.)
 *
 * Both files register at file scope (closures / bare remove_action), so the
 * harness records add_action/remove_action args and invokes the captured
 * wp_head closure directly rather than booting WP. Mirrors tests/print-styles.php.
 *
 * @since theme v10.5.0
 */

// SECURITY: Prevent web access. Test fixture, not a runtime module.
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/' );
}

// ── Recording stubs ──
$GLOBALS['__actions'] = array(); // each: [ 'hook' => , 'cb' => , 'pri' => ]
$GLOBALS['__removed'] = array(); // each: [ 'hook' => , 'cb' => ] (cb is a callable name)

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $cb = null, $pri = 10, $args = 1 ) {
		$GLOBALS['__actions'][] = array( 'hook' => $hook, 'cb' => $cb, 'pri' => $pri );
		return true;
	}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook = '', $cb = null ) {
		$GLOBALS['__filters'][] = array( 'hook' => $hook, 'cb' => $cb );
		return true;
	}
}
if ( ! function_exists( 'remove_action' ) ) {
	function remove_action( $hook, $cb, $pri = 10 ) {
		$GLOBALS['__removed'][] = array( 'hook' => $hook, 'cb' => $cb, 'pri' => $pri );
		return true;
	}
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $u ) { return str_replace( array( '"', ' ' ), array( '', '' ), (string) $u ); }
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $a ) { return htmlspecialchars( (string) $a, ENT_QUOTES ); }
}
if ( ! function_exists( 'get_theme_file_uri' ) ) {
	function get_theme_file_uri( $path = '' ) {
		return 'https://example.test/wp-content/themes/signal-and-noise/' . ltrim( $path, '/' );
	}
}
if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( $k, $v, $url ) { return $url . ( str_contains( $url, '?' ) ? '&' : '?' ) . $k . '=' . rawurlencode( (string) $v ); }
}
if ( ! function_exists( 'get_theme_file_path' ) ) {
	function get_theme_file_path( $path = '' ) {
		return realpath( __DIR__ . '/..' ) . '/' . ltrim( $path, '/' );
	}
}
if ( ! function_exists( 'wp_get_theme' ) ) {
	function wp_get_theme() {
		return new class {
			public function get( $key ) { return '10.5.0'; }
		};
	}
}
if ( ! function_exists( 'wp_enqueue_style' ) ) {
	function wp_enqueue_style() {}
}
if ( ! function_exists( 'wp_enqueue_script' ) ) {
	function wp_enqueue_script() {}
}
// v11.13.0: inc/dark-mode.php registers a shortcode and enqueues at file scope.
if ( ! function_exists( 'add_shortcode' ) ) {
	function add_shortcode( $tag, $cb ) { $GLOBALS['__shortcodes'][ $tag ] = $cb; }
}
if ( ! function_exists( 'esc_js' ) ) {
	function esc_js( $s ) { return $s; }
}
if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $s, $d = '' ) { return $s; }
}
if ( ! function_exists( 'esc_attr__' ) ) {
	function esc_attr__( $s, $d = '' ) { return $s; }
}
if ( ! function_exists( 'is_page' ) ) {
	function is_page() { return false; }
}
if ( ! function_exists( 'is_singular' ) ) {
	function is_singular() { return false; }
}

$pass = 0; $fail = 0;
function ok( $cond, $label ) {
	global $pass, $fail;
	if ( $cond ) { $pass++; echo "PASS: $label\n"; }
	else { $fail++; echo "FAIL: $label\n"; }
}

/** True if a [hook, cb] removal was recorded. */
function removed_has( $hook, $cb ) {
	foreach ( $GLOBALS['__removed'] as $r ) {
		if ( $r['hook'] === $hook && $r['cb'] === $cb ) {
			return true;
		}
	}
	return false;
}

/** Invoke every wp_head closure at a given priority, return concatenated output. */
function render_wp_head_at( $priority ) {
	$out = '';
	foreach ( $GLOBALS['__actions'] as $a ) {
		if ( 'wp_head' === $a['hook'] && (int) $a['pri'] === (int) $priority && is_callable( $a['cb'] ) ) {
			ob_start();
			call_user_func( $a['cb'] );
			$out .= ob_get_clean();
		}
	}
	return $out;
}

// ── 1. Head-link strip (inc/frontend-filters.php) ──
require __DIR__ . '/../inc/frontend-filters.php';

ok( removed_has( 'wp_head', 'wp_generator' ), 'existing wp_generator strip still present (sanity)' );
ok( removed_has( 'wp_head', 'rsd_link' ), 'A4: rsd_link (EditURI/RSD) removed from wp_head' );
// 2026.10: core stopped hooking wlwmanifest_link in WP 6.3 (and deprecated it);
// the theme requires 7.2, so removing it was dead code with a false comment.
ok( ! removed_has( 'wp_head', 'wlwmanifest_link' ), 'no dead remove_action for wlwmanifest_link (core dropped the hook in WP 6.3)' );

// The site has no comments by design, so core's "Comments Feed" head link
// advertised an empty channel on every page. The posts feed link stays.
$comments_feed_off = array_filter( $GLOBALS['__filters'] ?? array(), static fn( $f ) => 'feed_links_show_comments_feed' === $f['hook'] && '__return_false' === $f['cb'] );
ok( array() !== $comments_feed_off, 'the empty comments feed is not advertised in <head> (feed_links_show_comments_feed => __return_false)' );
$posts_feed_off = array_filter( $GLOBALS['__filters'] ?? array(), static fn( $f ) => 'feed_links_show_posts_feed' === $f['hook'] );
ok( array() === $posts_feed_off && ! removed_has( 'wp_head', 'feed_links' ), 'the posts feed link stays' );

// Emoji stays for readers (owner, 2026-09-29): the theme never unhooks core's
// emoji loader or styles, on pages or in oEmbed frames. 2026.10.9 did, for CSP
// prep, against that decision; this pin keeps it from happening a third time.
foreach ( array( 'print_emoji_detection_script', 'wp_enqueue_emoji_styles' ) as $emoji_cb ) {
	$emoji_hit = array_filter( $GLOBALS['__removed'], static fn( $r ) => $r['cb'] === $emoji_cb );
	ok( array() === $emoji_hit, "emoji stays: the theme never removes $emoji_cb" );
}

// Core's inline-style API, recorded: src-less handle, inline CSS, printed by handle.
$GLOBALS['__styles'] = array();
function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
function wp_register_style( $h, $src, $deps = array(), $ver = false ) { $GLOBALS['__styles'][ $h ] = array( 'src' => $src, 'css' => array() ); return true; }
function wp_add_inline_style( $h, $css ) { $GLOBALS['__styles'][ $h ]['css'][] = $css; return true; }
function wp_print_styles( $h = '' ) { $GLOBALS['__printed'][] = $h; echo '<style id="' . $h . '-inline-css">' . "\n" . implode( "\n", $GLOBALS['__styles'][ $h ]['css'] ?? array() ) . "\n</style>\n"; return array( $h ); }

// ── 2. theme-color meta ──
require __DIR__ . '/../inc/asset-combine.php';
require __DIR__ . '/../inc/assets-frontend.php';

require_once __DIR__ . '/lib/wp-inline-script.php';
snt_require_wp_inline_script();
$GLOBALS['__fonts'] = array( 'theme' => json_decode( (string) file_get_contents( __DIR__ . '/../theme.json' ), true )['settings']['typography']['fontFamilies'] );
$GLOBALS['__dark']  = array( 'void' => '#0B0C0D' );
/** What the site serves: two grounds that stand in no file, and the fonts of theme.json. */
function wp_get_global_settings( $path ) {
	return array(
		'color/palette'     => array( 'theme' => array( array( 'slug' => 'void', 'color' => '#ffffff' ) ), 'custom' => array( array( 'slug' => 'void', 'color' => '#FAFBFC' ) ) ),
		'custom/color/dark' => $GLOBALS['__dark'],
		'typography/fontFamilies' => $GLOBALS['__fonts'],
	)[ implode( '/', $path ) ];
}
require __DIR__ . '/../inc/abilities-diagnostics-design-tokens-helpers.php';
require __DIR__ . '/../inc/palettes.php';
require __DIR__ . '/../inc/dark-mode.php';

// 2026-11-10: one @font-face source. Core prints theme.json's fontFace through
// wp_print_font_faces(); the theme prints no hand-copied second face, and its
// preloads are the exact URLs core resolves the file:./ srcs to.
$sn_heads = '';
foreach ( array( 1, 2, 3, 5, 10, 50, 51, 99 ) as $sn_p ) { $sn_heads .= render_wp_head_at( $sn_p ); }
ok( false === stripos( $sn_heads, '@font-face' ) && false === strpos( $sn_heads, 'sn-critical-fonts' ), 'the theme prints no @font-face of its own: theme.json is the one source' );
$sn_tj = json_decode( (string) file_get_contents( __DIR__ . '/../theme.json' ), true );
$sn_url  = static fn( $src ) => str_starts_with( $src, 'file:./' ) ? get_theme_file_uri( substr( $src, 7 ) ) : $src;
$sn_srcs = array();
foreach ( $sn_tj['settings']['typography']['fontFamilies'] as $sn_fam ) {
	foreach ( $sn_fam['fontFace'] ?? array() as $sn_face ) { foreach ( (array) $sn_face['src'] as $sn_src ) { $sn_srcs[] = $sn_url( $sn_src ); } }
}
preg_match_all( '/<link rel="preload" href="([^"]+)" as="font"/', $sn_heads, $sn_pre );
/** The font preloads for a list of font families. */
function sn_font_preloads( array $families ) {
	$GLOBALS['__fonts'] = array( 'theme' => $families );
	return implode( "\n", preg_grep( '/rel="preload"/', explode( "\n", render_wp_head_at( 1 ) ) ) );
}
$sn_tag  = static fn( $url, $type = 'woff2' ) => '<link rel="preload" href="' . $url . '" as="font" type="font/' . $type . '" crossorigin>';
$sn_face = static fn( $slug, ...$src ) => array( 'slug' => $slug, 'fontFace' => array_map( static fn( $s ) => array( 'src' => $s ), $src ) );
$sn_both = $GLOBALS['__fonts']['theme'];
$sn_first = array();
foreach ( array( 'heading', 'body' ) as $sn_role ) { $sn_src = (array) ( array_column( $sn_both, null, 'slug' )[ $sn_role ]['fontFace'][0]['src'] ?? '' ); $sn_first[] = (string) current( preg_grep( '/\.woff2$/', $sn_src ) ?: $sn_src ); }
$sn_want = array_map( static fn( $src ) => $sn_tag( $sn_url( $src ), pathinfo( $src, PATHINFO_EXTENSION ) ), array_unique( array_filter( $sn_first ) ) );
ok( implode( "\n", $sn_want ) === sn_font_preloads( $sn_both ), 'one file of the first face of the heading font and of the body font in theme.json is loaded early, in this order (' . count( $sn_want ) . ')' );
ok( count( $sn_want ) === count( $sn_pre[1] ) && array() === array_diff( $sn_pre[1], $sn_srcs ), 'the whole head has these font preloads and no other, each at a URL core prints for a theme.json face' );
ok( $sn_tag( get_theme_file_uri( 'a/head.woff2' ) ) . "\n" . $sn_tag( 'https://example.org/text.woff', 'woff' ) === sn_font_preloads( array( $sn_face( 'body', 'https://example.org/text.woff', 'file:./b.woff2' ), $sn_face( 'other', 'file:./c.woff2' ), $sn_face( 'heading', array( 'file:./a/head.woff', 'file:./a/head.woff2' ) ) ) ), 'other fonts bring their own files: by role, in any order, with a full address, and the .woff2 file of a list' );
ok( $sn_tag( get_theme_file_uri( 'one.woff2' ) ) === sn_font_preloads( array( $sn_face( 'heading', 'file:./one.woff2' ), $sn_face( 'body', 'file:./one.woff2' ) ) ) && '' === sn_font_preloads( array( array( 'slug' => 'heading', 'fontFamily' => 'serif' ) ) ), 'one file for both roles is loaded once, and a font without a file not at all' );
ok( str_ends_with( sn_font_preloads( array( $sn_face( 'heading', 'https://example.org/a.woff2?x="><script>' ) ) ), ' as="font" type="font/woff2" crossorigin>' ), 'the type of a font comes from the path of its address, without the query' );
$GLOBALS['__fonts'] = array( 'theme' => $sn_both );

// 2026-11-10: critical.css goes through core's inline-style API at priority 50.
$GLOBALS['__printed'] = array();
$sn_h50 = render_wp_head_at( 50 );
ok( false === ( $GLOBALS['__styles']['sn-critical']['src'] ?? true ) && 1 === count( $GLOBALS['__styles']['sn-critical']['css'] ?? array() ), 'critical.css is a src-less handle with one inline style' );
ok( array( 'sn-critical' ) === $GLOBALS['__printed'] && false !== strpos( $sn_h50, '<style id="sn-critical-inline-css">' ), 'and it is printed by handle at priority 50, where the raw tag was' );
ok( false === strpos( (string) file_get_contents( __DIR__ . '/../inc/assets-frontend.php' ), '<style id="sn-critical-inline">' ), 'no raw <style> echo is left' );
$sn_file = (string) file_get_contents( __DIR__ . '/../assets/css/critical.css' );
$sn_css  = (string) ( $GLOBALS['__styles']['sn-critical']['css'][0] ?? '' );
ok( false !== strpos( $sn_file, '/*' ) && false === strpos( $sn_css, '/*' ) && sn_css_minify( $sn_file ) === $sn_css, 'a page gets the opening styles without the notes of their file' );

$head1 = strtolower( render_wp_head_at( 1 ) );
ok( strpos( $head1, 'name="theme-color"' ) !== false, 'A4: <meta name="theme-color"> emitted in priority-1 wp_head closure' );
ok( substr_count( $head1, 'name="theme-color"' ) === 2, 'A4: TWO theme-color metas — one per colour scheme' );
ok( strpos( $head1, 'media="(prefers-color-scheme: light)"' ) !== false, 'A4: the light variant is scheme-scoped' );
ok( strpos( $head1, 'media="(prefers-color-scheme: dark)"' ) !== false, 'A4: the dark variant is scheme-scoped' );

// ONE icon set, from assets/brand/. The SVG favicon inverts on the
// OS scheme by itself (its own prefers-color-scheme rule), so there is no
// light/dark pair to offer and the pins below assert the single-set shape
// — exactly one SVG icon, one .ico fallback, one opaque apple-touch-icon.
ok( 1 === preg_match_all( '/<link rel="icon"[^>]*type="image\/svg\+xml"/', $head1 ), 'A4: exactly one SVG favicon link' );
ok( strpos( $head1, 'assets/brand/favicon.svg' ) !== false, 'A4: it is the brand tile' );
ok( 1 === preg_match_all( '/<link rel="icon"[^>]*sizes="any"/', $head1 ), 'A4: exactly one .ico fallback' );
ok( 1 === substr_count( $head1, 'rel="apple-touch-icon"' ), 'A4: exactly one apple-touch-icon' );
ok( strpos( $head1, 'assets/brand/apple-touch-icon.png' ) !== false, 'A4: and it is the opaque brand PNG' );
ok( strpos( $head1, 'favicon-32' ) === false && strpos( $head1, 'app-icon-180' ) === false,
	'A4: the old light/dark PNG pairs are no longer emitted (a second set would compete)' );
// The SVG link comes FIRST: browsers that understand SVG icons take the first
// usable candidate, and the .ico must not shadow it.
ok( strpos( $head1, 'favicon.svg' ) < strpos( $head1, 'favicon.ico' ), 'A4: the SVG icon is listed before the .ico fallback' );
ok( 3 === preg_match_all( '/assets\/brand\/(?:favicon\.svg|favicon\.ico|apple-touch-icon\.png)\?ver=[^"]+/', $head1 ), 'A4: all three icon URLs carry ?ver= (a favicon cache is keyed on the URL and outlives page purges)' );

// ── 3. Each meta is the GROUND the site serves on its side ──
// The stub at the top serves two grounds that no file has: the light one as the
// saved copy of a look, the dark one from settings.custom.color.dark.
ok( strpos( $head1, 'content="#fafbfc" media="(prefers-color-scheme: light)"' ) !== false,
	'the light theme-color is the served `void`, the saved copy before theme.json' );
ok( strpos( $head1, 'content="#0b0c0d" media="(prefers-color-scheme: dark)"' ) !== false,
	'the dark theme-color is settings.custom.color.dark.void' );
foreach ( array( 'missing' => array(), 'not hex' => array( 'void' => 'rgb(1 2 3)' ) ) as $sn_what => $GLOBALS['__dark'] ) {
	preg_match_all( '/<meta name="theme-color"[^>]*>/', strtolower( render_wp_head_at( 1 ) ), $sn_meta );
	ok( array( '<meta name="theme-color" content="#fafbfc" media="(prefers-color-scheme: light)">' ) === $sn_meta[0], "a dark ground that is $sn_what gives no dark theme-color, and the light one stays" );
}

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
