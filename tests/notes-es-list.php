<?php
/**
 * The notes list in Spanish (/notas/): the /notes renderer, printed for the
 * Spanish page. tests/notes-en-beside-es.php has the English page beside it.
 *
 * Run: php tests/notes-es-list.php
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

require __DIR__ . '/lib/notes-page.php';
require __DIR__ . '/lib/notes-es-plugin.php';
$root = dirname( __DIR__ );
foreach ( array( 'notes-index-helpers', 'notes-index-row', 'blocks-view-transitions', 'lang-toggle', 'notes-es', 'page-notes-template' ) as $module ) {
	require "$root/inc/$module.php";
}
define( 'SN_404_RECOVERY_TEST', true );
require "$root/inc/404-recovery.php";
function sn_theme_t( $en, $es ) { return sn_theme_is_spanish() ? $es : $en; }

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { ++$pass; echo "PASS: $m\n"; } else { ++$fail; echo "FAIL: $m\n"; } }
function has( $html, $needle, $m ) { ok( false !== strpos( $html, $needle ), $m ); }
function lacks( $html, $needle, $m ) { ok( false === strpos( $html, $needle ), $m ); }

// The answer to a request, as it is sent: the hooks print it and exit.
function is_admin() { return false; }
function is_feed() { return false; }
function is_search() { return false; }
function get_theme_file_path( $file ) { return dirname( __DIR__ ) . '/' . $file; }
function sn_edge_cache_template_redirect() {}
if ( isset( $argv[2] ) ) {
	snp_spanish_site();
	$GLOBALS['snp']['queried'] = (int) $argv[1];
	$_SERVER['REQUEST_URI']    = $argv[2];
	foreach ( $GLOBALS['snp_actions']['template_redirect'] as $hook ) { $hook(); }
	exit;
}

echo "Group: which request is the Spanish list\n";
snp_spanish_site();
ok( sn_notes_es_is_list() && sn_notes_owns_request(), 'the page paired with /notes/ is the Spanish list, and the /notes renderer and stylesheet own it' );
ok( ! sn_notes_is_index_request(), 'it is not the English index: the title and the page redirects of /notes/ stay with /notes/' );
$GLOBALS['snp']['queried'] = 951;
ok( ! sn_notes_es_is_list() && ! sn_notes_owns_request(), 'another Spanish page is not' );
$GLOBALS['snp']['queried'] = 103;
ok( ! sn_notes_es_is_list(), 'a Spanish note is not' );

echo "\nGroup: the page\n";
snp_spanish_site();
$es = snp_render( $root );
has( $es, '<p class="sn-notes-eyebrow">Índice &middot; 2026</p>', 'the eyebrow' );
has( $es, '<h1 class="sn-notes-headline">Notas.</h1>', 'the headline' );
has( $es, 'Notas de trabajo sobre música, IA y la infraestructura que hay detrás. Escribo cuando hay algo que vale la pena contar.', 'the dek' );
ok( str_contains( wp_strip_all_tags( $es ), 'Las notas llegan a tu lector de feeds el día que salen: RSS o JSON Feed.' ), 'the feed line: the notes, not every one, since the feed has those with a Spanish version' );
ok( 1 === preg_match( '#<a href="https://x.test/notes/feed/" hreflang="en">RSS</a> o <a href="https://x.test/feed/json/" hreflang="en">JSON Feed</a>#', $es ), 'both feeds, each link marked as English' );
has( $es, '>Notas: índice</p>', 'the section label' );
has( $es, '03 <span class="sn-notes-meta-bullet" aria-hidden="true">&middot;</span> Actualizado el 2026.12.28', 'the number of notes and the newest date' );
has( $es, 'ENGLISH SLOT', 'an empty Spanish page shows the body of the English one in the side column' );
$GLOBALS['snp']['posts'][950]->post_content = 'CAJA EN ESPAÑOL';
$own = snp_render( $root );
ok( false !== strpos( $own, 'CAJA EN ESPAÑOL' ) && false === strpos( $own, 'ENGLISH SLOT' ), 'a Spanish page with a body shows its own' );
foreach ( array( 'Start here', 'First time?', 'All tags', '/notes/tags/', 'sn-notes-wayfinding', 'Search notes', 'Last updated', 'Every note lands', 'Nothing is sent' ) as $english ) {
	lacks( $es, $english, "no \"$english\"" );
}
ok( ! str_contains( $es . file_get_contents( __DIR__ . '/../assets/css/notes.css' ), 'summaries' ), 'a summary opens on hover and focus, as on /notes/' );

echo "\nGroup: the rows\n";
ok( 3 === substr_count( $es, '<li class="sn-notes-row">' ), 'every note once, the pinned one among them in date order' );
has( $es, '<h2 class="sn-notes-row-title" style="view-transition-name: sn-note-la-cancion;"><a href="https://x.test/notas/la-cancion/">La canción &lt;que&gt; quedó</a></h2>', 'a translated note: its Spanish title, escaped, and its Spanish address' );
has( $es, '<p class="sn-notes-row-excerpt">Qué pasó con la grabación.</p>', 'its Spanish summary' );
has( $es, '>06 min<', 'the reading time of the Spanish text' );
has( $es, '<span class="sn-notes-row-tags">Música con IA</span>', 'its tag in Spanish, plain text' );
lacks( $es, '/tag/', 'no link to a tag archive' );
$GLOBALS['snp']['tags'][3][] = (object) array( 'term_id' => 6, 'name' => 'New Tag', 'slug' => 'new-tag' );
has( snp_render( $root ), '<span class="sn-notes-row-tags" lang="en">New Tag</span>', 'a tag without a Spanish name keeps its own, marked as English' );
array_pop( $GLOBALS['snp']['tags'][3] );
lacks( $es, 'sn-notes-row-prov', 'no version mark' );
has( $es, '<span class="sn-notes-row-no" aria-hidden="true">003</span>', 'the catalog number of the note' );
has( $es, '<a href="https://x.test/notes/n-2/" hreflang="en" lang="en">Second note</a>', 'a note without a translation keeps its English title and address, marked as English' );
has( $es, '<p class="sn-notes-row-excerpt" lang="en">Summary 2.</p>', 'with no Spanish summary either, its English one is marked too' );
has( $es, '<a href="https://x.test/notes/n-1/" hreflang="en" lang="en">First note</a>', 'a note that has only its summary in Spanish keeps its English title, marked as English' );
has( $es, '<p class="sn-notes-row-excerpt">Quién firma una partitura.</p>', 'over its Spanish summary, as plain text and with no mark' );
lacks( $es, 'ya reemplaza', 'the summary of the Spanish note goes first' );
ok( strpos( $es, 'La canción' ) < strpos( $es, 'Second note' ) && strpos( $es, 'Second note' ) < strpos( $es, 'First note' ), 'newest first' );
ok( array( array( 103 ) ) === array_slice( $GLOBALS['snp']['primed'], -1 ), 'the Spanish notes are read in one go' );
snp_add( snp_post( 9, 'Private note', '2026-12-29 10:00:00', array( 'post_password' => 'x' ) ) );
lacks( snp_render( $root ), 'Private note', 'a note with a password stays out' );
for ( $i = 10; $i < 40; $i++ ) { snp_add( snp_post( $i, "Note $i", sprintf( '2026-%02d-05 10:00:00', 1 + $i % 12 ) ) ); }
$long = snp_render( $root );
foreach ( array( 'Enero', 'Agosto', 'Septiembre', 'Diciembre' ) as $month ) { has( $long, '<span class="sn-notes-month-m">' . $month . '</span>', "$month in Spanish" ); }
lacks( $long, '>December<', 'and none in English' );

echo "\nGroup: the search\n";
$find = static function ( $term ) use ( $root ) { snp_spanish_site(); $_GET['buscar'] = $term; return snp_render( $root ); };
snp_spanish_site();
ok( 1 === preg_match( '#<form class="sn-notes-search" method="get" action="https://x.test/notas/">\s*<label class="screen-reader-text" for="sn-notes-q">Buscar notas</label>\s*<input type="search" id="sn-notes-q" name="buscar" value="" placeholder="Buscar notas"#', $es ), 'the form asks this page, with ?buscar=' );
has( $es, 'aria-label="Buscar"', 'its button is named in Spanish' );
$hit = $find( 'CANCION grabacion' );
ok( 1 === substr_count( $hit, '<li class="sn-notes-row">' ) && false !== strpos( $hit, 'La canción' ), 'every word is looked for in title and summary, without accents or capitals' );
has( $hit, '>1 nota encontrada</p>', 'one found' );
has( $find( 'graba' ), '>1 nota encontrada</p>', 'the start of a word finds it' );
has( $find( 'cion' ), 'Ninguna nota coincide', 'the middle of a word does not: IA is not looked for inside historia' );
ok( array( 'quien', 'firma', 'ia' ) === sn_notes_es_words( '&#8220;¿Quién firma?&#8221; <em>IA</em>' ), 'the code of a sign is not a word' );
has( $find( '¿?' ), 'Ninguna nota coincide', 'signs alone find nothing' );
has( $hit, 'Notas: búsqueda &middot; &laquo;CANCION grabacion&raquo;', 'the label names the words' );
has( $hit, '<a class="sn-notes-section-clear" href="https://x.test/notas/">Borrar &times;</a>', 'the way back is this page' );
lacks( $hit, 'sn-notes-month-band', 'the result is a flat list' );
has( $find( 'note' ), '>2 notas encontradas</p>', 'the words a row shows are searched, so an untranslated note is found by its English title' );
$hit = $find( 'quien firma' );
ok( 1 === substr_count( $hit, '<li class="sn-notes-row">' ) && str_contains( $hit, 'First note' ), 'and by its Spanish summary' );
has( $find( 'summary' ), '>1 nota encontrada</p>', 'an English summary is looked through only where the row shows it' );
$none = $find( '<b>zzz</b>' );
has( $none, 'Ninguna nota coincide con &laquo;zzz&raquo;.', 'nothing found, in Spanish, with the words cleaned' );
lacks( $none, 'Nothing matches', 'and not in English' );
has( $find( '   ' ), '>Notas: índice</p>', 'an empty search is the list' );
snp_spanish_site();
$_GET['s'] = 'zzz';
ok( 3 === substr_count( snp_render( $root ), '<li class="sn-notes-row">' ), 'the English ?s= does nothing here' );
snp_spanish_site();
$GLOBALS['snp']['queried'] = 951;
$_GET['buscar']            = 'algo';
ok( '' === sn_notes_es_search_term(), '?buscar= on another page is no search' );

$robots = $GLOBALS['snp_filters']['sn_seo_robots_directives'];
snp_spanish_site();
ok( ! in_array( 'noindex', $robots( array() ), true ), 'search engines may keep the list' );
$_GET['buscar'] = 'cancion';
ok( in_array( 'noindex', $robots( array() ), true ), 'but not a search of it' );
$_GET['buscar'] = '0';
ok( in_array( 'noindex', $robots( array() ), true ) && str_contains( snp_render( $root ), 'Ninguna nota coincide con &laquo;0&raquo;' ), 'a search for 0 is a search, for them too' );

echo "\nGroup: the links\n";
function sn_lang_links_in_spanish( $html ) { return str_replace( '</a>', ' (en inglés)</a>', $html ); }
ok( '<a>RSS (en inglés)</a>' === sn_notes_es_links( '<a>RSS</a>' ), 'the finished page goes through the companion plugin, as every Spanish page does' );
$sent = static fn( $page, $uri ) => (string) shell_exec( implode( ' ', array_map( 'escapeshellarg', array( PHP_BINARY, __FILE__, $page, $uri ) ) ) );
$list = $sent( '950', '/notas/' );
ok( str_contains( $list, '>Notas.</h1>' ) && str_contains( $list, 'RSS (en inglés)</a>' ), 'the Spanish list as it is sent has been through it' );
$list = $sent( '900', '/notes/' );
ok( str_contains( $list, '>Notes.</h1>' ) && ! str_contains( $list, '(en inglés)' ), 'and /notes/ has not' );

echo "\nGroup: the \"not found\" page\n";
snp_spanish_site();
$GLOBALS['snp']['queried'] = 951;
$lost = sn_404_suggestions_shortcode();
has( $lost, '<a href="https://x.test/notas/la-cancion/">La canción &lt;que&gt; quedó</a>', 'under a Spanish address the newest notes are the Spanish ones' );
has( $lost, '<a href="https://x.test/notes/n-2/" hreflang="en" lang="en">Second note</a>', 'and one without a translation is marked as English' );
$GLOBALS['snp']['queried'] = 0;
lacks( sn_404_suggestions_shortcode(), 'canción', 'the English page lists the English ones' );

echo "\nGroup: without the companion plugin\n";
$code = 'define("ABSPATH","/"); function add_filter(){} function is_page(){return true;} require ' . var_export( "$root/inc/notes-es.php", true ) . '; echo json_encode( array( sn_notes_es_for(3), sn_notes_es_original(3), sn_notes_es_tag_label((object) array("name"=>"AI Music")), sn_notes_es_is_list(), sn_notes_es_links("<a>"), sn_notes_es_known_summary((object) array("post_name"=>"n-1")) ) );';
ok( '[0,0,"AI Music",false,"<a>",""]' === trim( (string) shell_exec( 'php -r ' . escapeshellarg( $code ) ) ), 'no Spanish note, no original, the English tag name, no Spanish list, the page as it is, no Spanish summary' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
