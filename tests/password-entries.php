<?php
/**
 * Fixture tests for inc/password-entries.php: an entry with a password stays
 * out of the listings of the main query, of the query block and of the
 * previous/next links.
 *
 * Run: php tests/password-entries.php
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}
define( 'ABSPATH', '/' );

$GLOBALS['__hooks'] = array();
$GLOBALS['__admin'] = false;
function add_action( $tag, $cb ) { $GLOBALS['__hooks'][ $tag ][] = $cb; }
function add_filter( $tag, $cb ) { $GLOBALS['__hooks'][ $tag ][] = $cb; }
function is_admin() { return $GLOBALS['__admin']; }
function get_option( $key ) { return 'sticky_posts' === $key ? array( 40, 41 ) : false; }
function get_post_field( $field, $id ) { return 'post_password' === $field && 40 === $id ? 'pw' : ''; }

/** The parts of core's WP_Query the hook reads. */
class WP_Query {
	public $is_posts_page = false;
	public function __construct( public $kind, public $vars = array(), public $main = true ) {}
	public function is_main_query() { return $this->main; }
	public function is_singular() { return 'single' === $this->kind; }
	public function is_home() { return 'home' === $this->kind; }
	public function get( $key, $default = '' ) { return $this->vars[ $key ] ?? $default; }
	public function set( $key, $value ) { $this->vars[ $key ] = $value; }
}

require __DIR__ . '/../inc/password-entries.php';

$pass = 0;
$fail = 0;
function ok( $cond, $label ) {
	global $pass, $fail;
	if ( $cond ) { ++$pass; echo "PASS: $label\n"; } else { ++$fail; echo "FAIL: $label\n"; }
}
function run( WP_Query $query ) {
	foreach ( $GLOBALS['__hooks']['pre_get_posts'] ?? array() as $cb ) {
		$cb( $query );
	}
	return $query->vars;
}

foreach ( array( 'archive', 'search', 'feed' ) as $kind ) {
	ok( array( 'has_password' => false ) === run( new WP_Query( $kind ) ), "main query, $kind: entries with a password stay out" );
}
$home = run( new WP_Query( 'home', array( 'post__not_in' => array( 7 ) ) ) );
ok( false === ( $home['has_password'] ?? null ), 'main query, home: entries with a password stay out' );
ok( array( 7, 40 ) === $home['post__not_in'], 'home: a sticky with a password is not put back on top, other stickies are' );

$posts_page                = new WP_Query( 'single' );
$posts_page->is_posts_page = true;
ok( false === ( run( $posts_page )['has_password'] ?? null ), 'the posts page lists the same way when the request also names an entry' );

ok( array() === run( new WP_Query( 'single' ) ), 'the entry\'s own address is left alone' );

$block = static function ( $vars ) {
	foreach ( $GLOBALS['__hooks']['query_loop_block_query_vars'] ?? array() as $cb ) {
		$vars = $cb( $vars );
	}
	return $vars;
};
$listed = $block( array( 'post_type' => 'post', 'post__not_in' => array( 7 ) ) );
ok( false === ( $listed['has_password'] ?? null ) && 'post' === $listed['post_type'], 'the query block: entries with a password stay out' );
ok( array( 7, 40 ) === $listed['post__not_in'], 'the query block: a sticky with a password is not put back on top' );
ok( array( 'has_password' => true ) === $block( array( 'has_password' => true ) ), 'the query block: a has_password already set is kept' );
ok( array() === run( new WP_Query( 'archive', array(), false ) ), 'a query other than the main one is left alone' );
ok( array( 'has_password' => true ) === run( new WP_Query( 'archive', array( 'has_password' => true ) ) ), 'a has_password already set is kept' );
$GLOBALS['__admin'] = true;
ok( array() === run( new WP_Query( 'archive' ) ), 'the admin is left alone' );

foreach ( array( 'get_previous_post_where', 'get_next_post_where' ) as $tag ) {
	$where = 'WHERE p.post_type = \'post\'';
	foreach ( $GLOBALS['__hooks'][ $tag ] ?? array() as $cb ) {
		$where = $cb( $where );
	}
	ok( "WHERE p.post_type = 'post' AND p.post_password = ''" === $where, "$tag skips entries with a password" );
}

ok( false !== strpos( (string) file_get_contents( __DIR__ . '/../functions.php' ), "require_once __DIR__ . '/inc/password-entries.php';" ), 'functions.php loads the file' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
