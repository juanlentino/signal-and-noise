<?php
/**
 * Standalone fixture tests for the signal-noise/site-field Block Bindings
 * source. Stubs WP primitives; behavioral assertions on
 * sn_site_field_binding_value(), and the footer line's identical-output pin (#389).
 * @since theme v9.11.0
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', '/' ); }
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

$GLOBALS['__sources'] = array();
function register_block_bindings_source( $name, $props ) { $GLOBALS['__sources'][ $name ] = $props; return true; }
function add_action( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['__hooks'][ $h ] = $cb; return true; }
// The two year sources disagree on purpose: the pin below is red if the
// site-field source calls wp_date() itself instead of the shortcode's helper.
function signal_noise_current_year() { return '2031'; }
function wp_date( $format, $timestamp = null, $timezone = null ) { return '1999'; }
// kses over a line with no `<`, `>` or `&` is the identity; the pin below
// checks the line has none before leaning on that.
function wp_kses_post( $data ) { return (string) $data; }
function __( $s, $d = null ) { return $s; }

require __DIR__ . '/../inc/block-bindings.php';

// Registration capture, through the hook the module sets.
ok( 'sn_register_site_field_binding' === ( $GLOBALS['__hooks']['init'] ?? '' ), 'the source is registered on init' );
sn_register_site_field_binding();
$site = $GLOBALS['__sources']['signal-noise/site-field'] ?? null;
ok( is_array( $site ) && 'sn_site_field_binding_value' === ( $site['get_value_callback'] ?? '' ), 'signal-noise/site-field registered with its callback (#389)' );
ok( empty( $site['uses_context'] ), 'site-field uses no post context (a site-level line)' );

// ── signal-noise/site-field: the footer line (#389) ──────────────────
$line = function_exists( 'sn_site_field_binding_value' ) ? sn_site_field_binding_value( array( 'key' => 'copyright' ) ) : null;
ok( '© Juan Lentino 2031' === $line, 'copyright is the whole line, © Juan Lentino + the year (a paragraph binding replaces the entire content)' );
ok( false === strpos( (string) $line, '1999' ), 'the year comes through signal_noise_current_year(), the [current_year] shortcode helper, not a wp_date() of its own (the stubs return different years)' );
ok( function_exists( 'sn_site_field_binding_value' ) && null === sn_site_field_binding_value( array( 'key' => 'bogus' ) ), 'site-field: unknown key → null' );
ok( function_exists( 'sn_site_field_binding_value' ) && null === sn_site_field_binding_value( array() ), 'site-field: missing key → null' );

// IDENTICAL OUTPUT. The old footer line, captured from origin/main's
// parts/footer.html (13.4.0) as core rendered it: do_shortcode() ran on the
// part's raw markup before the paragraph block rendered, so [current_year]
// was wp_date( 'Y' ) by the time the <p> reached the page. The new line is the
// current parts/footer.html paragraph rendered the way WP_Block::replace_html()
// renders a bound rich-text attribute in 7.1 (class-wp-block.php,
// replace_rich_text): the <p> opener and closer are kept byte for byte and the
// content between them becomes wp_kses_post( source value ). Block supports
// append wp-block-paragraph to the class afterwards on both paths alike.
$old = '<p class="has-rust-color has-text-color" style="font-size:var(--wp--custom--font-size--micro);margin-top:0;margin-bottom:0">© Juan Lentino ' . signal_noise_current_year() . '</p>';
$footer = (string) file_get_contents( __DIR__ . '/../parts/footer.html' );
$m = array();
preg_match( '/<!-- wp:paragraph (\{[^\n]*"signal-noise\/site-field"[^\n]*\}) -->\s*(<p[^>]*>)(.*?)(<\/p>)/s', $footer, $m );
$args = json_decode( (string) ( $m[1] ?? '' ), true )['metadata']['bindings']['content']['args'] ?? array();
$value = (string) ( function_exists( 'sn_site_field_binding_value' ) ? sn_site_field_binding_value( $args ) : '' );
ok( ! preg_match( '/[<>&]/', $value ), 'the bound line has no <, > or &, so wp_kses_post() is the identity on it (the stub above is faithful)' );
$new = ( $m[2] ?? '' ) . wp_kses_post( $value ) . ( $m[4] ?? '' );
ok( $new === $old, 'the bound footer paragraph renders the same bytes the [current_year] paragraph did: ' . $new );
// Control: the same splice over a footer with one class dropped from the <p>
// reads red, so the pin above is byte-level and the splice path is live.
$mm = array();
preg_match( '/<!-- wp:paragraph (\{[^\n]*"signal-noise\/site-field"[^\n]*\}) -->\s*(<p[^>]*>)(.*?)(<\/p>)/s', str_replace( 'has-rust-color ', '', $footer ), $mm );
ok( '' !== ( $mm[2] ?? '' ) && ( $mm[2] . wp_kses_post( $value ) . $mm[4] ) !== $old, 'control: one class dropped from the bound <p> and the same comparison reads red' );
ok( '© Juan Lentino' === trim( (string) ( $m[3] ?? '' ) ), 'the fallback inside the bound <p> is the line without the year (what the Site Editor canvas shows behind the binding lock)' );
ok( false === strpos( $footer, '[current_year]' ), 'parts/footer.html carries no [current_year] token' );

echo "Result: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
