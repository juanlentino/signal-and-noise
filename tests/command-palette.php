<?php
/**
 * Standalone fixture tests for the reader-facing command palette (v9.11.0).
 *
 * Stubs the WP primitives the data-island builder touches so the pure helper
 * in inc/command-palette.php runs without a WP load. The SN_CMDK_TEST sentinel
 * suppresses the hook wiring on require. Mirrors tests/notes-search.php.
 *
 * @since theme v9.11.0
 */

// SECURITY: Prevent web access. Test fixture, not a runtime module.
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/' );
}
define( 'SN_CMDK_TEST', true );
$pass = 0; $fail = 0;
function ok( $c, $m ) {
	global $pass, $fail;
	if ( $c ) { $pass++; echo "PASS: $m\n"; }
	else { $fail++; echo "FAIL: $m\n"; }
}

$GLOBALS['__footer'] = array();
function add_action( $h, $cb, $p = 10, $a = 1 ) {
	if ( 'wp_footer' === $h ) { $GLOBALS['__footer'][] = array( 'cb' => $cb, 'pri' => $p ); }
	return true;
}
function add_filter( $h, $cb, $p = 10, $a = 1 ) { return true; }
$GLOBALS['__filters'] = array();
function apply_filters( $tag, $value ) {
	return array_key_exists( $tag, $GLOBALS['__filters'] ?? array() ) ? $GLOBALS['__filters'][ $tag ] : $value;
}
function home_url( $p = '' ) { return 'https://x.test' . $p; }
function get_permalink( $p = null ) { return 'https://x.test/notes/n' . ( is_object( $p ) ? $p->ID : $p ) . '/'; }
function get_the_title( $p = null ) { return 'A &amp; B'; }
function sn_theme_pillar_descriptors() {
	return array(
		// Entity-carrying title: pins the html_entity_decode() parity added in v11.4.6.
		array( 'slug' => 'provenance/over-detection', 'title' => 'Provenance &amp; Detection' ),
		array( 'slug' => 'provenance/as-substrate', 'title' => 'Provenance As Substrate' ),
	);
}
if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $v, $f = 0, $d = 512 ) { return json_encode( $v, $f, $d ); }
}
$GLOBALS['__qargs_all'] = array(); // The args of every query a build makes.
$GLOBALS['__corpus']    = 2;       // How many published notes there are.
class WP_Query {
	public $posts = array();
	public function __construct( $args ) {
		$GLOBALS['__qargs_all'][] = $args;
		$n = min( $GLOBALS['__corpus'], $args['posts_per_page'] ?: 10 ); // Core reads 0 as the site's own posts per page.
		for ( $id = 1; $id <= $n; $id++ ) { $this->posts[] = (object) array( 'ID' => $id ); }
	}
}
function reset_qargs() {
	$GLOBALS['__qargs_all'] = array();
}
function wp_reset_postdata() {}

$GLOBALS['__es'] = false;
function sn_theme_is_spanish() { return $GLOBALS['__es']; }
function sn_lang_spanish_page_id( $path ) { return 0; } // tests/pages-es-parts.php has a paper with one.
function sn_lang_spanish_url_for( $path ) { return $GLOBALS['__notas'] ?? ''; }
function sn_notes_es_prime( $notes ) { $GLOBALS['__primed'] = count( $notes ); }
function sn_notes_es_shown( $p ) { return 1 === $p->ID ? (object) array( 'ID' => 101 ) : $p; } // Note 1 has a Spanish version.

require __DIR__ . '/../inc/essay-es.php';
require __DIR__ . '/../inc/command-palette.php';

$data = sn_cmdk_build_data();
ok( isset( $data['notesUrl'], $data['recent'], $data['pillars'] ), 'data island has notesUrl/recent/pillars' );
ok( $data['notesUrl'] === 'https://x.test/notes/', 'notesUrl is /notes/' );
ok( count( $data['pillars'] ) === 2, 'pillars from descriptors' );
ok( $data['pillars'][0]['u'] === 'https://x.test/provenance/over-detection/', 'pillar slug → home_url(/slug/)' );
ok( $data['recent'][0]['t'] === 'A & B', 'recent titles HTML-decoded' );

// On a Spanish page each note is its Spanish version when there is one, and
// what stays English says so. The search goes to the Spanish list.
ok( ! isset( $data['search'], $data['pillars'][0]['l'], $data['notes'][0]['l'] ) && ! isset( $GLOBALS['__primed'] ), 'an English page asks for no Spanish note and carries no language mark' );
$GLOBALS['__es'] = true;
$es = sn_cmdk_build_data();
ok( array( 't' => 'A & B', 'u' => 'https://x.test/notes/n101/' ) === $es['notes'][0], 'Spanish page: a translated note leads to its Spanish version' );
ok( array( 't' => 'A & B', 'u' => 'https://x.test/notes/n2/', 'l' => 'en' ) === $es['notes'][1], 'Spanish page: the others are the English notes, marked' );
ok( 2 === $GLOBALS['__primed'], 'Spanish page: the Spanish notes are read in one go' );
ok( 'en' === ( $es['pillars'][0]['l'] ?? '' ), 'Spanish page: the pillar essays are marked as English' );
ok( 'https://x.test/notes/' === $es['notesUrl'] && ! isset( $es['search'] ), 'Spanish page without a Spanish list: the search goes to /notes/' );
$GLOBALS['__notas'] = 'https://x.test/notas/';
$es = sn_cmdk_build_data();
ok( 'https://x.test/notas/' === $es['notesUrl'] && 'buscar' === ( $es['search'] ?? '' ), 'Spanish page with one: the search goes there, with its own name' );
$GLOBALS['__es'] = false;
ok( $data === sn_cmdk_build_data(), 'and the English page is as before' );

// XSS contract: JSON_HEX_TAG neutralizes a </script> in a title.
$enc = wp_json_encode( array( 't' => '</script>' ), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES );
ok( strpos( $enc, '</script>' ) === false, 'JSON_HEX_TAG escapes a closing script tag' );

// v9.11.3: the visible trigger lives in the footer utility bar, not as a
// position:fixed overlay that collided with the colophon. Guard the move.
$footer = file_get_contents( __DIR__ . '/../parts/footer.html' );
ok( strpos( $footer, 'class="sn-cmdk-trigger"' ) !== false, 'footer template renders the command-palette trigger' );
ok( strpos( $footer, 'aria-keyshortcuts' ) !== false, 'footer trigger keeps aria-keyshortcuts a11y' );
$cmdk_src = file_get_contents( __DIR__ . '/../inc/command-palette.php' );
ok( strpos( $cmdk_src, "add_action( 'wp_footer'" ) === false, 'trigger is no longer injected as a floating wp_footer button' );
$pal_css = file_get_contents( __DIR__ . '/../assets/css/command-palette.css' );
ok( ! preg_match( '/\.sn-cmdk-trigger\s*\{[^}]*position\s*:\s*fixed/s', $pal_css ), 'trigger is no longer position:fixed' );

// v9.12.0: recent-notes count honors sn_palette_recent_count (default 8). The
// companion plugin allows 0 to 20; 0 lists none.
$GLOBALS['__corpus'] = 25;
$data = sn_cmdk_build_data();
ok( 8 === count( $data['recent'] ), 'palette: default recent count is 8' );
foreach ( array( 0, 8, 20 ) as $n ) {
	$GLOBALS['__filters']['sn_palette_recent_count'] = $n;
	$data = sn_cmdk_build_data();
	ok( $n === count( $data['recent'] ) && array_slice( $data['notes'], 0, $n ) === $data['recent'], "palette: sn_palette_recent_count=$n lists the $n newest notes" );
	ok( 25 === count( $data['notes'] ), "palette: and notes still carries all 25 (count $n)" );
}
$GLOBALS['__corpus'] = 2;

// v9.12.0: enable/disable kill-switch (default on).
$GLOBALS['__filters'] = array();
ok( sn_cmdk_enabled() === true, 'palette: enabled by default' );
$GLOBALS['__filters']['sn_palette_enabled'] = false;
ok( sn_cmdk_enabled() === false, 'palette: sn_palette_enabled=false disables it' );
ok( in_array( 'sn-cmdk-off', sn_cmdk_body_class( array( 'home' ) ), true ), 'palette: body class sn-cmdk-off added when disabled' );
$GLOBALS['__filters'] = array();
ok( ! in_array( 'sn-cmdk-off', sn_cmdk_body_class( array( 'home' ) ), true ), 'palette: no sn-cmdk-off class when enabled' );

// ── v11.2.0: the `notes` corpus key — ALL published notes for ⌘K ranked search ──
reset_qargs();
$GLOBALS['__filters'] = array();
$data = sn_cmdk_build_data();
$notes = ( isset( $data['notes'] ) && is_array( $data['notes'] ) ) ? $data['notes'] : array();
ok( isset( $data['notes'] ) && is_array( $data['notes'] ), 'notes: data island carries a notes key' );
ok( count( $notes ) === 2, 'notes: one entry per returned post' );
ok( isset( $notes[0]['t'], $notes[0]['u'] ) && count( $notes[0] ) === 2, 'notes: entries are exactly {t,u}' );
ok( ( $notes[0]['t'] ?? '' ) === 'A & B', 'notes: titles HTML-decoded like recent' );
ok( ( $notes[0]['u'] ?? '' ) === 'https://x.test/notes/n1/', 'notes: u is the permalink' );
ok( count( $GLOBALS['__qargs_all'] ) === 1, 'notes: exactly one query per build (recent is its start)' );
$nq = $GLOBALS['__qargs_all'][0] ?? array();
ok( (int) ( $nq['posts_per_page'] ?? 0 ) === 200, 'notes: query bounded to 200' );
ok( ( $nq['no_found_rows'] ?? false ) === true, 'notes: query uses no_found_rows' );
ok( ( $nq['post_status'] ?? '' ) === 'publish', 'notes: query is publish-only' );
ok( ( $nq['orderby'] ?? '' ) === 'date' && ( $nq['order'] ?? '' ) === 'DESC', 'notes: date DESC (stable tiebreak order for the JS)' );

// The cap honors sn_palette_notes_cap but can never exceed the 200 bound.
reset_qargs();
$GLOBALS['__filters']['sn_palette_notes_cap'] = 50;
sn_cmdk_build_data();
ok( (int) ( $GLOBALS['__qargs_all'][0]['posts_per_page'] ?? 0 ) === 50, 'notes: cap honors sn_palette_notes_cap=50' );
reset_qargs();
$GLOBALS['__filters']['sn_palette_notes_cap'] = 10000;
sn_cmdk_build_data();
ok( (int) ( $GLOBALS['__qargs_all'][0]['posts_per_page'] ?? 0 ) === 200, 'notes: cap is hard-clamped at 200 even when filtered higher' );
$GLOBALS['__filters'] = array();

// ── v11.2.0: JS source contract — vanilla ranking, XSS discipline intact ──
// (Source-assertion pattern per tests/keyboard-nav.php.)
$js = file_get_contents( __DIR__ . '/../assets/js/command-palette.js' );
ok( (bool) preg_match( '/data\.notes\b(?!Url)/', $js ), 'js: ranking reads the notes corpus (data.notes, not just notesUrl)' );
ok( strpos( $js, 'scoreNote' ) !== false, 'js: scoreNote token scorer present' );
ok( strpos( $js, 'MAX_RANKED' ) !== false, 'js: ranked list is capped (MAX_RANKED)' );
ok( ! preg_match( '/\.innerHTML\s*=|insertAdjacentHTML/', $js ), 'js: textContent discipline holds — no innerHTML/insertAdjacentHTML writes' );
ok( strpos( $js, "type: 'search'" ) !== false, 'js: the /notes/?s= search action row survives as fallback' );
// The no-model-in-browser commitment: plain arithmetic only — no network, no
// eval, no WASM, no workers smuggling a model in.
ok( ! preg_match( '/\bfetch\s*\(|XMLHttpRequest|WebAssembly|importScripts|\beval\s*\(/', $js ), 'js: no network/eval/WASM — vanilla arithmetic only (no-model commitment)' );

// ── v11.4.6: titles and entries with a password ──
// All three lists decode titles the same way: the script writes them as plain text,
// so an encoded character would show as its code.
reset_qargs();
$GLOBALS['__filters'] = array();
$data = sn_cmdk_build_data();
ok( ( $data['pillars'][0]['t'] ?? '' ) === 'Provenance & Detection', 'pillars: titles HTML-decoded like recent/notes (uniform normalization)' );

// Entries with a password are left out of the list, as in inc/feed-json.php and
// inc/llms-txt.php.
$nq = $GLOBALS['__qargs_all'][0] ?? array();
ok( false === ( $nq['has_password'] ?? null ), 'notes: query excludes password-protected posts' );

// 2026-10-16 (CSP prep): the palette data is a JSON data island printed at
// wp_footer, not an executable inline script, so a script-src without
// 'unsafe-inline' does not block it. The JS reads #sn-cmdk-data.
$GLOBALS['__scripts'] = array(); $GLOBALS['__inline'] = array();
function wp_enqueue_style() {}
function wp_enqueue_script( $h, $src = '', $deps = array(), $ver = false, $args = array() ) { $GLOBALS['__scripts'][] = $h; $GLOBALS['__script_deps'][ $h ] = $deps; $GLOBALS['__script_args'][ $h ] = $args; }
function wp_register_script( $h, $src = '' ) { $GLOBALS['__registered_scripts'][ $h ] = $src; }
function wp_add_inline_script( $h, $d, $pos = 'after' ) { $GLOBALS['__inline'][ $h ] = $d; }
function get_theme_file_uri( $p = '' ) { return 'https://x.test/' . $p; }
function sn_asset_ver( $p ) { return '1'; }
function wp_get_inline_script_tag( $data, $attrs = array() ) {
	$a = '';
	foreach ( $attrs as $k => $v ) { $a .= ' ' . $k . '="' . htmlspecialchars( (string) $v, ENT_QUOTES ) . '"'; }
	return '<script' . $a . ">\n" . trim( $data, "\n\r " ) . "\n</script>\n";
}
$GLOBALS['__filters'] = array();
reset_qargs();
sn_cmdk_enqueue();
ok( in_array( 'sn-command-palette', $GLOBALS['__scripts'], true ), 'enqueue: the palette script is enqueued' );
ok( array( 'in_footer' => true, 'strategy' => 'defer' ) === $GLOBALS['__script_args']['sn-command-palette'], 'enqueue: in the footer, deferred (it looks for the footer button as soon as it runs)' );
ok( array( 'sn-keys' ) === ( $GLOBALS['__script_deps']['sn-command-palette'] ?? null ) && isset( $GLOBALS['__registered_scripts']['sn-keys'] ), 'enqueue: the palette depends on the registered sn-keys helper (2026-10-31)' );
ok( ! isset( $GLOBALS['__inline']['sn-command-palette'] ), 'enqueue: no executable inline script (window.SN_CMDK=) is attached any more' );
ok( 1 === count( $GLOBALS['__footer'] ) && 1 === (int) $GLOBALS['__footer'][0]['pri'], 'enqueue: the island prints from ONE wp_footer callback at priority 1' );
$cb = $GLOBALS['__footer'][0]['cb'] ?? null;
ob_start();
if ( is_callable( $cb ) ) { call_user_func( $cb ); }
$foot = (string) ob_get_clean();
ok( 1 === preg_match( '#<script type="application/json" id="sn-cmdk-data">\n(.*)\n</script>#', $foot, $m ), 'enqueue: island is <script type="application/json" id="sn-cmdk-data">' );
$island = json_decode( $m[1] ?? '', true );
ok( 'https://x.test/notes/' === ( $island['notesUrl'] ?? null ) && isset( $island['recent'], $island['pillars'], $island['notes'] ), 'enqueue: the island carries the built data' );
ok( false === strpos( $foot, 'window.SN_CMDK' ), 'enqueue: the island assigns no global' );

// The overlay is display:flex, which beats the UA's dialog:not([open]) rule
// (author origin wins), so without this rule a CLOSED dialog covers the page (review of #620).
ok( 1 === preg_match( '/\.sn-cmdk:not\(\[open\]\)\s*\{\s*display:\s*none/', (string) file_get_contents( __DIR__ . '/../assets/css/command-palette.css' ) ), 'a closed sn-cmdk dialog is display:none' );
ok( 1 === preg_match( '/@media print\s*\{\s*\.sn-cmdk\s*\{\s*display:\s*none/', (string) file_get_contents( __DIR__ . '/../assets/css/command-palette.css' ) ), 'an open sn-cmdk dialog does not print over the page' );

echo "Result: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
