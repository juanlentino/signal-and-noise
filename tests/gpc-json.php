<?php
/**
 * Standalone fixture tests for the /.well-known/gpc.json route (v10.19.0).
 *
 * inc/gpc-json.php serves the Global Privacy Control support resource
 * (https://globalprivacycontrol.github.io/gpc-spec/): {"gpc":true,"lastUpdate":"…"}.
 * The server-side DECLARATION counterpart to the beacon's client-side GPC bail.
 * Its path is a rewrite rule (tests/machine-routes.php); here the handler answers
 * the sn_machine query var.
 *
 * @since theme v10.19.0
 */

// SECURITY: CLI-only fixture.
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', '/' ); }
define( 'SN_GPC_JSON_TEST', true ); // suppress template_redirect wiring on require

ob_start();

$pass = 0; $fail = 0;
function ok( $cond, $msg ) { global $pass, $fail; if ( $cond ) { $pass++; echo "PASS: $msg\n"; } else { $fail++; echo "FAIL: $msg\n"; } }

// --- Stub WP primitives ---
function add_action() { return true; }
function get_query_var( $name ) { return 'sn_machine' === $name ? $GLOBALS['__route'] : ''; }
function wp_json_encode( $data ) { return json_encode( $data ); }
// The sender asks for the machine lifetime before it prints. The handler exits
// after the sender, so the throw is how a served request shows here.
$GLOBALS['__throw'] = true;
function sn_edge_cache_send_machine() { if ( $GLOBALS['__throw'] ) { throw new RuntimeException( 'served' ); } }
function serves( $route ) { $GLOBALS['__route'] = $route; try { sn_gpc_json_maybe_serve(); } catch ( RuntimeException $e ) { return true; } return false; }

require __DIR__ . '/../inc/gpc-json.php';

// --- Handler ---
ok( serves( 'gpc' ), 'answers on its own route, and asks for the machine lifetime' );
ok( ! serves( '' ) && ! serves( 'agents' ) && ! serves( array( 'gpc' ) ), 'and on nothing else' );

// --- Body is valid JSON declaring GPC support with a FIXED (non-request-time) lastUpdate ---
$body    = sn_gpc_json_body();
$decoded = json_decode( $body, true );
ok( is_array( $decoded ), 'body is valid JSON' );
ok( isset( $decoded['gpc'] ) && $decoded['gpc'] === true, 'declares gpc: true' );
ok( isset( $decoded['lastUpdate'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $decoded['lastUpdate'] ) === 1, 'lastUpdate is a YYYY-MM-DD date' );
ok( sn_gpc_json_body() === $body, 'body is stable across calls (not request-time derived, so it caches)' );

// --- send() prints that body and nothing else ---
$GLOBALS['__throw'] = false;
ob_start(); sn_gpc_json_send(); $sent = ob_get_clean();
ok( $body === $sent, 'send() prints the body' );

$report = ob_get_clean();
echo $report;
echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
