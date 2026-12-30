<?php
/**
 * The tags in Spanish: /notas/etiquetas/, /notas/etiqueta/<slug>/, the two ways
 * to them from /notas/, and the tags of a row and of a note.
 *
 * Run: php tests/notes-es-tags.php
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

require __DIR__ . '/lib/notes-page.php';
require __DIR__ . '/lib/notes-es-plugin.php';
$root = dirname( __DIR__ );
foreach ( array( 'notes-index-helpers', 'notes-index-row', 'blocks-view-transitions', 'lang-toggle', 'notes-es', 'notes-tags-data', 'page-notes-template' ) as $module ) {
	require "$root/inc/$module.php";
}
function sn_theme_t( $en, $es ) { return sn_theme_is_spanish() ? $es : $en; }

// The companion plugin's part of this release, with the names it gives them.
function sn_lang_pages_ready(): bool { return $GLOBALS['snp']['ready'] ?? true; }
function sn_lang_route(): string { return $GLOBALS['snp']['route'] ?? ''; }
function sn_lang_tag_url( WP_Term $tag ): string { return home_url( '/notas/etiqueta/' . $tag->slug . '/' ); }
function sn_es_text( string $en ): string {
	return array( 'Songs made with a model & sung by one.' => 'Canciones hechas con un modelo & cantadas por uno.', 'A <b>signed</b> standard.' => 'Un estándar <b>firmado</b>.' )[ $en ] ?? '';
}
// WordPress, where the tag pages ask it.
class WP_Term { public $term_id; public $slug; public $name; public $description = ''; public $taxonomy = 'post_tag'; }
function tag( $id, $slug, $name, $text = '' ) { $t = new WP_Term(); $t->term_id = $id; $t->slug = $slug; $t->name = $name; $t->description = $text; return $t; }
function get_terms( $a ) { return $GLOBALS['snp']['terms']; }
function get_term_meta( $id, $k, $s ) { return ''; }
function is_wp_error( $x ) { return false; }
function get_bloginfo( $k ) { return 'Site'; }
function is_admin() { return false; }
function is_feed() { return false; }
function is_search() { return false; }
function wp_safe_redirect( $to, $code ) { echo "GO $code $to"; }
function get_theme_file_path( $file ) { return dirname( __DIR__ ) . '/' . $file; }
function sn_edge_cache_template_redirect() { echo "<!-- sent through the cache rules -->\n"; }
function sn_lang_links_in_spanish( $html ) { return $html . '<!-- links -->'; }

/** The Spanish site, on one of its tag addresses. */
function on( $route, $slug = '' ) {
	snp_spanish_site();
	$terms = array(
		'ai-music'  => tag( 5, 'ai-music', 'AI Music', 'Songs made with a model & sung by one.' ),
		'c2pa'      => tag( 6, 'c2pa', 'C2PA', 'A standard.' ),
		'practical' => tag( 7, 'practical', 'Practical' ),
		'new-tag'   => tag( 8, 'new-tag', 'New Tag' ),
	);
	$GLOBALS['snp'] = array_merge( $GLOBALS['snp'], array( 'route' => $route, 'terms' => array_values( $terms ), 'tag' => $terms[ $slug ] ?? null, 'queried' => $terms[ $slug ]->term_id ?? 0 ) );
	$GLOBALS['snp']['tags'] = array( 3 => array( $terms['ai-music'], $terms['c2pa'] ), 1 => array( $terms['c2pa'] ) );
	snp_add( snp_post( 960, 'Empezá acá', '2026-01-01 00:00:00', array( 'post_type' => 'page', 'path' => 'notas/empeza-aca' ) ) );
	$GLOBALS['snp']['pairs'][960] = 901;
	$_SERVER['REQUEST_URI'] = 'tags' === $route ? '/notas/etiquetas/' : "/notas/etiqueta/$slug/";
}
if ( isset( $argv[1] ) ) { // The answer to a request, as it is sent: a hook prints it and exits.
	on( $argv[1], $argv[2] );
	$_GET = isset( $argv[3] ) ? array( 'paged' => $argv[3] ) : array(); // The companion plugin leaves only the tag in the query, so no 'paged' there.
	foreach ( $GLOBALS['snp_actions']['template_redirect'] as $hook ) { $hook(); }
	exit;
}

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { ++$pass; echo "PASS: $m\n"; } else { ++$fail; echo "FAIL: $m\n"; } }
function has( $html, $needle, $m ) { ok( str_contains( $html, $needle ), $m ); }
$sent  = static fn( ...$args ) => (string) shell_exec( implode( ' ', array_map( 'escapeshellarg', array( PHP_BINARY, __FILE__, ...$args ) ) ) );
$title = $GLOBALS['snp_filters']['pre_get_document_title'];
$none  = static function ( $html, $page ) {
	foreach ( array( 'Topic', 'Notes:', 'All notes', 'All tags', 'tagged', 'Start here', 'Tags.', 'Every tag', ' tags<', ' groups<', '/notes/tags/', '/tag/', 'x.test/notes/"', 'What to do', 'The work', 'Not yet filed' ) as $english ) {
		ok( '' !== $html && ! str_contains( $html, $english ), "$page: no \"$english\"" );
	}
};

echo "Group: one tag\n";
on( 'tag', 'ai-music' );
ok( sn_notes_owns_request() && 'Notas: Música con IA — Site' === $title( '' ), 'the notes renderer owns it, and its title is in Spanish' );
$one = $sent( 'tag', 'ai-music' );
$none( $one, 'one tag' );
has( $one, 'lang="es-AR"', 'the document is Spanish' );
has( $one, '<!-- sent through the cache rules -->', 'it is cached as the lists are' );
has( $one, '<!-- links -->', 'its links go through the companion plugin' );
has( $one, '<p class="sn-notes-eyebrow">Tema &middot; Música con IA</p>', 'the eyebrow' );
has( $one, '<p class="sn-notes-dek">Canciones hechas con un modelo &amp; cantadas por uno.</p>', 'the description, escaped once' );
has( $one, '>Notas: etiqueta &middot; &laquo;Música con IA&raquo;</p>', 'the label' );
has( $one, '<a class="sn-notes-section-clear" href="https://x.test/notas/">Todas las notas</a>', 'the way back is /notas/' );
has( $one, 'action="https://x.test/notas/"', 'the search asks /notas/' );
has( $one, '>1 nota con esta etiqueta</p>', 'how many' );
ok( 1 === substr_count( $one, '<li class="sn-notes-row">' ) && str_contains( $one, 'La canción &lt;que&gt; quedó' ), 'the notes with that tag, in Spanish' );
has( $one, 'ENGLISH SLOT', 'the side column is the one of /notas/' );
on( 'tag', 'c2pa' );
$two = snp_render( $root );
has( $two, '>2 notas con esta etiqueta</p>', 'two' );
has( $two, 'Tema &middot; <span lang="en">C2PA</span></p>', 'a name with no Spanish is marked as English' );
has( $two, '<p class="sn-notes-dek"><span lang="en">A standard.</span></p>', 'and so is a description' );
foreach ( array( 'A <b>signed</b> standard.' => 'Un estándar firmado.', 'A <b>new</b> standard.' => '<span lang="en">A new standard.</span>' ) as $stored => $shown ) {
	$GLOBALS['snp']['tag']->description = $stored;
	has( snp_render( $root ), '<p class="sn-notes-dek">' . $shown . '</p>', "a description with markup is found as it is stored and printed as text: $shown" );
}
on( 'tag', 'practical' );
$empty = snp_render( $root );
has( $empty, 'Ninguna nota con la etiqueta &laquo;<span lang="en">Practical</span>&raquo;.', 'a tag without notes says so' );
has( $empty, 'Notas de trabajo sobre música', 'a tag without a description has the dek of the list' );
ok( 'GO 301 https://x.test/notas/etiqueta/ai-music/' === strstr( $sent( 'tag', 'ai-music', '2' ) . '<', '<', true ), 'its page 2 goes to its page 1, in Spanish' );

echo "\nGroup: every tag\n";
on( 'tags' );
ok( sn_notes_owns_request() && 'Etiquetas — Site' === $title( '' ), 'the notes renderer owns it, and its title is in Spanish' );
$all = $sent( 'tags', '' );
$none( $all, 'every tag' );
foreach ( array( '<!-- links -->', 'Índice &middot; Etiquetas</p>', '<h1 class="sn-notes-headline">Etiquetas.</h1>', '<a href="https://x.test/notas/">Todas las notas<', '<span>4 etiquetas</span>', '<span>4 grupos</span>', '>El trabajo</h2>', '>Qué hacer al respecto</h2>', '>El registro</h2>', '>Sin clasificar</h2>' ) as $part ) { has( $all, $part, $part ); }
ok( 1 === preg_match( '#<a class="sn-tags-link" href="https://x.test/notas/etiqueta/ai-music/">\s*<span class="sn-tags-term">Música con IA</span>\s*<span class="sn-tags-desc">Canciones hechas con un modelo &amp; cantadas por uno.</span>#', $all ), 'a row: the name, the description and the address in Spanish' );
ok( 1 === preg_match( '#>Practical</span></span>\s*<span class="sn-tags-desc"></span>#', $all ), 'a tag without a description has no empty text marked as English' );
has( $all, '<span class="sn-tags-term"><span lang="en">New Tag</span></span>', 'a tag with no Spanish yet has a row, marked as English' );
$ids = array_merge( sn_notes_tag_group_ids(), array( '' ) );
ok( array() === array_diff( $ids, array_keys( sn_notes_es_tag_groups() ) ) && array() === array_filter( sn_notes_es_tag_groups(), static fn( $g ) => 2 !== count( array_filter( $g ) ) ), 'every group has a title and a sentence in Spanish' );
$GLOBALS['snp']['queried'] = 103;
ok( ! sn_notes_owns_request(), 'a note that has that address keeps it' );

echo "\nGroup: /notas/\n";
on( '' );
$GLOBALS['snp'] = array_merge( $GLOBALS['snp'], array( 'queried' => 950 ) );
$list = snp_render( $root );
has( $list, '<a href="https://x.test/notas/empeza-aca/">¿Primera vez? Empezá acá<span class="sn-notes-start-here-arrow" aria-hidden="true">&rarr;</span></a>', 'the first way in' );
has( $list, '<a href="https://x.test/notas/etiquetas/">Todas las etiquetas</a>', 'and the tags' );
has( $list, '<a class="sn-notes-row-tags" href="https://x.test/notas/etiqueta/ai-music/">Música con IA</a>', 'the tag of a row leads to its Spanish page' );
has( $list, '<a class="sn-notes-row-tags" href="https://x.test/notas/etiqueta/c2pa/" lang="en">C2PA</a>', 'one with no Spanish name is marked as English' );
has( $list, '<a href="https://x.test/notas/feed/">RSS</a> o <a href="https://x.test/feed/json/" hreflang="en">JSON Feed</a>', 'RSS is the Spanish feed; JSON Feed stays English and says so' );
unset( $GLOBALS['snp']['pairs'][960] );
$list = snp_render( $root );
ok( ! str_contains( $list, '¿Primera vez?' ) && str_contains( $list, 'Todas las etiquetas' ), 'without that page there is no link to it' );
$GLOBALS['snp']['ready'] = false;
$list = snp_render( $root );
ok( ! str_contains( $list, 'Todas las etiquetas' ) && ! str_contains( $list, '/notas/etiqueta/' ) && str_contains( $list, 'https://x.test/notes/feed/" hreflang="en">RSS' ), 'until the plugin says the pages are ready, the list is as it was' );

echo "\nGroup: the tags of a note\n";
on( '' );
ok( '<p class="sn-post-frontmatter__divider has-rust-color has-text-color has-body-font-family" style="margin-top:0;margin-bottom:0">·</p><div class="sn-post-frontmatter__tags wp-block-post-terms has-text-color has-rust-color has-body-font-family"><a href="https://x.test/notas/etiqueta/ai-music/" rel="tag">Música con IA</a> · <a href="https://x.test/notas/etiqueta/c2pa/" rel="tag" lang="en">C2PA</a></div>' === sn_note_es_tags_html( 103 ), 'the tags of the English note, each to its Spanish page' );
ok( '' === sn_note_es_tags_html( 3 ), 'nothing on another page' );
$GLOBALS['snp']['tags'] = array();
ok( '' === sn_note_es_tags_html( 103 ), 'a note without tags has no loose separator' );
on( '' );
$GLOBALS['snp']['ready'] = false;
has( sn_note_es_tags_html( 103 ), '<span>Música con IA</span> · <span lang="en">C2PA</span>', 'until the pages are ready, plain text' );
$html = (string) file_get_contents( "$root/templates/single-sn_note_es.html" );
ok( strpos( $html, 'wp:post-time-to-read' ) < strpos( $html, 'wp:signal-noise/note-es-tags /' ) && strpos( $html, 'wp:signal-noise/note-es-tags /' ) < strpos( $html, 'wp:post-title' ), 'they stand after the reading time, as on an English note' );

echo "\nGroup: the English pages\n";
on( '', 'ai-music' );
$en = snp_render( $root );
foreach ( array( 'Topic &middot; AI Music</p>', 'Notes: Tag &middot; &ldquo;AI Music&rdquo;', '>1 note tagged</p>', 'href="https://x.test/notes/">All notes</a>', '>All tags</a>', 'Songs made with a model &amp; sung by one.' ) as $part ) { has( $en, $part, "an English tag page keeps $part" ); }

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
