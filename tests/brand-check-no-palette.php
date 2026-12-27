<?php
/**
 * ai-validate-brand-alignment when theme.json gives no palette (missing, damaged
 * or without colors): WordPress still hands over its own default colors, so the
 * token read succeeds, and the check answers with the token error.
 *
 * A suite of its own, because inc/palettes.php keeps the palettes of the first read.
 *
 * Run: php tests/brand-check-no-palette.php
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
define( 'ABSPATH', __DIR__ );
error_reporting( E_ALL );
set_error_handler( static function ( $no, $msg ) { throw new ErrorException( $msg ); } );

class WP_Error {
	public $code;
	public function __construct( $code = '' ) { $this->code = $code; }
}
function add_action() {}
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function get_theme_file_path( $p = '' ) { return __DIR__ . '/no-such-theme/' . $p; }
function wp_get_theme() { return new class() { public function get( $k ) { return '1.0.0'; } }; }
function wp_get_global_settings() {
	return array( 'color' => array( 'palette' => array( 'default' => array( array( 'slug' => 'vivid-red', 'color' => '#cf2e2e', 'name' => 'Vivid red' ) ) ) ) );
}
function sn_theme_brand_voice_system() { return 'voice'; }
function sn_theme_ai_helper_available() { return true; }
function snt_ai_generate_with_constraints() { $GLOBALS['asked'] = true; return new WP_Error( 'asked' ); }

require __DIR__ . '/../inc/palettes.php';
require __DIR__ . '/../inc/abilities-diagnostics.php';
require __DIR__ . '/../inc/abilities-ai-generation-validate-brand-alignment.php';

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

ok( ! is_wp_error( sn_theme_ability_design_tokens() ), 'the token read succeeds on WordPress\'s own colors (the state this suite is about)' );
try {
	$got = sn_theme_ability_ai_validate_brand_alignment( array( 'content' => 'Some text.' ) );
	$got = is_wp_error( $got ) ? $got->code : 'an answer';
} catch ( Throwable $e ) {
	$got = $e->getMessage();
}
ok( 'design_tokens_empty' === $got, "no palette in theme.json: the token error is the answer (got: $got)" );
ok( ! isset( $GLOBALS['asked'] ), 'the AI is not asked' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
