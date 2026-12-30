<?php
/**
 * Standalone fixture tests for the /?s= -> /notes/?s= search funnel
 * helper in inc/page-notes-template.php (v9.8.0).
 *
 * inc/page-notes-template.php registers hooks at load, so we stub the
 * registrars (add_action/add_filter) as no-ops and exercise the pure
 * URL-builder directly.
 *
 * @since theme v9.8.0
 */

// SECURITY: Prevent web access. Test fixture, not a runtime module.
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/' );
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action() {
		return true;
	}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $callback ) {
		$GLOBALS['__filters'][ $hook ] = $callback;
		return true;
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $s ) {
		// Core removes percent-encoded characters as well as tags.
		return trim( preg_replace( array( '/<[^>]*>/', '/%[a-f0-9]{2}/i' ), '', (string) $s ) );
	}
}
if ( ! function_exists( 'home_url' ) ) {
	function home_url( $path = '' ) {
		return 'https://example.test' . $path;
	}
}
if ( ! function_exists( 'add_query_arg' ) ) {
	// Minimal stub: WP's real add_query_arg does NOT urlencode values
	// (urlencode=false), so the helper pre-encodes with rawurlencode().
	function add_query_arg( $key, $value, $url ) {
		$sep = ( strpos( $url, '?' ) === false ) ? '?' : '&';
		return $url . $sep . $key . '=' . $value;
	}
}

// What the main query holds: the queried object's id and the slug it asked for.
$GLOBALS['__held'] = 0;
$GLOBALS['__name'] = '';
function wp_unslash( $v ) { return $v; }
$GLOBALS['__is_page'] = false; // The Notes page is the posts page, where core says false.
function is_page( $slug = '' ) { return $GLOBALS['__is_page']; }
function get_queried_object_id() { return $GLOBALS['__held']; }
$GLOBALS['__entry'] = null; // That object's type and slug, for the cases that turn on them. The Notes page is number 6.
function get_queried_object() { return $GLOBALS['__entry'] ?? ( 6 === $GLOBALS['__held'] ? (object) array( 'post_type' => 'page', 'post_name' => 'notes' ) : null ); }
function is_attachment() { return str_contains( $_SERVER['REQUEST_URI'], 'attachment' ); } // As in core, the query's word and not the entry's.
function get_query_var( $var, $default = '' ) { return 'name' === $var ? $GLOBALS['__name'] : $default; }
function get_page_by_path( $path ) { return 'notes' === $path ? (object) array( 'ID' => 6 ) : null; }

require __DIR__ . '/../inc/page-notes-template.php';
require __DIR__ . '/../inc/notes-es.php';
require __DIR__ . '/../inc/notes-index-helpers-paging.php';
require __DIR__ . '/../inc/notes-index-helpers-search.php';

$pass = 0; $fail = 0;
function ok( $cond, $label ) {
	global $pass, $fail;
	if ( $cond ) { $pass++; echo "PASS: $label\n"; }
	else { $fail++; echo "FAIL: $label\n"; }
}
set_error_handler( static function ( $no, $message ) { ok( false, 'PHP says: ' . $message ); return true; } );

ok( sn_notes_search_redirect_target( '' ) === 'https://example.test/notes/', 'empty term -> bare /notes/' );
ok( sn_notes_search_redirect_target( 'provenance' ) === 'https://example.test/notes/?s=provenance', 'term -> /notes/?s=term' );
ok( strpos( sn_notes_search_redirect_target( 'hello world' ), 's=hello%20world' ) !== false, 'multi-word term is url-encoded' );
ok( strpos( sn_notes_search_redirect_target( '<b>x</b>' ), 's=x' ) !== false, 'tags stripped before redirect' );


// ── v12.13.0: a tag archive has no page 2, so its old paginated URLs 301 home ──
// The pagination removal would otherwise have INTRODUCED a defect: WP's main
// query still parses `paged` and still believes /tag/x/page/2/ exists, so it
// would answer 200 while the renderer — which ignores `paged` now — served page
// ONE's content there. A duplicate of the archive, at a URL Google has crawled,
// carrying a self-canonical asserting it is the original.
$T = 'https://example.test/tag/provenance/';
ok( $T === sn_notes_paged_tag_target( true, '', 2, $T ), 'page 2 of a tag redirects to the archive' );
ok( $T === sn_notes_paged_tag_target( true, '', 9, $T ), 'so does any deeper page' );
ok( '' === sn_notes_paged_tag_target( true, '', 1, $T ), 'page 1 is the archive itself — never redirect it (that is the loop)' );
ok( '' === sn_notes_paged_tag_target( true, '', 0, $T ), 'an unpaged request is page 1' );

// THE GUARD THAT MATTERS MOST. A searched tag still paginates, because
// sn_notes_query_posts() keeps sn_notes_per_page() whenever a term is present.
// Redirecting those would strand a reader on page 1 of their own search.
ok( '' === sn_notes_paged_tag_target( true, 'signature', 2, $T ), 'a SEARCHED tag keeps its pages — the one case that still pages' );
ok( '' === sn_notes_paged_tag_target( true, 'signature', 5, $T ), 'at any depth' );

ok( '' === sn_notes_paged_tag_target( false, '', 2, $T ), 'not a tag: untouched (search and the index own their own paging)' );
ok( '' === sn_notes_paged_tag_target( true, '', 2, '' ), 'no resolvable term link: serve the page rather than guess a target' );

// The extraction itself is the point: the hook stubs add_action() to a no-op in
// this suite, so a closure carrying this logic could not be exercised at all.
$sn_tpl = (string) file_get_contents( __DIR__ . '/../inc/page-notes-template.php' );
ok( 1 === preg_match( '/function sn_notes_paged_tag_target\(/', $sn_tpl ), 'the decision is a pure function, not buried in the closure' );
ok( 1 === preg_match( '/wp_safe_redirect\( \$target, 301 \)/', $sn_tpl ), '301, not 302: these URLs are gone permanently and should hand over their signal' );


// ── Retired tags moved to the plugin's one map (tag-retired-map.php) ──────────
// Two maps ran at different priorities and one silently overrode the other.
$sn_tpl = (string) file_get_contents( __DIR__ . '/../inc/page-notes-template.php' );
ok( 0 === preg_match( '/function sn_notes_retired_tags?\(|wp_safe_redirect\( home_url\( \$sn_gone/', $sn_tpl ), 'the theme keeps no retired-tag map of its own' );

// 14.4.3: the index is one page; its page-2 URLs are the same page.
ok( '/notes/' === sn_notes_paged_index_target( '/notes/', '', 2 ), '/notes/?paged=2 goes to /notes/' );
ok( '/notes/' === sn_notes_paged_index_target( '/notes/page/2/', '', 0 ) && '/notes/' === sn_notes_paged_index_target( '/notes/page/7', '', 0 ), '/notes/page/N/ goes to /notes/, slash or not' );
ok( '' === sn_notes_paged_index_target( '/notes/', 'c2pa', 2 ), 'a search keeps its pages' );
ok( '' === sn_notes_paged_index_target( '/notes/', '', 0 ) && '' === sn_notes_paged_index_target( '/notes/', '', 1 ), 'page 1 is served' );
ok( '' === sn_notes_paged_index_target( '/notes/page-two/', '', 2 ) && '' === sn_notes_paged_index_target( '/notes/some-note/', '', 2 ) && '' === sn_notes_paged_index_target( '/tag/c2pa/', '', 2 ), 'a note, a lookalike and a tag are left alone' );

// ── The /notes routes answer for their own page only ─────────────────────────
$at = static function ( $fn, $uri, $held = 0, $name = '' ) {
	$_SERVER['REQUEST_URI'] = $uri;
	$GLOBALS['__held']      = $held;
	$GLOBALS['__name']      = $name;
	return $fn();
};
$index = 'sn_notes_is_index_request';
$tags  = 'sn_notes_is_tags_request';
ok( $at( $index, '/notes/', 6 ) && $at( $index, '/notes/?s=music', 6 ) && $at( $index, '/notes/?p=40', 6 ), '/notes is the list while the main query holds the Notes page' );
ok( $at( $index, '/Notes/', 6 ) === false && $at( $index, '//notes/', 6 ), 'the path is compared as written, extra slashes aside' );
ok( $at( $index, '/notes/', 0 ) && $at( $index, '/notes/', 0, 'notes' ), '/notes is the list when the main query holds nothing' );
ok( ! $at( $index, '/notes/?pagename=other', 40, 'other' ), '/notes is not the list when the main query holds another entry' );
ok( ! $at( $index, '/notes/?pagename=nothing', 0, 'nothing' ), '/notes is not the list when the main query asked for another slug and found nothing' );
$GLOBALS['__is_page'] = true; // Core says so for any page with that slug or title, at any address.
ok( ! $at( $index, '/about/notes/', 40 ), 'a page named notes at another address is not the list' );
ok( $at( $index, '/notes/', 6 ), 'the Notes page is the list also where core calls it a page' );
ok( $at( $index, '/?page_id=6', 6 ), 'and at an address that names it by its number' );
$GLOBALS['__is_page'] = false;
$GLOBALS['__entry']   = (object) array( 'term_id' => 6 );
ok( ! $at( $index, '/notes/?name=&pagename=&cat=6', 6 ), 'a category with the number of the Notes page is not the list' );
$GLOBALS['__entry']   = null;
ok( ! $at( $index, '/notes/?author=99', 99 ) && ! $at( $tags, '/notes/tags/?author=99', 99 ), 'an author who does not exist is neither the list nor the glossary' );
ok( $at( $tags, '/notes/tags/', 0, 'tags' ), '/notes/tags is the glossary' );
ok( ! $at( $tags, '/notes/tags/?pagename=other', 40, 'other' ), '/notes/tags is not the glossary when the main query holds an entry' );
$GLOBALS['__entry'] = (object) array( 'post_type' => 'attachment', 'post_name' => 'tags' );
ok( $at( $tags, '/notes/tags/', 40, 'tags' ), 'an upload named tags leaves /notes/tags to the glossary' );
$GLOBALS['__entry'] = (object) array( 'post_type' => 'attachment', 'post_name' => 'other' );
ok( ! $at( $tags, '/notes/tags/?pagename=other', 40, 'other' ) && ! $at( $tags, '/notes/tags/?name=&attachment_id=40', 40 ), 'an upload with another slug is not the glossary, whether the query names its slug or its number' );
ok( ! $at( $index, '/notes/?pagename=&attachment_id=40', 40 ), 'nor is it the list' );
$GLOBALS['__entry'] = (object) array( 'post_type' => 'post', 'post_name' => 'tags' );
ok( ! $at( $tags, '/notes/tags/', 40, 'tags' ) && ! $at( $tags, '/notes/tags/?attachment_id=40&post_type=post', 40, 'tags' ), 'a note named tags is its own page, also when the query asks for it as an upload' );
$GLOBALS['__entry'] = null;
ok( ! $at( $tags, '/notes/tags/?name=nothing', 0, 'nothing' ), '/notes/tags is not the glossary when the main query asked for another slug' );
ok( ! $at( 'sn_notes_owns_request', '/notes/?pagename=other', 40, 'other' ), 'the shared gate gives the same answer' );
ok( 1 === preg_match( "/if \\( '' !== \\\$sn_idx && sn_notes_holds_own_query\\(\\) \\)/", $sn_tpl ), 'so does the page-2 redirect' );

// A slug outside ASCII travels percent-encoded, and the path keeps it.
ok( ! $at( $index, '/notes/%E9%9F%B3%E6%A5%BD/', 40, 'x' ) && ! $at( $index, '/notes/%E9%9F%B3%E6%A5%BD/', 0 ), 'a note with a Japanese slug is not /notes' );
ok( ! $at( $tags, '/notes/tags%D0%BC/', 0 ), 'a slug that starts with "tags" and goes on in Cyrillic is not /notes/tags' );

// A search view tells search engines not to list it; the plugin prints the list this filter returns.
$robots = $GLOBALS['__filters']['sn_seo_robots_directives'];
ok( array( 'index' ) === $robots( array( 'index' ) ), 'without a search the robots directives stay as they come' );
$_GET['s'] = 'music';
ok( in_array( 'noindex', $robots( array( 'max-snippet:-1' ) ), true ), 'a search view gets noindex' );
unset( $_GET['s'] );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
