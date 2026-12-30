<?php
/**
 * inc/cache-headers.php: Cache-Control for the shared caches.
 *
 * Pure over fixtures: the Cache-Control (public, max-age=0, never an s-maxage),
 * the Cloudflare-CDN-Cache-Control values and their filter; who counts as
 * anonymous; which front-end response gets which header and which get none
 * (logged in, POST, a 404, search, preview, a password form, a response that
 * already set a Cache-Control), and an unlisted feed or a search left header-less
 * gets no-cache plus an edge no-store; a listed feed trades no-cache for the short
 * lifetime but keeps a no-store; a later nocache_headers() or error status
 * takes the edge header back. Source pins: four machine files call
 * the sender, and the hook sits at template_redirect priority 100.
 *
 * Run: php tests/cache-headers.php
 */

// SECURITY: CLI-only fixture.
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', '/' ); }

$pass = 0; $fail = 0;
function ok( $cond, $msg ) { global $pass, $fail; if ( $cond ) { $pass++; echo "PASS: $msg\n"; } else { $fail++; echo "FAIL: $msg\n"; } }

// --- Stub WP primitives ---
$GLOBALS['__actions'] = array();
$GLOBALS['__lifetimes'] = null; // a callable to stand in for the filter.
function add_action( $hook, $cb, $prio = 10 ) { $GLOBALS['__actions'][] = array( $hook, $cb, $prio ); }
function apply_filters( $tag, $value, ...$rest ) {
	return ( 'sn_edge_cache_lifetimes' === $tag && is_callable( $GLOBALS['__lifetimes'] ) ) ? call_user_func( $GLOBALS['__lifetimes'], $value, ...$rest ) : $value;
}

require __DIR__ . '/../inc/cache-headers.php';
require __DIR__ . '/../inc/cache-headers-rules.php';
require __DIR__ . '/../inc/cache-headers-hooks.php';

echo "Group: the values\n";
ok( 'public, max-age=0' === SN_EDGE_BROWSER_CACHE_CONTROL, 'Cache-Control is public, max-age=0: browsers revalidate, Varnish stores nothing' );
ok( 'max-age=7200, stale-while-revalidate=86400, stale-if-error=604800' === sn_edge_cdn_cache_control( 'html' ) && 7200 === SN_EDGE_HTML_MAX_AGE, 'HTML at the edge: two hours (Cloudflare\'s default for a 200, which is what the edge does today), a day of background refresh, seven days on an origin error' );
ok( 'max-age=300, stale-while-revalidate=3600, stale-if-error=86400' === sn_edge_cdn_cache_control( 'machine' ), 'machine files and feeds at the edge: five minutes, an hour, a day' );
$GLOBALS['__lifetimes'] = static function ( $t, $kind ) { return 'html' === $kind ? array( 'max_age' => 600, 'swr' => 60, 'sie' => 120, 's_maxage' => 999 ) : array(); };
ok( 'max-age=600, stale-while-revalidate=60, stale-if-error=120' === sn_edge_cdn_cache_control( 'html' ), 'the filter changes the seconds, per kind' );
ok( '' === sn_edge_cdn_cache_control( 'machine' ), 'an empty filter return switches that kind off' );
$filtered = sn_edge_cdn_cache_control( 'html' );
$GLOBALS['__lifetimes'] = static function () { return array( 'max_age' => 0, 'swr' => 5, 'sie' => 5 ); };
ok( '' === sn_edge_cdn_cache_control( 'html' ), 'a zero max-age sends nothing rather than a header that caches for no time' );
$GLOBALS['__lifetimes'] = null;

echo "Group: no s-maxage, anywhere\n";
// s-maxage in Cache-Control would have Varnish hold HTML no save purges, and
// in either header it switches stale serving off at Cloudflare.
foreach ( array( 'Cache-Control' => SN_EDGE_BROWSER_CACHE_CONTROL, 'the HTML edge header' => sn_edge_cdn_cache_control( 'html' ), 'the machine edge header' => sn_edge_cdn_cache_control( 'machine' ), 'a filtered edge header' => $filtered ) as $what => $value ) {
	ok( '' !== $value && false === stripos( $value, 's-maxage' ) && false === stripos( $value, 'revalidate,' ) && false === stripos( $value, 'no-cache' ), $what . ' carries no s-maxage (nor must-revalidate, proxy-revalidate, no-cache)' );
}
$hooks_src = (string) file_get_contents( __DIR__ . '/../inc/cache-headers-hooks.php' );
ok( false !== strpos( $hooks_src, "sn_edge_cache_tags( \$kind, sn_edge_cache_note_id()," ), 'the emitted Cache-Tag passes the single note id, so it carries sn-note-<ID>' );
ok( 1 === substr_count( $hooks_src, "header( 'Cache-Control: '" ) && false !== strpos( $hooks_src, "header( 'Cache-Control: ' . SN_EDGE_BROWSER_CACHE_CONTROL );" ), 'the one Cache-Control this module writes is that constant, never a built value' );
ok( false !== strpos( $hooks_src, "header( 'Cloudflare-CDN-Cache-Control: ' . \$cdn );" ) && false === strpos( $hooks_src, "header( 'CDN-Cache-Control" ), 'the edge lifetime goes in Cloudflare-CDN-Cache-Control (not passed downstream), not CDN-Cache-Control' );
ok( 'sn-render' === SN_EDGE_CACHE_TAG && false !== strpos( $hooks_src, "header( 'Cache-Tag: ' . sn_edge_cache_tags( \$kind," ) && strpos( $hooks_src, "header( 'Cloudflare-CDN-Cache-Control: '" ) < strpos( $hooks_src, "header( 'Cache-Tag: '" ) && false !== strpos( $hooks_src, "header_remove( 'Cache-Tag' );" ), 'every response that gets the edge lifetime carries the one cache tag, and loses it with the lifetime' );

echo "Group: a note's own tag and the lists' tag (2026-10-13)\n";
ok( 'sn-render,sn-note-42' === sn_edge_cache_tags( 'html', 42, false ), 'a single note carries the site tag and its own, so the plugin can purge every copy of it (any query string, any tier) without emptying the site' );
ok( 'sn-render,sn-lists' === sn_edge_cache_tags( 'html', 0, true ), 'a page that lists notes carries the list tag' );
ok( 'sn-render,sn-lists' === sn_edge_cache_tags( 'machine', 0, false ), 'every feed and machine file carries the list tag: they carry note bodies' );
ok( 'sn-render' === sn_edge_cache_tags( 'html', 0, false ), 'any other page keeps the site tag alone, which every save that changes a list still purges' );
ok( 'sn-note-7' === sn_edge_cache_note_tag( '7' ) && 'sn-lists' === SN_EDGE_CACHE_LIST_TAG, 'the names the plugin builds and detects (sn_edge_cache_note_tag, SN_EDGE_CACHE_LIST_TAG)' );
foreach ( array( '/', '/notes/', '/notes', '/notas/', '/notas/?buscar=ia', '/notes/page/3/', '/notes/tags/', '/index/', '/provenance/', '/tag/cache/', '/tag/cache/page/2/', '/category/essays/', '/notes/?utm_source=share' ) as $u ) {
	ok( sn_edge_cache_is_list_path( $u ), "$u lists notes" );
}
foreach ( array( '/notes/a-note/', '/notas/una-nota/', '/about/', '/provenance/over-detection/', '/notes/tags/extra/', '/notesy/' ) as $u ) {
	ok( ! sn_edge_cache_is_list_path( $u ), "$u is not a list by its path" );
}
ok( false !== strpos( $hooks_src, "is_singular( SN_THEME_NOTE_TYPES ) ? (int) get_queried_object_id()" ) && false !== strpos( $hooks_src, '|| is_front_page() || is_home() || is_archive()' ), 'only a single note, English or Spanish, gets a note tag; WordPress\'s home and archive reading widens the list rule' );

ok( false !== strpos( $hooks_src, "is_search() || '' !== sn_notes_es_search_term()" ), 'a search of the Spanish list (?buscar=) is a search: the edge does not keep it' );

echo "Group: taking the edge header back\n";
ok( true === sn_edge_cache_still_ours( 'public, max-age=0', 200 ), 'untouched and 200: the edge header stays' );
ok( false === sn_edge_cache_still_ours( 'no-cache, must-revalidate, max-age=0, no-store, private', 200 ), 'a later nocache_headers(): the edge header goes (Cloudflare would read it INSTEAD of the no-store)' );
ok( false === sn_edge_cache_still_ours( 'public, max-age=0', 503 ) && false === sn_edge_cache_still_ours( '', 200 ), 'a late error status, or the Cache-Control removed: it goes' );
ok( false !== strpos( $hooks_src, "header_register_callback( 'sn_edge_cache_recheck' );" ) && false !== strpos( $hooks_src, "header_remove( 'Cloudflare-CDN-Cache-Control' );" ), 'emit registers the recheck, and the recheck removes the edge header' );

echo "Group: anonymous\n";
ok( true === sn_edge_cache_is_anonymous( 'GET', array(), false ) && true === sn_edge_cache_is_anonymous( 'head', array( 'sn_theme' ), false ), 'GET and HEAD with no session cookie are anonymous' );
ok( false === sn_edge_cache_is_anonymous( 'GET', array(), true ), 'a logged-in user is not' );
ok( false === sn_edge_cache_is_anonymous( 'POST', array(), false ), 'a POST is not' );
ok( false === sn_edge_cache_is_anonymous( 'GET', array( 'wordpress_logged_in_abc' ), false ), 'a login cookie is not, whatever the login check says' );
ok( false === sn_edge_cache_is_anonymous( 'GET', array( 'wp-postpass_abc' ), false ) && false === sn_edge_cache_is_anonymous( 'GET', array( 'comment_author_abc' ), false ), 'a post-password or commenter cookie is not' );

echo "Group: the header already there\n";
ok( '' === sn_edge_cache_existing( array( 'Content-Type: text/html', 'X-Cache-Control-Ish: 1' ) ), 'no Cache-Control reads empty' );
ok( 'no-cache, must-revalidate, max-age=0, no-store, private' === sn_edge_cache_existing( array( 'cache-control: No-Cache, must-revalidate, max-age=0, no-store, private' ) ), 'found whatever the case, lowercased' );

echo "Group: which response gets which header\n";
$page = array( 'anonymous' => true, 'status' => 200, 'existing' => '', 'feed' => false );
ok( 'html' === sn_edge_cache_kind_for( $page ), 'an anonymous 200 page with no Cache-Control gets the HTML header' );
ok( '' === sn_edge_cache_kind_for( array( 'anonymous' => false ) + $page ), 'not anonymous: nothing' );
ok( '' === sn_edge_cache_kind_for( array( 'status' => 404, 'not_found' => true ) + $page ) && '' === sn_edge_cache_kind_for( array( 'status' => 503 ) + $page ), 'a 404 or a 503: nothing' );
ok( '' === sn_edge_cache_kind_for( array( 'admin' => true ) + $page ), 'admin: nothing' );
foreach ( array( 'preview', 'search', 'not_found', 'password', 'non_html' ) as $refusal ) {
	ok( 'nocache' === sn_edge_cache_kind_for( array( $refusal => true ) + $page ), $refusal . ' with no header: an explicit no-cache, so the edge does not keep it (2026-10-17: /tag/x/?s= was cached header-less)' );
	ok( '' === sn_edge_cache_kind_for( array( $refusal => true, 'existing' => 'no-cache, no-store' ) + $page ), $refusal . ' that already set a header keeps it' );
}
foreach ( array( 'no-store', 'private', 'no-cache', 'must-revalidate, max-age=0', 'public, max-age=60' ) as $existing ) {
	ok( '' === sn_edge_cache_kind_for( array( 'existing' => $existing ) + $page ), 'a page that already set "' . $existing . '" keeps it' );
}
$feed = array( 'feed' => true, 'listed_feed' => true, 'existing' => 'no-cache' ) + $page;
ok( 'machine' === sn_edge_cache_kind_for( $feed ), 'a listed feed trades an existing no-cache for the short lifetime' );
ok( 'machine' === sn_edge_cache_kind_for( array( 'existing' => '' ) + $feed ), 'a feed with no header gets it too' );
ok( '' === sn_edge_cache_kind_for( array( 'existing' => 'no-store, private' ) + $feed ) && '' === sn_edge_cache_kind_for( array( 'existing' => 'private' ) + $feed ), 'a feed that set no-store or private keeps it' );
ok( '' === sn_edge_cache_kind_for( array( 'anonymous' => false ) + $feed ) && '' === sn_edge_cache_kind_for( array( 'status' => 404 ) + $feed ), 'a feed read with a session, or a 404 feed: nothing' );

ok( '' === sn_edge_cache_kind_for( array( 'listed_feed' => false ) + $feed ), 'a feed outside the list that already says no-cache keeps it' );
ok( 'nocache' === sn_edge_cache_kind_for( array( 'listed_feed' => false, 'existing' => '' ) + $feed ), 'a feed outside the list (comments, a tag, ?z=) with no header gets an explicit no-cache: it could not be purged by name, and Breeze no longer sends one (2026-10-17)' );
ok( '' === sn_edge_cache_kind_for( array( 'listed_feed' => false, 'existing' => '', 'anonymous' => false ) + $feed ), 'an unlisted feed read with a session: nothing, the theme does not touch it' );
ok( false !== strpos( $hooks_src, "header( 'Cache-Control: no-cache' );" ) && false !== strpos( $hooks_src, "header( 'Cloudflare-CDN-Cache-Control: no-store' );" ) && false !== strpos( $hooks_src, "} elseif ( 'nocache' === \$kind ) {" ), 'the nocache kind sends Cache-Control: no-cache (validators still work) and Cloudflare-CDN-Cache-Control: no-store (the edge stores nothing)' );

echo "Group: the feed list\n";
$paths = sn_edge_cache_feed_paths();
ok( 13 === count( $paths ) && array() === array_diff( array( '/feed/', '/feed/rss2/', '/feed/rss/', '/feed/rdf/', '/feed/atom/', '/feed/json/', '/notes/feed/', '/notes/feed/atom/', '/notes/feed/rdf/', '/?feed=json' ), $paths ), 'the posts feed in every core format plus JSON at both bases, and the JSON feed\'s own query URL: 13 addresses' );
ok( sn_edge_cache_is_listed_feed( '/feed/', $paths ) && sn_edge_cache_is_listed_feed( '/notes/feed/atom', $paths ) && sn_edge_cache_is_listed_feed( '/?feed=json', $paths ), 'listed, with or without the trailing slash' );
ok( ! sn_edge_cache_is_listed_feed( '/comments/feed/', $paths ) && ! sn_edge_cache_is_listed_feed( '/tag/c2pa/feed/', $paths ) && ! sn_edge_cache_is_listed_feed( '/?feed=rdf', $paths ) && ! sn_edge_cache_is_listed_feed( '/feed/?utm_source=x', $paths ), 'comment and tag feeds, other query forms and a tracked URL are not' );

echo "Group: never store a broken render (15.2.1)\n";
$ok_ctx = array( 'anonymous' => true, 'status' => 200, 'existing' => '' );
ok( 'html' === sn_edge_cache_kind_for( $ok_ctx ) && 'refuse' === sn_edge_cache_kind_for( $ok_ctx + array( 'companion_missing' => true ) ), 'a page rendered while the companion plugin is not loaded gets an explicit no-store, not silence' );
ok( '' === sn_edge_cache_kind_for( array( 'existing' => 'no-cache', 'companion_missing' => true ) + $ok_ctx ) && '' === sn_edge_cache_kind_for( array( 'anonymous' => false, 'companion_missing' => true ) + $ok_ctx ), 'a response that already said something, or a logged-in one, is left as it is' );
ok( 4096 === SN_EDGE_BODY_FLOOR_BYTES && ! sn_edge_cache_body_ok( 0 ) && ! sn_edge_cache_body_ok( 359 ) && ! sn_edge_cache_body_ok( 4095 ) && sn_edge_cache_body_ok( 4096 ), 'an HTML body under 4 KB is not a page: the 359-byte /provenance/ of 2026-10-03 fails, a real page passes' );
ok( false !== strpos( $hooks_src, "ob_start( 'sn_edge_cache_floor' )" ) && false !== strpos( $hooks_src, "if ( 'html' === \$kind ) {" ) && false !== strpos( $hooks_src, "header( 'Cache-Control: no-store' );" ) && 2 === substr_count( $hooks_src, "header_remove( 'Cache-Tag' );" ), 'only HTML is measured (a machine file is small by nature); a refusal says no-store and takes the edge lifetime and the tag back' );
ok( false !== strpos( $hooks_src, "'companion_missing' => ! defined( 'SNT_VERSION' )" ) && false !== strpos( $hooks_src, "if ( 'refuse' === \$kind ) {" ), 'the hook reads the plugin\'s own constant and refuses' );

echo "Group: wiring\n";
ok( array( array( 'template_redirect', 'sn_edge_cache_template_redirect', 100 ) ) === $GLOBALS['__actions'], 'one hook: template_redirect at 100, after the redirect handlers and the virtual routes' );
$notes_src = (string) file_get_contents( __DIR__ . '/../inc/page-notes-template.php' );
$notes_at  = strpos( $notes_src, 'sn_edge_cache_template_redirect();' );
ok( false !== $notes_at && $notes_at < strrpos( $notes_src, 'include $render;' ), '/notes renders at priority 0 and exits, so its handler runs the policy before the include' );
foreach ( array( 'llms-txt.php' => 'sn_llms_txt_send', 'agents-manifest.php' => 'sn_agents_send', 'gpc-json.php' => 'sn_gpc_json_send', 'opensearch.php' => 'sn_opensearch_send' ) as $file => $fn ) {
	$src  = (string) file_get_contents( __DIR__ . '/../inc/' . $file );
	$body = (string) substr( $src, (int) strpos( $src, 'function ' . $fn . '(' ) );
	$body = (string) substr( $body, 0, (int) strpos( $body, "\n}\n" ) );
	ok( false !== strpos( $body, 'sn_edge_cache_send_machine();' ), $fn . '() sends the machine lifetime' );
}
$fn_src = (string) file_get_contents( __DIR__ . '/../functions.php' );
ok( false !== strpos( $fn_src, "require_once __DIR__ . '/inc/cache-headers.php';" ) && false !== strpos( $fn_src, "require_once __DIR__ . '/inc/cache-headers-rules.php';" ) && false !== strpos( $fn_src, "require_once __DIR__ . '/inc/cache-headers-hooks.php';" ), 'functions.php loads the three files' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
