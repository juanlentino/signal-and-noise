<?php
/**
 * The theme's own words on a Spanish page: the availability line, the credited
 * roles, the newest note's line and the "not found" page.
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', '/' ); }
define( 'SN_AVAILABILITY_TEST', true );

$pass = 0; $fail = 0;
function ok( $cond, $msg ) { global $pass, $fail; if ( $cond ) { $pass++; echo "PASS: $msg\n"; } else { $fail++; echo "FAIL: $msg\n"; } }

$GLOBALS['es'] = true; $GLOBALS['identity'] = array(); $GLOBALS['home'] = 'https://x.test/inicio/';
function sn_theme_is_spanish() { return $GLOBALS['es']; }
function sn_theme_t( $en, $es ) { return $GLOBALS['es'] ? $es : $en; }
function sn_lang_spanish_url_for( $p ) { return $GLOBALS['home']; }
function get_option( $k, $d = false ) { return 'sn_settings' === $k ? array( 'identity' => $GLOBALS['identity'] ) : $d; }
function add_shortcode() {}
function add_filter() {}
function add_action() {}
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return (string) $s; }
$root = dirname( __DIR__ );
require $root . '/inc/availability.php';
require $root . '/inc/404-recovery.php';
require $root . '/inc/discography-render.php';

echo "Group: availability\n";
$GLOBALS['identity'] = array( 'availability' => 'Available', 'availability_es' => ' Disponible <b> ' );
ok( str_contains( sn_availability_shortcode(), '__text">Disponible &lt;b&gt;</span>' ), 'the Spanish line, escaped' );
$GLOBALS['identity'] = array( 'availability' => 'Available' );
ok( str_contains( sn_availability_shortcode(), '__text" lang="en">Available</span>' ), 'without one, the English line marked as English' );
$GLOBALS['identity'] = array( 'availability' => '', 'availability_es' => 'Disponible' );
ok( '' === sn_availability_shortcode(), 'an empty English line hides both' );
$GLOBALS['es'] = false; $GLOBALS['identity'] = array( 'availability' => 'Available', 'availability_es' => 'Disponible' );
ok( str_contains( sn_availability_shortcode(), '__text">Available</span>' ), 'an English page shows the English line' );

echo "Group: roles\n";
ok( 'Mixing' === sn_discography_role_label( 'Mixing' ), 'English on an English page' );
$GLOBALS['es'] = true;
ok( 'Mezcla' === sn_discography_role_label( 'Mixing' ) && 'Manager' === sn_discography_role_label( 'Manager' ), 'Spanish on a Spanish page; a role without a Spanish name shows as it is' );

echo "Group: not found\n";
ok( array( '404-es.php', '404.php' ) === sn_404_template_hierarchy( array( '404.php' ) ), 'under a Spanish page: templates/404-es.html' );
$GLOBALS['es'] = false;
ok( array( '404.php' ) === sn_404_template_hierarchy( array( '404.php' ) ), 'elsewhere: templates/404.html' );
ok( str_contains( sn_404_spanish_door(), 'href="https://x.test/inicio/"' ) && str_contains( sn_404_spanish_door(), 'lang="es-AR"' ), 'the English one has a line in Spanish that leads to /inicio/' );
$GLOBALS['home'] = '';
ok( '' === sn_404_spanish_door(), 'none until the Spanish home is published' );
// The two templates are one page in two languages: the same blocks and classes.
$bones = static function ( $file ) use ( $root ) {
	preg_match_all( '~<!-- /?wp:[a-z0-9/-]+|class="[^"]*"~', (string) file_get_contents( "$root/templates/$file" ), $m );
	return $m[0];
};
ok( count( $bones( '404.html' ) ) > 20 && $bones( '404.html' ) === $bones( '404-es.html' ), 'both templates have the same blocks and classes: change one, change the other' );

foreach ( array( '404.html', '404-es.html' ) as $file ) {
	preg_match( '~<!-- wp:search (\{.*\}) /-->~', (string) file_get_contents( "$root/templates/$file" ), $m );
	$search = json_decode( $m[1] ?? '', true );
	ok( ! empty( $search['placeholder'] ) && str_contains( $search['label'], rtrim( $search['placeholder'], '…' ) ), "$file: the name of the search field holds the words it shows" );
}

echo "Result: $pass passed, $fail failed.\n";
exit( $fail ? 1 : 0 );
