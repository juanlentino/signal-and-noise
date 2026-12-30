<?php
/**
 * The page of one Spanish note: its template, the line that names the English
 * original, and the parts of an English note's page that it shares.
 *
 * Run: php tests/notes-es-note.php
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

require __DIR__ . '/lib/notes-page.php';
require __DIR__ . '/lib/notes-es-plugin.php';
$root = dirname( __DIR__ );
require "$root/inc/lang-toggle.php";
require "$root/inc/notes-es.php";

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { ++$pass; echo "PASS: $m\n"; } else { ++$fail; echo "FAIL: $m\n"; } }

echo "Group: the template\n";
$es = (string) @file_get_contents( "$root/templates/single-sn_note_es.html" );
$en = (string) file_get_contents( "$root/templates/single.html" ) . file_get_contents( "$root/parts/post-frontmatter.html" ) . file_get_contents( "$root/parts/post-closing.html" );
$order = array( 'wp:template-part {"slug":"header"', 'wp:post-date', 'wp:post-time-to-read', 'wp:post-title', 'wp:signal-noise/note-translated', 'wp:post-content', 'sn-post-closing__nav', 'sn-note-back', 'wp:template-part {"slug":"footer"' );
$at    = array_map( static fn( $needle ) => strpos( $es, $needle ), $order );
$sorted = $at;
sort( $sorted );
ok( ! in_array( false, $at, true ) && $sorted === $at, 'header, date, reading time, title, the line about the original, the text, previous and next, the way back, footer: in this order' );
ok( 1 === substr_count( $es, '<main ' ) && str_contains( $es, 'class="wp-block-group sn-note-single"' ), 'one main, with the class of a note' );
foreach ( array( 'post-date', 'post-time-to-read', 'post-title', 'post-content', 'post-navigation-link' ) as $block ) {
	preg_match_all( "#<!-- wp:$block .*?/-->#", $es, $used );
	ok( $used[0] && array() === array_filter( $used[0], static fn( $markup ) => ! str_contains( $en, $markup ) ), "$block has the attributes it has on an English note" );
}
foreach ( array( '← Anterior', 'Siguiente →', '<a href="/notas/">← Todas las notas</a>' ) as $string ) { ok( str_contains( $es, $string ), "it says $string" ); }
foreach ( array( 'prov-chip', 'prov-panel', 'print-colophon', 'note-cite', 'note-share', 'note-reply', 'related-notes', 'cited-by', 'post-terms', 'post-pillar', 'updated-date', 'sn_reading_path', 'sn-note-pillar-link', '"slug":"post-closing"', '"slug":"post-frontmatter"' ) as $part ) {
	ok( '' !== $es && ! str_contains( $es, $part ), "no $part" );
}

echo "\nGroup: the line about the original\n";
snp_spanish_site();
$GLOBALS['snp']['queried'] = 103;
ok( 'Traducida con IA del <a href="https://x.test/notes/n-3/" hreflang="en">original en inglés</a>.' === strip_tags( sn_note_translated_html( 103 ), '<a>' ), 'one sentence; its last words lead to the English note, and the link says it is English' );
ok( '' === sn_note_translated_html( 3 ) && '' === sn_note_translated_html( 0 ), 'nothing where there is no original' );
$block = json_decode( (string) file_get_contents( "$root/blocks/note-translated/block.json" ), true );
ok( true === ( $block['supports']['autoRegister'] ?? null ) && false === ( $block['supports']['multiple'] ?? null ), 'its block is registered from PHP and used once' );

echo "\nGroup: the switch\n";
function sn_lang_pair_urls() { $id = sn_note_es_original( get_queried_object_id() ) ?: get_queried_object_id(); return sn_note_es_for( $id ) ? array( 'en' => get_permalink( $id ), 'es' => get_permalink( sn_note_es_for( $id ) ) ) : array(); }
$GLOBALS['snp']['queried'] = 3;
ok( str_contains( sn_lang_toggle_markup(), 'href="https://x.test/notas/la-cancion/" hreflang="es"' ), 'on an English note it leads to the Spanish one' );
$GLOBALS['snp']['queried'] = 2;
ok( str_contains( sn_lang_toggle_markup(), 'is-unavailable' ) && ! str_contains( sn_lang_toggle_markup(), '<a ' ), 'without a Spanish one it is disabled' );
$GLOBALS['snp']['queried'] = 103;
ok( str_contains( sn_lang_toggle_markup(), 'href="https://x.test/notes/n-3/" hreflang="en"' ), 'on a Spanish note it leads to the English one' );

echo "\nGroup: what it shares with an English note\n";
ok( array( 'post', 'sn_note_es' ) === SN_THEME_NOTE_TYPES, 'the two post types whose page is a note' );
$classes = $GLOBALS['snp_filters']['body_class'] ?? null;
ok( is_callable( $classes ) && array( 'single', 'single-post' ) === $classes( array( 'single' ) ), 'the body has the class that the styles of a note\'s text ask for' );
$GLOBALS['snp']['queried'] = 951;
ok( is_callable( $classes ) && array( 'page' ) === $classes( array( 'page' ) ), 'and no other page gets it' );
foreach ( array(
	'inc/assets-frontend.php'     => array( 'is_singular( SN_THEME_NOTE_TYPES )' => 2, "is_singular( array( ...SN_THEME_NOTE_TYPES, 'page' ) )" => 1 ),
	'inc/article-toc.php'         => array( 'is_singular( SN_THEME_NOTE_TYPES )' => 1 ),
	'inc/cache-headers-hooks.php' => array( 'is_singular( SN_THEME_NOTE_TYPES )' => 1 ),
	'inc/setup.php'               => array( "add_theme_support( 'sn-notes-in-spanish' )" => 1 ),
) as $file => $calls ) {
	foreach ( $calls as $call => $times ) {
		ok( $times === substr_count( (string) file_get_contents( "$root/$file" ), $call ), "$file: $call" );
	}
}

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
