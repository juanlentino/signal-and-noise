<?php
/**
 * Standalone tests for the content-as-data document builder (sub-project C).
 * @since theme v10.38.0
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', '/' ); }
define( 'SN_CONTENT_JSON_TEST', true );

// --- WP stubs ---
if ( ! function_exists( 'home_url' ) ) { function home_url( $p = '' ) { return 'https://juanlentino.com' . $p; } }
$GLOBALS['__filters'] = array();
if ( ! function_exists( 'add_filter' ) ) { function add_filter( $h, $cb ) { $GLOBALS['__filters'][ $h ][] = $cb; } }
if ( ! function_exists( 'apply_filters' ) ) { function apply_filters( $h, $v, ...$a ) { foreach ( $GLOBALS['__filters'][ $h ] ?? array() as $cb ) { $v = $cb( $v, ...$a ); } return $v; } } // the_content → identity unless a test hooks it
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $s ) { return trim( preg_replace( '/<[^>]*>/', '', (string) $s ) ); } }
$GLOBALS['__posts'] = array();
function sn_test_post( $id, $args ) { $p = (object) array_merge( array( 'ID' => $id, 'post_type' => 'post', 'post_status' => 'publish', 'post_content' => '', 'post_parent' => 0, 'post_title' => '', 'post_author' => 1 ), $args ); $GLOBALS['__posts'][ $id ] = $p; return $p; }
if ( ! function_exists( 'get_post_type' ) ) { function get_post_type( $p ) { return is_object( $p ) ? $p->post_type : ( $GLOBALS['__posts'][ $p ]->post_type ?? 'post' ); } }
if ( ! function_exists( 'get_the_title' ) ) { function get_the_title( $p ) { $o = is_object( $p ) ? $p : ( $GLOBALS['__posts'][ $p ] ?? null ); return $o ? $o->post_title : ''; } }
if ( ! function_exists( 'get_permalink' ) ) { function get_permalink( $p ) { $id = is_object( $p ) ? $p->ID : $p; $o = is_object( $p ) ? $p : ( $GLOBALS['__posts'][ $p ] ?? null ); $slug = $o->post_type === 'page' ? 'about' : 'notes/some-note'; return 'https://juanlentino.com/' . ( $id === 99 ? 'about/uses' : $slug ) . '/'; } }
if ( ! function_exists( 'get_the_date' ) ) { function get_the_date( $f, $p ) { return '2026-07-01T14:32:00-04:00'; } }
if ( ! function_exists( 'get_the_modified_date' ) ) { function get_the_modified_date( $f, $p ) { return '2026-07-05T09:10:00-04:00'; } }
if ( ! function_exists( 'get_post_ancestors' ) ) { function get_post_ancestors( $p ) { $o = is_object( $p ) ? $p : ( $GLOBALS['__posts'][ $p ] ?? null ); $ids = array(); while ( $o && $o->post_parent ) { $ids[] = $o->post_parent; $o = $GLOBALS['__posts'][ $o->post_parent ] ?? null; } return $ids; } }
if ( ! function_exists( 'get_post' ) ) { function get_post( $p ) { return is_object( $p ) ? $p : ( $GLOBALS['__posts'][ $p ] ?? null ); } }
$GLOBALS['__meta'] = array();
$GLOBALS['__anchored'] = array(); // ids with an anchored version (sn_prov_machine_pointers_manifest stub below)
if ( ! function_exists( 'get_post_meta' ) ) { function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['__meta'][ $id ][ $key ] ?? ''; } }

require __DIR__ . '/../inc/note-uid.php'; // v10.49.0: canonical uid read the module now calls
require __DIR__ . '/../inc/content-json-document.php';

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }
echo "content-json document — v10.38.0\n\n";

// A Note
$note = sn_test_post( 1, array( 'post_type' => 'post', 'post_title' => 'Some Note', 'post_content' => '<p>Hello <b>world</b>.</p>' ) );
$d = sn_content_json_document( $note );
ok( $d['type'] === 'note', 'a post → type note' );
ok( $d['title'] === 'Some Note', 'title present' );
ok( $d['content_html'] === '<p>Hello <b>world</b>.</p>', 'content_html is the rendered body' );
ok( $d['content_text'] === 'Hello world.', 'content_text is tag-stripped + collapsed' );
ok( $d['date_published'] === '2026-07-01T14:32:00-04:00', 'ISO date_published' );
ok( ( $d['schema']['type'] ?? '' ) === 'Article', 'schema type Article for a Note' );
ok( isset( $d['provenance']['verify_url'] ), 'provenance reference present for a Note' );
ok( $d['breadcrumb'][0]['name'] === 'Home' && $d['breadcrumb'][1]['name'] === 'Notes' && end( $d['breadcrumb'] )['name'] === 'Some Note', 'Note breadcrumb: Home → Notes → self' );

// A Page with an ancestor (e.g. /about/uses under /about)
$page = sn_test_post( 99, array( 'post_type' => 'page', 'post_title' => 'Uses', 'post_parent' => 5, 'post_content' => '<p>Gear.</p>' ) );
sn_test_post( 5, array( 'post_type' => 'page', 'post_title' => 'About' ) );
$dp = sn_content_json_document( $page );
ok( $dp['type'] === 'page', 'a page → type page' );
ok( ( $dp['schema']['type'] ?? '' ) === 'WebPage', 'schema type WebPage for a Page' );
ok( ! isset( $dp['provenance'] ), 'no provenance key for a uid-less Page (no fabricated proof claim)' );
// A signed Page (pages opt in per subject since plugin 13.69): the twin
// carries the same provenance reference a Note does, keyed note_uid because
// that is the /verify docket's query parameter, whatever the subject kind.
$GLOBALS['__meta'][99] = array( '_sn_prov_uid' => 'CAFEBABE-cafe-4abe-8abe-cafebabecafe' );
// A uid alone is not a proof: the plugin minted uids for pages that never opted
// in (live 2026-10-18: /resume.json claimed "a Bitcoin-anchored authorship
// proof" for a page with no ledger record, and /verify said NOT PROVEN). The
// claim follows the plugin's own manifest predicate (an anchored version >= 1).
function sn_prov_machine_pointers_manifest( $id ) { return in_array( $id, $GLOBALS['__anchored'], true ) ? array( 'subject' => array( 'uid' => 'x' ) ) : null; }
$dup = sn_content_json_document( $page );
ok( ! isset( $dup['provenance'] ), 'a Page with a uid but no anchored version makes no proof claim' );
$GLOBALS['__anchored'] = array( 99 );
$dsp = sn_content_json_document( $page );
ok( ( $dsp['provenance']['note_uid'] ?? '' ) === 'cafebabe-cafe-4abe-8abe-cafebabecafe', 'a Page with a plugin uid republishes it under provenance.note_uid' );
ok( ( $dsp['provenance']['verify_url'] ?? '' ) === 'https://juanlentino.com/verify?note=cafebabe-cafe-4abe-8abe-cafebabecafe', 'a signed Page points verify_url at its own docket' );
ok( strpos( (string) ( $dsp['provenance']['note'] ?? '' ), 'page' ) !== false, 'the signed-Page proof note says page, not Note' );
$GLOBALS['__meta'] = array();
// The builder hands the finished document through sn_content_json_document
// so the plugin can add what only it can compute (content_signed). The
// filter sees the post and its return value IS the twin.
add_filter( 'sn_content_json_document', function ( $doc, $p ) { $doc['content_signed'] = 'from-plugin:' . $p->ID; return $doc; } );
$df = sn_content_json_document( $page );
ok( ( $df['content_signed'] ?? '' ) === 'from-plugin:99', 'sn_content_json_document filter can add a field and receives the post' );
$GLOBALS['__filters'] = array();
$names = array_map( function( $c ) { return $c['name']; }, $dp['breadcrumb'] );
ok( $names === array( 'Home', 'About', 'Uses' ), 'Page breadcrumb walks ancestors: Home → About → Uses' );
foreach ( array( 'a draft' => array( 'post_status' => 'draft' ), 'a private' => array( 'post_status' => 'private' ), 'a password-protected' => array( 'post_password' => 'pw' ) ) as $kind => $args ) {
	sn_test_post( 5, array( 'post_type' => 'page', 'post_title' => 'About' ) + $args );
	ok( array( 'Home', 'Uses' ) === array_column( sn_content_json_breadcrumb( $page ), 'name' ), "Page breadcrumb leaves out $kind ancestor" );
}
sn_test_post( 4, array( 'post_type' => 'page', 'post_title' => 'Top', 'post_status' => 'draft' ) );
sn_test_post( 5, array( 'post_type' => 'page', 'post_title' => 'About', 'post_parent' => 4 ) );
ok( array( 'Home', 'About', 'Uses' ) === array_column( sn_content_json_breadcrumb( $page ), 'name' ), 'Page breadcrumb keeps the published ancestors around a draft one' );
sn_test_post( 5, array( 'post_type' => 'page', 'post_title' => 'About' ) );

// Provenance uid republication (v10.45.0): the /verify page resolves a pasted
// Note URL by probing the twin's provenance.note_uid — without it, paste-a-URL
// could never work (caught live 2026-07-21). The plugin owns _sn_prov_uid;
// the twin republishes it and points verify_url at the per-note docket.
$GLOBALS['__meta'][1] = array( '_sn_prov_uid' => 'DEADBEEF-dead-4eef-8eef-deadbeefdead' );
$dv = sn_content_json_document( $note );
ok( ( $dv['provenance']['note_uid'] ?? '' ) === 'deadbeef-dead-4eef-8eef-deadbeefdead', 'twin republishes the Note uid (lowercased) when the plugin meta exists' );
ok( ( $dv['provenance']['verify_url'] ?? '' ) === 'https://juanlentino.com/verify?note=deadbeef-dead-4eef-8eef-deadbeefdead', 'verify_url points at the per-note /verify docket when a uid exists' );
// v10.49.0: the twin now reads via sn_theme_note_uid(), which TRIMS — this
// call site previously lowercased without trimming, so a uid stored with
// stray whitespace republished whitespace into the value /verify matches on.
$GLOBALS['__meta'][1] = array( '_sn_prov_uid' => "  DEADBEEF-dead-4eef-8eef-deadbeefdead\n" );
$dt = sn_content_json_document( $note );
ok( ( $dt['provenance']['note_uid'] ?? '' ) === 'deadbeef-dead-4eef-8eef-deadbeefdead', 'twin trims stray whitespace off the uid (v10.49.0 shared-helper normalization)' );
$GLOBALS['__meta'] = array();
$dn = sn_content_json_document( $note );
ok( ! isset( $dn['provenance']['note_uid'] ), 'no fabricated note_uid when the meta is absent' );

// #335: get_the_title() returns entity-encoded text (WordPress stores "&" as
// "&#038;"); this twin ships titles into a JSON document readers/agents
// parse programmatically, so an undecoded title reads as literal "&#038;".
$amp = sn_test_post( 2, array( 'post_type' => 'post', 'post_title' => 'Signal &#038; Noise', 'post_content' => '<p>x</p>' ) );
$da  = sn_content_json_document( $amp );
ok( 'Signal & Noise' === $da['title'], 'document title decodes HTML entities — got: ' . var_export( $da['title'], true ) );
ok( 'Signal & Noise' === end( $da['breadcrumb'] )['name'], 'the self breadcrumb crumb decodes too' );

$amp_page   = sn_test_post( 100, array( 'post_type' => 'page', 'post_title' => 'Q&#038;A', 'post_parent' => 101, 'post_content' => '<p>x</p>' ) );
sn_test_post( 101, array( 'post_type' => 'page', 'post_title' => 'FAQs &#038; Help' ) );
$dap        = sn_content_json_document( $amp_page );
$amp_names  = array_map( function ( $c ) { return $c['name']; }, $dap['breadcrumb'] );
ok( in_array( 'FAQs & Help', $amp_names, true ), 'an ANCESTOR breadcrumb crumb decodes entities too' );
ok( in_array( 'Q&A', $amp_names, true ), 'the self crumb for a page decodes too' );
// v11.5.1: this line USED TO PIN 'https://juanlentino.com/provenance/verify/' —
// a URL that returns 404 live (confirmed 2026-08-08, redirects followed). The test
// did not merely miss the defect, it asserted the defect was CORRECT, which is how
// a uid-less Note kept publishing a dead link in its machine-readable twin.
//
// Rewritten as a RELATIONSHIP: whatever a uid-less Note advertises must share the
// same base path as the uid-ful docket URL, so the fallback and the real thing can
// only drift together. A literal merely re-freezes today's string — the mistake
// this very line already made once.
$uidful_path   = (string) parse_url( (string) ( $dt['provenance']['verify_url'] ?? '' ), PHP_URL_PATH );
$fallback_path = (string) parse_url( (string) ( $dn['provenance']['verify_url'] ?? '' ), PHP_URL_PATH );
ok( '' !== $fallback_path, 'a uid-less Note still advertises a verify_url' );
ok( rtrim( $fallback_path, '/' ) === rtrim( $uidful_path, '/' ), 'the uid-less fallback points at the SAME docket as the uid-ful URL (never the 404 /provenance/verify)' );
ok( false === strpos( $fallback_path, '/provenance/verify' ), 'the fallback is never the unrelated /provenance/verify Page' );

// date_modified reads the same clock as the JSON-LD dateModified and the
// sitemap lastmod: the plugin's provenance commit, via sn_schema_date_modified().
// A scheduled publish does not touch post_modified, so the old read said a Note
// was modified a week BEFORE it was published (live 2026-10-24,
// /notes/a-remix-inherits-nothing/). Without the plugin, post_modified is the
// only clock there is.
ok( '2026-07-05T09:10:00-04:00' === $d['date_modified'], 'without the plugin, date_modified falls back to post_modified' );
$GLOBALS['__sn_mod'] = '2026-07-08T15:00:00+00:00';
if ( ! function_exists( 'sn_schema_date_modified' ) ) { function sn_schema_date_modified( $p ) { return $GLOBALS['__sn_mod']; } }
$dm = sn_content_json_document( $note );
ok( '2026-07-08T15:00:00+00:00' === $dm['date_modified'], 'date_modified is the plugin\'s dateModified (the JSON-LD and sitemap clock), got: ' . var_export( $dm['date_modified'], true ) );
$GLOBALS['__sn_mod'] = '';
ok( '2026-07-05T09:10:00-04:00' === sn_content_json_document( $note )['date_modified'], 'an empty plugin read falls back to post_modified' );
$GLOBALS['__sn_mod'] = false;
ok( '2026-07-05T09:10:00-04:00' === sn_content_json_document( $note )['date_modified'], 'a false plugin read falls back to post_modified' );

// valid JSON
ok( json_decode( json_encode( $d ), true ) !== null, 'document round-trips through JSON' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
