<?php
/**
 * Standalone fixture tests for the /.well-known/agents.json discovery manifest
 * (sub-project A of the machine-readability program; theme v10.37.0).
 *
 * inc/agents-manifest.php serves one JSON index of every machine surface, built
 * by a pure + filterable sn_agents_surfaces(), advertised via a <head> <link>.
 * Stubs home_url/get_bloginfo/wp_json_encode/get_query_var/apply_filters/esc_url
 * so the pure functions run without a WP load.
 *
 * @since theme v10.37.0
 */

if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', '/' ); }
define( 'SN_AGENTS_TEST', true ); // suppress add_action wiring on require

// ── Stubs ──
if ( ! function_exists( 'home_url' ) ) { function home_url( $p = '' ) { return 'https://juanlentino.com' . $p; } }
if ( ! function_exists( 'get_bloginfo' ) ) { function get_bloginfo( $k = '' ) { return 'name' === $k ? 'Signal & Noise' : 'tagline'; } }
if ( ! function_exists( 'wp_json_encode' ) ) { function wp_json_encode( $d, $f = 0, $depth = 512 ) { return json_encode( $d, $f, $depth ); } }
if ( ! function_exists( 'get_query_var' ) ) { function get_query_var( $name ) { return 'sn_machine' === $name ? $GLOBALS['__route'] : ''; } }
// The sender asks for the machine lifetime before it prints. The handler exits
// after the sender, so the throw is how a served request shows here.
function sn_edge_cache_send_machine() { throw new RuntimeException( 'served' ); }
function serves( $route ) { $GLOBALS['__route'] = $route; try { sn_agents_maybe_serve(); } catch ( RuntimeException $e ) { return true; } return false; }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $u ) { return str_replace( array( '"', '<', '>' ), '', (string) $u ); } }
$GLOBALS['__filters'] = array();
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook, $value, ...$args ) {
		if ( isset( $GLOBALS['__filters'][ $hook ] ) ) { $value = call_user_func( $GLOBALS['__filters'][ $hook ], $value ); }
		return $value;
	}
}
if ( ! function_exists( 'add_action' ) ) { function add_action() { return true; } }

require __DIR__ . '/../inc/agents-manifest.php';

// Driven before anything is printed: the sender sets a header.
$served_own   = serves( 'agents' );
$served_other = serves( '' ) || serves( 'gpc' ) || serves( array( 'agents' ) );

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

echo "agents.json discovery manifest — theme v10.37.0\n\n";

// ── handler (its path is a rewrite rule, tests/machine-routes.php) ──
ok( $served_own, 'answers on its own route, and asks for the machine lifetime' );
ok( ! $served_other, 'and on nothing else' );

// ── surfaces (pure) ──
$s = sn_agents_surfaces();
ok( is_array( $s ) && count( $s ) >= 6, 'surfaces() returns a non-trivial list' );
$types = array_column( $s, 'type' );
foreach ( array( 'llms-txt', 'llms-full', 'feed-json', 'abilities', 'provenance-verify', 'tdmrep', 'rsl-license', 'tdm-policy' ) as $t ) {
	ok( in_array( $t, $types, true ), "surfaces include '$t'" );
}
$all_abs = true; $all_have_url = true;
foreach ( $s as $entry ) {
	if ( empty( $entry['type'] ) || empty( $entry['url'] ) ) { $all_have_url = false; }
	if ( 0 !== strpos( (string) ( $entry['url'] ?? '' ), 'https://' ) ) { $all_abs = false; }
}
ok( $all_have_url, 'every surface entry has type + url' );
ok( $all_abs, 'every surface url is absolute https' );

// ── provenance-verify URL pin (v10.49.0) ──
// The verify docket ships at /verify (see inc/content-json-document.php's
// per-note verify_url). The manifest briefly advertised the retired
// /provenance/verify/ path, which 404s live — and the smoke test's surface
// loop hard-fails on any advertised-404. Pin the exact URL so the manifest
// can never re-advertise a dead verify path.
$by_type = array_column( $s, 'url', 'type' );
ok( ( $by_type['provenance-verify'] ?? '' ) === 'https://juanlentino.com/verify/', 'provenance-verify surface points at the live /verify docket (never /provenance/verify/)' );

// ── rights surfaces pins (v10.50.0) — worker-served, live-verified before advertising ──
ok( ( $by_type['tdmrep'] ?? '' ) === 'https://juanlentino.com/.well-known/tdmrep.json', 'tdmrep surface points at the RFC well-known path' );
ok( ( $by_type['rsl-license'] ?? '' ) === 'https://juanlentino.com/license.xml', 'rsl-license surface points at /license.xml' );
ok( ( $by_type['tdm-policy'] ?? '' ) === 'https://juanlentino.com/tdm-policy/', 'tdm-policy surface points at the policy page' );

// ── surfaces filter (proves sub-project B can wire in) ──
$GLOBALS['__filters']['sn_agents_surfaces'] = static function ( $list ) {
	$list[] = array( 'type' => 'mcp', 'url' => 'https://juanlentino.com/wp-json/sn/mcp', 'format' => 'application/json' );
	return $list;
};
$s2 = sn_agents_surfaces();
ok( in_array( 'mcp', array_column( $s2, 'type' ), true ), 'a filter callback can append a surface (B wires in here)' );
// malformed entry from a bad callback is dropped
$GLOBALS['__filters']['sn_agents_surfaces'] = static function ( $list ) { $list[] = array( 'nope' => 1 ); return $list; };
$s3 = sn_agents_surfaces();
ok( ! in_array( '', array_column( $s3, 'type' ), true ) && count( $s3 ) === count( $s ), 'malformed filter entries are dropped defensively' );
unset( $GLOBALS['__filters']['sn_agents_surfaces'] );

// ── manifest + body ──
$m = sn_agents_manifest();
ok( ( $m['site']['url'] ?? '' ) === 'https://juanlentino.com', 'manifest site.url is home' );
ok( ( $m['updated'] ?? '' ) === SN_AGENTS_UPDATED, 'manifest carries the fixed updated date' );
// The prior assertion pins equality with the constant, not the constant's
// VALUE — it would pass even if the stamp were years stale. Pin the value
// directly: it must be no earlier than the last surface actually added to
// sn_agents_surfaces() (theme #329). v12.12.0 (2026-08-30, the signed-agent
// handshake) is the most recent surface addition as of this writing.
ok( '2026-08-30' === SN_AGENTS_UPDATED,
	"SN_AGENTS_UPDATED must reflect the last surface addition (v12.12.0, 2026-08-30) — got \"" . SN_AGENTS_UPDATED . '"' );
ok( isset( $m['structured_data']['type'] ) && 'JSON-LD' === $m['structured_data']['type'], 'manifest notes the embedded JSON-LD' );
$body = sn_agents_json_body();
$decoded = json_decode( $body, true );
ok( is_array( $decoded ) && isset( $decoded['surfaces'] ), 'body is valid JSON with a surfaces array' );
ok( false !== strpos( $body, '/llms.txt' ) && false === strpos( $body, '\/llms.txt' ), 'slashes are unescaped (JSON_UNESCAPED_SLASHES)' );

// ── head link ──
ob_start(); sn_agents_head_link(); $link = ob_get_clean();
ok( false !== strpos( $link, '<link rel="alternate"' ) && false !== strpos( $link, 'type="application/json"' ), 'head link is a valid alternate/json link' );
ok( false !== strpos( $link, '/.well-known/agents.json' ), 'head link points at the manifest' );

// ── sub-project C advertises a content-json surface via the same filter seam ──
if ( ! defined( 'SN_CONTENT_JSON_TEST' ) ) { define( 'SN_CONTENT_JSON_TEST', true ); }
require_once __DIR__ . '/../inc/content-json.php';
$c_surfaces = sn_content_json_advertise_surface( sn_agents_surfaces() );
ok( in_array( 'content-json', array_column( $c_surfaces, 'type' ), true ), 'content-json surface can be advertised into the manifest' );

// ── v12.12.0: the manifest describes the signed-agent handshake ──────────────
//
// `surfaces` lists things with URLs. The handshake has none — it is a BEHAVIOUR
// of every response — so it rides a descriptive block beside `structured_data`,
// which already carries a behaviour rather than an address.
$rights = $m['rights'] ?? null;
ok( is_array( $rights ), 'the manifest carries a rights block' );
ok( isset( $rights['reservation'] ) && true === $rights['reservation'], 'which states the reservation as the DEFAULT, before any offer' );
ok( isset( $rights['policy'] ) && false !== strpos( (string) $rights['policy'], '/tdm-policy/' ), 'and points at the operative text rather than restating it' );

$hs = $rights['signed_agent_offer'] ?? null;
ok( is_array( $hs ), 'and describes the signed-agent offer' );
ok( 0 === strpos( (string) ( $hs['description'] ?? '' ), 'A verified agent receives the license terms' ), 'in American English, like the rest of the site' );
ok( isset( $hs['mechanism'] ) && false !== stripos( (string) $hs['mechanism'], 'web bot auth' ), 'naming the mechanism that earns it' );
ok( isset( $hs['header_prefix'] ) && 'TDM-Licence-' === $hs['header_prefix'], 'and the header prefix the terms arrive under' );

// The same anti-misreading pin llms.txt carries. A manifest is read by machines
// that will not read prose, so the disclaimer has to be a FIELD, not a sentence
// buried in a description someone can drop.
ok( isset( $hs['grants_licence'] ) && false === $hs['grants_licence'], 'and states explicitly that proving identity does NOT grant the licence' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
