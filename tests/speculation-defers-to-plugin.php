<?php
/**
 * Tests: the theme's speculation filter is the fallback, never the override.
 *
 * The companion plugin has an owner switch (perf.speculative_loading): on, its
 * sn_speculation_configuration() sets prerender/moderate; off, it returns
 * core's own configuration. The theme used to force prerender/moderate after
 * it, so the switch did nothing on the front end. Three states are pinned on
 * the bytes core 7.2.0 itself prints (wp_print_speculation_rules() through the
 * real wp_print_inline_script_tag(), fetched by tools/fetch-wp-test-core.sh),
 * because the Cloudflare policy pins this block's hash (docs/CSP.md):
 *
 *   plugin absent      the theme's prerender/moderate, as before
 *   plugin, switch on  the live block, byte for byte (SN_SPEC_ON)
 *   plugin, switch off core's default; its hash is the one docs/CSP.md records
 *
 * The plugin is not in this repo, so the two stand-ins below mirror its
 * inc/speculation-rules.php. Each state runs in both registration orders: the
 * theme must look for the plugin when the filter runs, not when the file loads.
 *
 * Run: php tests/speculation-defers-to-plugin.php
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', '/' ); }
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

const SN_SPEC_ABSENT = 'sha256-nWK0yAmDScfo0ekKZfG5CC05sDDDT6r7kviwn7NehK4=';
const SN_SPEC_ON     = 'sha256-csicUMc8FZIY/sWD/ykN5CPVG1RKeNt0Z9wMltjrt4I='; // The live block, in the Cloudflare policy.
const SN_SPEC_OFF    = 'sha256-e19PR7/oWVDBa6TdvBeUye2bV1TNHhkHNxaJFzsjSPo='; // Recorded in docs/CSP.md.

// ── WP stubs: a filter registry that keeps priority and registration order ──
$GLOBALS['__f'] = array();
function add_filter( $hook, $cb, $priority = 10, $args = 1 ) { $GLOBALS['__f'][ $hook ][ $priority ][] = array( $cb, $args ); return true; }
function add_action( $hook, $cb, $priority = 10, $args = 1 ) { return add_filter( $hook, $cb, $priority, $args ); }
function has_filter( $hook, $cb = false ) {
	foreach ( $GLOBALS['__f'][ $hook ] ?? array() as $priority => $entries ) {
		foreach ( $entries as $entry ) {
			if ( $entry[0] === $cb ) { return $priority; }
		}
	}
	return false;
}
function apply_filters( $hook, $value, ...$rest ) {
	$by_priority = $GLOBALS['__f'][ $hook ] ?? array();
	ksort( $by_priority );
	foreach ( $by_priority as $entries ) {
		foreach ( $entries as $entry ) {
			$value = $entry[0]( ...array_slice( array_merge( array( $value ), $rest ), 0, $entry[1] ) );
		}
	}
	return $value;
}
function do_action( $hook, ...$args ) {}
$GLOBALS['__logged_in'] = false;
function is_user_logged_in() { return $GLOBALS['__logged_in']; }
function get_option( $name ) { return 'permalink_structure' === $name ? '/%postname%/' : false; }
function home_url( $path = '' ) { return 'https://juanlentino.com' . $path; }
function site_url( $path = '' ) { return 'https://juanlentino.com' . $path; }
function content_url() { return 'https://juanlentino.com/wp-content'; }
function plugins_url() { return 'https://juanlentino.com/wp-content/plugins'; }
function wp_upload_dir( $time = null, $create = true ) { return array( 'baseurl' => 'https://juanlentino.com/wp-content/uploads' ); }
function get_template_directory_uri() { return 'https://juanlentino.com/wp-content/themes/signal-and-noise'; }
function get_stylesheet_directory_uri() { return get_template_directory_uri(); }
function trailingslashit( $s ) { return rtrim( (string) $s, '/\\' ) . '/'; }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function wp_json_encode( $data, $flags = 0 ) { return json_encode( $data, $flags ); }

require_once __DIR__ . '/lib/wp-inline-script.php';
snt_require_wp_inline_script();
snt_require_wp_speculation_rules();

// ── The plugin's two callbacks (signal-and-noise-tools, inc/speculation-rules.php) ──
$GLOBALS['__switch'] = true;
function sn_speculation_configuration( $config ) {
	if ( null === $config || ! $GLOBALS['__switch'] ) { return $config; }
	return array( 'mode' => 'prerender', 'eagerness' => 'moderate' );
}
function sn_speculation_href_exclude_paths( $paths, $mode ) {
	$paths   = (array) $paths;
	$paths[] = '/contact/*';
	return array_values( array_unique( $paths ) );
}

// The theme loads with no plugin registered: a check made at file load would
// conclude "absent" here and keep forcing its value in every state below.
require_once __DIR__ . '/../inc/speculation.php';
$theme_filters = $GLOBALS['__f'];
ok( array( 'wp_speculation_rules_configuration' ) === array_keys( $theme_filters ) && 'sn_speculation_config' === ( $theme_filters['wp_speculation_rules_configuration'][10][0][0] ?? null ), 'the theme registers one callback, on wp_speculation_rules_configuration at priority 10, and no exclude list' );

/**
 * What core prints for one state.
 *
 * @param string $plugin 'absent', 'on' or 'off'.
 * @param bool   $theme_first Register the theme's filter before the plugin's.
 * @return array{html:string,body:string,hash:string,rules:mixed}
 */
function sn_test_state( $plugin, $theme_first = false ) {
	$GLOBALS['__f']      = $theme_first ? $GLOBALS['theme_filters'] : array();
	$GLOBALS['__switch'] = 'on' === $plugin;
	if ( 'absent' !== $plugin ) {
		add_filter( 'wp_speculation_rules_configuration', 'sn_speculation_configuration' );
		add_filter( 'wp_speculation_rules_href_exclude_paths', 'sn_speculation_href_exclude_paths', 10, 2 );
	}
	if ( ! $theme_first ) {
		add_filter( 'wp_speculation_rules_configuration', 'sn_speculation_config' );
	}
	ob_start();
	wp_print_speculation_rules();
	$html = (string) ob_get_clean();
	$body = preg_match( '#^<script type="speculationrules">(.*)</script>\n$#s', $html, $m ) ? $m[1] : '';
	return array( 'html' => $html, 'body' => $body, 'hash' => 'sha256-' . base64_encode( hash( 'sha256', $body, true ) ), 'rules' => json_decode( $body, true ) );
}

foreach ( array( false => 'plugin registered first', true => 'theme registered first' ) as $theme_first => $order ) {
	echo "\nGroup: $order\n";
	$on  = sn_test_state( 'on', (bool) $theme_first );
	$off = sn_test_state( 'off', (bool) $theme_first );
	ok( SN_SPEC_ON === $on['hash'], "switch on: the live block, byte for byte: computed {$on['hash']}" );
	ok( 'moderate' === ( $on['rules']['prerender'][0]['eagerness'] ?? null ), 'switch on: prerender, moderate' );
	ok( SN_SPEC_OFF === $off['hash'], "switch off: core's default, the hash docs/CSP.md records: computed {$off['hash']}" );
	ok( array( 'prefetch' ) === array_keys( (array) $off['rules'] ) && 'conservative' === ( $off['rules']['prefetch'][0]['eagerness'] ?? null ), 'switch off: the theme steps aside, so core prints prefetch, conservative' );
	ok( false !== strpos( $off['body'], '"/contact/*"' ) && false === strpos( $off['body'], 'no-prerender' ), 'switch off: the plugin\'s /contact/* exclusion stays; core drops the no-prerender selector' );
}

echo "\nGroup: plugin absent, the theme is the fallback\n";
$absent = sn_test_state( 'absent' );
ok( SN_SPEC_ABSENT === $absent['hash'], "the same bytes as before the change: computed {$absent['hash']}" );
ok( 'moderate' === ( $absent['rules']['prerender'][0]['eagerness'] ?? null ) && false === strpos( $absent['body'], '/contact/' ), 'prerender, moderate, and no exclusion of the theme\'s own' );
ok( str_replace( ',"/contact/*"', '', $on['body'] ) === $absent['body'], 'it differs from the live block by the plugin\'s exclusion only' );

echo "\nGroup: the tag, and core's own off\n";
ok( 1 === substr_count( $on['html'], '<script' ) && false === strpos( $on['html'], 'nonce=' ) && "\n" === substr( $on['body'], 0, 1 ) && "\n" === substr( $on['body'], -1 ), 'one static speculationrules tag; core wraps the JSON in one newline each side' );
$GLOBALS['__logged_in'] = true;
ok( '' === sn_test_state( 'off' )['html'] && '' === sn_test_state( 'on' )['html'] && '' === sn_test_state( 'absent' )['html'], 'a signed-in visitor gets no rules in any state' );
$GLOBALS['__logged_in'] = false;

echo "\nGroup: the owner's record\n";
$doc = (string) file_get_contents( __DIR__ . '/../docs/CSP.md' );
ok( false !== strpos( $doc, SN_SPEC_ON ) && false !== strpos( $doc, SN_SPEC_OFF ), 'docs/CSP.md names both hashes: the live one and the one to add before the switch goes off' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
