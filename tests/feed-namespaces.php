<?php
/**
 * Tests: the feed's extra namespaces (media:, sn:) reach core by its 7.2
 * `wp_feed_namespaces` filter, and by the older `rss2_ns` action where core
 * has no such filter. A feed reader must see the same declarations either way.
 *
 * Each path builds the root element the way core's templates do (7.2.0:
 * wp_feed_namespaces( $type ), then do_action( "{$family}_ns" ); before 7.2:
 * the defaults written into the template, then the action), parses it as XML
 * and compares the namespace set. A namespace declared twice is not
 * well-formed XML, so a root that does not parse is a failure here.
 *
 * Runs core's own wp_get_feed_namespaces() (feed.php, fetched by
 * tools/fetch-wp-test-core.sh) and ends RED without it.
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', '/' ); }
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

$GLOBALS['__filters'] = array();
function add_filter( $hook, $cb, $priority = 10, $accepted_args = 1 ) { $GLOBALS['__filters'][ $hook ][] = array( $cb, $accepted_args ); return true; }
function add_action( $hook, $cb, $priority = 10, $accepted_args = 1 ) { return add_filter( $hook, $cb, $priority, $accepted_args ); }
function apply_filters( $hook, $value, ...$args ) {
	foreach ( $GLOBALS['__filters'][ $hook ] ?? array() as $entry ) {
		$value = $entry[0]( ...array_slice( array_merge( array( $value ), $args ), 0, $entry[1] ) );
	}
	return $value;
}
function do_action( $hook, ...$args ) { foreach ( $GLOBALS['__filters'][ $hook ] ?? array() as $entry ) { $entry[0]( ...array_slice( $args, 0, $entry[1] ) ); } }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }

require_once __DIR__ . '/lib/wp-html-api.php';
require __DIR__ . '/../inc/feed-enrichment.php';

// Core's five feed types, the action each template fires, and the defaults
// core 7.2.0 declares for it (wp_get_feed_namespaces()), which are the ones
// its 7.1 templates wrote inline.
$rss      = array( 'content' => 'http://purl.org/rss/1.0/modules/content/', 'dc' => 'http://purl.org/dc/elements/1.1/', 'atom' => 'http://www.w3.org/2005/Atom', 'sy' => 'http://purl.org/rss/1.0/modules/syndication/' );
$types    = array(
	'rss2'          => array( 'rss2_ns', $rss + array( 'wfw' => 'http://wellformedweb.org/CommentAPI/', 'slash' => 'http://purl.org/rss/1.0/modules/slash/' ) ),
	'rss2-comments' => array( 'rss2_ns', $rss ),
	'rdf'           => array( 'rdf_ns', array( 'rdf' => 'http://www.w3.org/1999/02/22-rdf-syntax-ns#', 'dc' => 'http://purl.org/dc/elements/1.1/', 'sy' => 'http://purl.org/rss/1.0/modules/syndication/', 'admin' => 'http://webns.net/mvcb/', 'content' => 'http://purl.org/rss/1.0/modules/content/' ) ),
	'atom'          => array( 'atom_ns', array( 'thr' => 'http://purl.org/syndication/thread/1.0' ) ),
	'atom-comments' => array( 'atom_ns', array( 'thr' => 'http://purl.org/syndication/thread/1.0' ) ),
);
$ours     = array( 'media' => 'http://search.yahoo.com/mrss/', 'sn' => 'https://juanlentino.com/ns/feed' );
$expected = array();
foreach ( $types as $type => $t ) {
	$expected[ $type ] = $t[1] + ( 'rss2_ns' === $t[0] ? $ours : array() );
	ksort( $expected[ $type ] );
}

/** The namespaces an XML parser reads off a root element, or null when it is not well-formed. */
function sn_test_root_namespaces( $attributes ) {
	$doc = new DOMDocument();
	if ( ! @$doc->loadXML( '<root ' . $attributes . '></root>' ) ) {
		return null;
	}
	$found = array();
	foreach ( ( new DOMXPath( $doc ) )->query( 'namespace::*', $doc->documentElement ) as $node ) {
		if ( 'xml' !== $node->localName ) { $found[ $node->localName ] = $node->nodeValue; }
	}
	ksort( $found );
	return $found;
}

/** One root's attributes: what core prints first, then what the action adds. */
function sn_test_feed_root( $type, $action, $legacy_defaults ) {
	ob_start();
	if ( null !== $legacy_defaults ) {
		foreach ( $legacy_defaults as $prefix => $uri ) { echo 'xmlns:' . $prefix . '="' . $uri . '"' . "\n\t"; }
	} else {
		wp_feed_namespaces( $type );
	}
	do_action( $action );
	return (string) ob_get_clean();
}

echo "Group: core before 7.2 (no wp_feed_namespaces): the rss2_ns action declares them\n";
ok( ! function_exists( 'wp_feed_namespaces' ), 'core\'s feed.php is not loaded yet, as on WordPress 7.0 and 7.1' );
$before = array();
foreach ( $types as $type => $t ) {
	$before[ $type ] = sn_test_root_namespaces( sn_test_feed_root( $type, $t[0], $t[1] ) );
	ok( $expected[ $type ] === $before[ $type ], "$type: well-formed, and declares exactly the expected namespaces" );
}

echo "\nGroup: core 7.2: the wp_feed_namespaces filter declares them\n";
snt_require_wp_feed();
foreach ( $types as $type => $t ) {
	$after = sn_test_root_namespaces( sn_test_feed_root( $type, $t[0], null ) );
	ok( null !== $after, "$type: the root element is well-formed XML (no namespace declared twice)" );
	ok( $before[ $type ] === $after, "$type: the same namespace set as before 7.2" );
	ok( $expected[ $type ] === $after, "$type: exactly the expected namespaces" );
}
ob_start(); do_action( 'rss2_ns' ); $echoed = ob_get_clean();
ok( '' === $echoed, 'under 7.2 the rss2_ns action prints nothing: core prints the filtered set once' );
$filtered = wp_get_feed_namespaces( 'rss2' );
ok( ( $filtered['media'] ?? '' ) === $ours['media'] && ( $filtered['sn'] ?? '' ) === $ours['sn'], 'wp_get_feed_namespaces( rss2 ) carries media: and sn:' );
ok( array( 'media', 'sn' ) === array_slice( array_keys( $filtered ), -2 ), 'they follow core\'s defaults, in the order the action printed them' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
