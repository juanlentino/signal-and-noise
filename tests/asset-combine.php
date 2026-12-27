<?php
/**
 * Standalone fixture tests for inc/asset-combine.php (v10.21.6).
 *
 * Covers the combined-stylesheet builder:
 *   - sn_css_minify(): strips comments, collapses whitespace, trims around
 *     braces/semicolons, drops trailing semicolons — and PRESERVES calc()
 *     operator spacing (removing spaces around calc's +/- breaks the value).
 *   - sn_css_combine_signature(): non-null when all sources exist, null when
 *     any source is missing, changes when a source's mtime changes.
 *   - sn_css_ensure_combined(): builds uploads/sn-css/sn-styles-<hash>.css
 *     with every source minified IN CASCADE ORDER; returns url + ver.
 *   - Relative url() guard: a source with a relative url() aborts the combine
 *     (null → callers fall back to separate files) — moving CSS to uploads/
 *     would break relative references, so fail open until a rewriter exists.
 *   - Idempotency: an existing target file is never rewritten.
 *   - Cleanup: stale sn-styles-*.css siblings are removed after a build.
 *
 * Run: php tests/asset-combine.php
 *
 * @since theme v10.21.6
 */

// SECURITY: Prevent web access. CLI / WP-CLI only.
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}

define( 'ABSPATH', '/' );

// ─── WP stubs ─────────────────────────────────────────────────────────
$GLOBALS['__test_root'] = sys_get_temp_dir() . '/sn-asset-combine-' . getmypid();
if ( ! function_exists( 'get_theme_file_path' ) ) {
	function get_theme_file_path( $rel ) { return $GLOBALS['__test_root'] . '/theme/' . ltrim( $rel, '/' ); }
}
if ( ! function_exists( 'wp_upload_dir' ) ) {
	function wp_upload_dir() {
		return array(
			'basedir' => $GLOBALS['__test_root'] . '/uploads',
			'baseurl' => 'https://juanlentino.com/wp-content/uploads',
			'error'   => false,
		);
	}
}
if ( ! function_exists( 'wp_mkdir_p' ) ) {
	function wp_mkdir_p( $dir ) { return is_dir( $dir ) || mkdir( $dir, 0777, true ); }
}

require_once __DIR__ . '/../inc/asset-combine.php';

// ─── Fixture setup ────────────────────────────────────────────────────
$css_dir = $GLOBALS['__test_root'] . '/theme/assets/css';
mkdir( $css_dir, 0777, true );
$fixtures = array(
	'base.css'            => "/* base comment */\nbody {\n\tcolor : red ;\n}\n.grain { background-image: url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'/%3E%3Crect filter='url(%23noise)'/%3E%3C/svg%3E\"); }\n.ref { filter: url(#blur-me); }\n",
	'layout.css'          => ".grid {\n  width: calc(100% - 20px);\n}\n",
	'components.css'      => "/* big\n multiline\n comment */\n.card { margin : 0 ; }\n.icon { mask: url('data:image/svg+xml;utf8,<svg/>'); }\n.hero { background: url(\"https://juanlentino.com/x.png\"); }\n.badge { background: url('/wp-content/uploads/y.png'); }\n",
	'responsive.css'      => "@media (max-width: 600px) {\n  .card { margin: 4px; }\n}\n",
	'command-palette.css' => ".sn-cmdk {\n  display: none;\n}\n",
	// v10.49.0: the REAL article stylesheet (the single-note back half moved out
	// of critical.css). Copied verbatim so the combined-output assertion below
	// exercises the actual shipped rules, not a stand-in.
	'article.css'         => (string) file_get_contents( __DIR__ . '/../assets/css/article.css' ),
);
// 2026-10-31: the component layer is its ordered parts. The old components.css
// fixture goes into the FIRST part; the second carries one rule so the test can
// see two parts minified as one unit; the rest are empty files.
$sn_parts = sn_components_css_parts();
$fixtures[ basename( $sn_parts[0] ) ] = $fixtures['components.css'];
$fixtures[ basename( $sn_parts[1] ) ] = ".part-two { color : blue ; }\n";
unset( $fixtures['components.css'] );
foreach ( array_slice( $sn_parts, 2 ) as $sn_rel ) {
	$fixtures[ basename( $sn_rel ) ] = '';
}
foreach ( $fixtures as $name => $css ) {
	file_put_contents( $css_dir . '/' . $name, $css );
}

$pass = 0;
$fail = 0;
function ac_eq( $e, $a, $msg ) {
	global $pass, $fail;
	if ( $e === $a ) { $pass++; echo "  PASS: $msg\n"; }
	else { $fail++; echo "  FAIL: $msg\n    Expected: " . var_export( $e, true ) . "\n    Actual:   " . var_export( $a, true ) . "\n"; }
}
function ac_true( $c, $msg ) {
	global $pass, $fail;
	if ( $c ) { $pass++; echo "  PASS: $msg\n"; } else { $fail++; echo "  FAIL: $msg\n"; }
}
function ac_reset_memo() { unset( $GLOBALS['sn_css_combined_memo'] ); }

// ─── Test 1: minifier ─────────────────────────────────────────────────
echo "\nTest 1: sn_css_minify basics\n";
$min = sn_css_minify( "/* gone */\n.a {\n\tcolor : red ;\n}\n\n.b{margin:calc(100% - 20px);}" );
ac_true( false === strpos( $min, '/*' ), 'comments stripped' );
ac_true( false === strpos( $min, '  ' ), 'whitespace runs collapsed' );
ac_true( false === strpos( $min, ';}' ), 'trailing semicolons dropped' );
ac_true( false !== strpos( $min, 'calc(100% - 20px)' ), 'calc() operator spacing preserved' );
ac_true( false !== strpos( $min, '.a{' ), 'space trimmed around braces' );

// ─── Test 2: signature presence + mtime sensitivity ───────────────────
echo "\nTest 2: signature\n";
$sig1 = sn_css_combine_signature();
ac_true( is_string( $sig1 ) && 12 === strlen( $sig1 ), 'signature is a 12-char hash when all sources exist' );
touch( $css_dir . '/layout.css', time() + 60 );
clearstatcache();
$sig2 = sn_css_combine_signature();
ac_true( is_string( $sig2 ) && $sig2 !== $sig1, 'signature changes when a source mtime changes' );

// ─── Test 3: build + content order + envelope ─────────────────────────
echo "\nTest 3: ensure_combined builds the file\n";
ac_reset_memo();
$info = sn_css_ensure_combined();
ac_true( is_array( $info ) && isset( $info['url'], $info['ver'], $info['file'] ), 'returns file/url/ver envelope' );
ac_eq( $sig2, is_array( $info ) ? $info['ver'] : null, 'ver equals the signature' );
$built = is_array( $info ) ? (string) file_get_contents( $info['file'] ) : '';
$order_ok = true;
$last     = -1;
foreach ( array( 'body{', '.grid{', '.card{', '@media (max-width: 600px)', '.sn-cmdk{', '.sn-post-frontmatter{' ) as $needle ) {
	$at = strpos( $built, $needle );
	if ( false === $at || $at < $last ) { $order_ok = false; break; }
	$last = $at;
}
ac_true( $order_ok, 'all six sources present in cascade order (base → layout → components → responsive → palette → article LAST)' );
ac_true( false === strpos( $built, 'base comment' ), 'sources are minified in the combined file' );
ac_eq( 1, substr_count( $built, '/* assets/css/components-* */' ), 'the component parts are labeled ONCE, as one unit (2026-10-31)' );
ac_true( false === strpos( $built, '/* ' . $sn_parts[1] . ' */' ), 'no part carries its own label' );
ac_true( false !== strpos( $built, '.part-two{' ) && strpos( $built, '.card{' ) < strpos( $built, '.part-two{' ), 'the parts are in cascade order inside the one unit' );

// ─── Test 4: idempotency (existing target never rewritten) ────────────
echo "\nTest 4: existing target is not rebuilt\n";
ac_reset_memo();
file_put_contents( $info['file'], '/* sentinel */' );
$again = sn_css_ensure_combined();
ac_eq( '/* sentinel */', (string) file_get_contents( $info['file'] ), 'target content untouched when it already exists' );
ac_true( is_array( $again ) && $again['ver'] === $info['ver'], 'envelope still returned for the existing target' );

// ─── Test 5: sibling cleanup on fresh build is AGE-GATED (13.2.5) ─────
// A previous hash is the stylesheet a reader's cached page still points at;
// it survives the rebuild. Before 13.2.5 every sibling was deleted on the
// spot, and the owner's phone painted the home page without its stylesheet.
//
// 2026.10 (theme audit P2-1): the grace counts from when a hash was
// SUPERSEDED, not when it was built. A rebuild only happens on a release, so
// after a quiet week the previous hash's own mtime was already past the
// window and it was deleted in the same request that replaced it: no grace at
// all. A file's supersession time is the build time (mtime) of the next newer
// hash, which never moves, so no sidecar or option is needed.
echo "\nTest 5: superseded sn-styles-*.css siblings: grace counts from supersession\n";
ac_reset_memo();
$dir5   = dirname( $info['file'] );
$recent = $dir5 . '/sn-styles-deadbeef0000.css';
$prev   = $dir5 . '/sn-styles-9e0000000000.css';
$older  = $dir5 . '/sn-styles-0ld0ld0ld0ld.css';
file_put_contents( $prev, 'previous hash, built 30 days ago, replaced by THIS rebuild' );
file_put_contents( $older, 'older hash, built 40 days ago, replaced 30 days ago' );
touch( $prev, time() - 30 * 86400 );
touch( $older, time() - 40 * 86400 );
clearstatcache();
unlink( $info['file'] ); // force a rebuild
sn_css_ensure_combined();
clearstatcache();
ac_true( file_exists( $prev ), 'the hash this rebuild replaces SURVIVES even when it was built long ago (a quiet week must not cost the grace)' );
ac_true( ! file_exists( $older ), 'a hash superseded longer ago than the grace window is pruned' );
@unlink( $prev );

ac_reset_memo();
file_put_contents( $recent, 'previous hash, written just now' );
unlink( $info['file'] );
sn_css_ensure_combined();
clearstatcache();
ac_true( file_exists( $recent ), 'a superseded hash inside the grace window SURVIVES the rebuild (a cached page can still dress itself)' );
ac_true( SN_CSS_COMBINE_GRACE_SECS >= 86400, 'the grace window is at least a day' );
// 2026.10 cache batch: the edge may serve a page up to its stale-if-error
// (7 days) plus its edge TTL (2 hours) old, so the stylesheet it names must
// outlive that. 7 days exactly left a 2-hour gap during a long outage.
require_once __DIR__ . '/../inc/cache-headers.php'; // SN_EDGE_HTML_SIE, SN_EDGE_HTML_MAX_AGE (constants only).
ac_true( SN_CSS_COMBINE_GRACE_SECS > SN_EDGE_HTML_SIE + SN_EDGE_HTML_MAX_AGE, 'the grace outlives the edge stale-if-error plus its TTL (an outage-served page can still dress itself)' );
unlink( $recent );

// ─── Test 6: relative url() aborts the combine (fail open) ────────────
echo "\nTest 6: relative url() guard\n";
ac_reset_memo();
file_put_contents( $css_dir . '/base.css', ".logo { background: url('../images/x.png'); }" );
// Force a new signature: the suite runs within one second, so the rewrite
// alone may not change the mtime, and an unchanged hash short-circuits on
// file_exists before the build-time guard can run.
touch( $css_dir . '/base.css', time() + 120 );
clearstatcache();
$guarded = sn_css_ensure_combined();
ac_eq( null, $guarded, 'combine aborts on a relative url() reference' );
file_put_contents( $css_dir . '/base.css', $fixtures['base.css'] );
clearstatcache();

// ─── Test 6b: QUOTED safe url()s must NOT trip the guard ──────────────
// v10.21.7 regression: the v10.21.6 guard regex let its optional-quote
// backtrack to empty, so the lookahead tested the QUOTE character and the
// guard false-positived on every quoted url() — live components.css has
// quoted data: URIs, so production silently fell back to per-file
// enqueues and the combined file was never built.
echo "\nTest 6b: quoted data:/https:/absolute url()s combine fine\n";
ac_reset_memo();
touch( $css_dir . '/base.css', time() + 240 );
clearstatcache();
$info6b = sn_css_ensure_combined();
ac_true( is_array( $info6b ), 'combine proceeds with quoted data:, https:, and absolute url()s present' );
$built6b = is_array( $info6b ) ? (string) file_get_contents( $info6b['file'] ) : '';
ac_true( false !== strpos( $built6b, "url('data:image/svg+xml;utf8,<svg/>')" ), 'quoted data: URI survives into the combined file' );

// ─── Test 6c: percent-encoded dot-segments must trip the guard ────────
// 2026-07-02 audit MEDIUM: the v10.21.8 guard allowlisted bare `%` (for
// url(%23noise) inside the grain texture's encoded SVG data: payload), but
// the WHATWG URL Standard treats %2e / %2e%2e as the literal dot-segments
// . and .. — so url(%2e%2e/x.png) is a RELATIVE path the guard waved
// through, baking a reference into uploads/sn-css/ that resolves wrong.
// Only %23 (an encoded '#', location-independent fragment) is safe to
// allow; every other %-start fails open to the per-file enqueues.
echo "\nTest 6c: percent-encoded dot-segment url()s abort the combine\n";
ac_reset_memo();
file_put_contents( $css_dir . '/base.css', ".w { background: url(%2e%2e/fonts/x.woff2); }" );
touch( $css_dir . '/base.css', time() + 300 );
clearstatcache();
ac_eq( null, sn_css_ensure_combined(), 'combine aborts on url(%2e%2e/…) — encoded ../' );
ac_reset_memo();
file_put_contents( $css_dir . '/base.css', ".w { background: url(%2E/fonts/x.woff2); }" );
touch( $css_dir . '/base.css', time() + 360 );
clearstatcache();
ac_eq( null, sn_css_ensure_combined(), 'combine aborts on url(%2E/…) — encoded ./, case-insensitive' );
ac_reset_memo();
file_put_contents( $css_dir . '/base.css', $fixtures['base.css'] );
touch( $css_dir . '/base.css', time() + 420 );
clearstatcache();
ac_true( is_array( sn_css_ensure_combined() ), 'url(%23noise) inside the grain data: payload still combines (the one legit %-start)' );

// ─── Test 8: v10.49.0 critical.css split — the article back half rides ──
// the combined cascade, not the inlined head. Guards the v10.21.6 lesson
// (63 green suites missed a combined-CSS handle drop): assert the REAL
// repo files, not just the fixtures.
echo "\nTest 8: critical.css split (v10.49.0)\n";
$real_critical = (string) file_get_contents( __DIR__ . '/../assets/css/critical.css' );
$real_article  = (string) file_get_contents( __DIR__ . '/../assets/css/article.css' );
ac_true( '' !== $real_article, 'assets/css/article.css exists and is non-empty' );
ac_true( false === strpos( $real_critical, '.sn-post-frontmatter' ), 'inlined critical.css no longer carries the article-only .sn-post-frontmatter rules' );
ac_true( false === strpos( $real_critical, '.wp-block-footnotes' ), 'inlined critical.css no longer carries the footnote rules' );
ac_true( false !== strpos( $real_article, '.sn-post-frontmatter' ), 'article.css carries the moved .sn-post-frontmatter rules' );
ac_true( in_array( 'assets/css/article.css', sn_css_combine_sources(), true ), 'sn_css_combine_sources() includes the receiving article.css' );
$ac_sources_for_end = sn_css_combine_sources();
ac_eq( 'assets/css/article.css', end( $ac_sources_for_end ) ?: '', 'article.css sits LAST in the combined cascade (it was the LAST layer in the document before the move)' );
// Combined output really contains a moved selector (built from the real
// article.css copied into the fixture theme above).
ac_true( false !== strpos( $built, '.sn-post-frontmatter{' ), 'combined output contains a known moved selector (.sn-post-frontmatter)' );
ac_true( false !== strpos( $built, '.single-post .wp-block-footnotes' ), 'combined output contains the moved footnote rules' );
ac_true( false === strpos( $built, '@view-transition' ) && false !== strpos( $real_critical, '@view-transition' ), 'the @view-transition opt-in is in the head block (critical.css), not in the linked combined sheet: the browser reads it before that sheet has to be there' );

// ─── Test 7: missing source → null signature (fail open) ──────────────
echo "\nTest 7: missing source\n";
ac_reset_memo();
unlink( $css_dir . '/responsive.css' );
clearstatcache();
ac_eq( null, sn_css_combine_signature(), 'signature null when a source is missing' );
ac_eq( null, sn_css_ensure_combined(), 'ensure_combined null when a source is missing' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
