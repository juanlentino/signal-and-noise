<?php
/**
 * /notes render short-circuit: a feed request must not be answered with HTML.
 *
 * GET /notes/?feed=rss2 resolves to the notes Page, so the route predicate is
 * true; core has already sent an RSS Content-Type by template_redirect, and the
 * closure printed the HTML index under it (#313). The closure guards is_feed()
 * first.
 *
 * The template_redirect handlers are driven for real (hooks captured at load),
 * up to the point where the renderer would print and exit.
 */

if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/' );
}

$GLOBALS['__hooks'] = array();
function add_action( $tag, $cb, $prio = 10, $args = 1 ) {
	$GLOBALS['__hooks'][ $tag ][] = $cb;
	return true;
}
function add_filter( $tag, $cb, $prio = 10, $args = 1 ) {
	return true;
}
function is_admin() {
	return false;
}
function is_search() {
	return false;
}
function get_query_var( $name ) {
	return '';
}
function wp_parse_url( $url, $part = -1 ) {
	return parse_url( $url, $part );
}
// The last thing the closure calls before it includes the renderer and exits.
function sn_edge_cache_template_redirect() {
	throw new RuntimeException( 'about to print the HTML index' );
}
function is_feed() {
	return ! empty( $GLOBALS['__is_feed'] );
}
function is_page( $slug = '' ) {
	return true; // /notes/?feed=rss2 resolves to the notes Page.
}
function is_tag() {
	return false;
}
function sanitize_text_field( $s ) {
	return trim( (string) $s );
}
function wp_unslash( $s ) {
	return $s;
}
function get_theme_file_path( $file ) {
	return __DIR__ . '/../' . $file;
}
function get_page_by_path( $path ) {
	return (object) array( 'ID' => 6 );
}
function get_queried_object() {
	return empty( $GLOBALS['__no_entry'] ) ? (object) array( 'post_type' => 'page', 'post_name' => 'notes' ) : null;
}
function get_queried_object_id() {
	return empty( $GLOBALS['__no_entry'] ) ? 6 : 0;
}
class WP_Query { public $is_404 = true; }
function status_header( $code ) {
	$GLOBALS['__status'] = $code;
}
function home_url( $path = '' ) {
	return 'https://example.test' . $path;
}

require __DIR__ . '/../inc/notes-es.php';
require __DIR__ . '/../inc/page-notes-template.php';

$pass = 0;
$fail = 0;
function ok( $cond, $label ) {
	global $pass, $fail;
	if ( $cond ) {
		$pass++;
		echo "PASS: $label\n";
	} else {
		$fail++;
		echo "FAIL: $label\n";
	}
}

$_SERVER['REQUEST_URI'] = '/notes/?feed=rss2';
function prints_the_index() {
	foreach ( $GLOBALS['__hooks']['template_redirect'] as $cb ) {
		try {
			$cb();
		} catch ( RuntimeException $e ) {
			return true;
		}
	}
	return false;
}

// Negative control first: on the plain page the closure DOES print the index,
// so a guard that fails open is distinguishable from one that never ran.
$GLOBALS['__is_feed'] = false;
ok( prints_the_index(), 'control: the plain /notes request is routed to the notes renderer' );

$GLOBALS['__is_feed'] = true;
ok( ! prints_the_index(), '/notes/?feed=rss2 is left to the feed template (#313)' );

// WordPress has no entry for /notes/tags/ and has answered 404 by then.
$GLOBALS['__is_feed']   = false;
$GLOBALS['__no_entry']  = true;
$GLOBALS['wp_query']    = new WP_Query();
$_SERVER['REQUEST_URI'] = '/notes/tags/';
ok( prints_the_index() && 200 === ( $GLOBALS['__status'] ?? null ) && false === $GLOBALS['wp_query']->is_404, '/notes/tags/ prints the tag index with status 200' );

// And the is_feed() bail comes first in the closure, by text.
$src = (string) file_get_contents( __DIR__ . '/../inc/page-notes-template.php' );
ok(
	1 === preg_match( '/template_redirect\',\s*function\(\)\s*\{\s*(?:\/\/[^\n]*\n\s*)*if \( is_feed\(\) \) \{\s*return;\s*\}\s*if \( ! sn_notes_owns_request\(\) \)/s', $src ),
	'the template_redirect render closure bails on is_feed() before anything else (#313)'
);

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
