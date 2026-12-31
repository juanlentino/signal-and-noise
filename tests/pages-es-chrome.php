<?php
/**
 * The Spanish Pages around the page: the theme says it draws them, the footer
 * and the feed link lead to them, /estadisticas/ has its template, and the
 * cache, the .json copies and llms.txt know their addresses.
 *
 * Run: php tests/pages-es-chrome.php
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

define( 'SN_LLMS_TXT_TEST', true );
define( 'SN_CONTENT_JSON_TEST', true );
require __DIR__ . '/lib/notes-page.php';
require __DIR__ . '/lib/notes-es-plugin.php';
require __DIR__ . '/lib/wp-html-api.php';
snt_require_wp_html_api();
$root = dirname( __DIR__ );
foreach ( array( 'lang-toggle', 'lang-chrome', 'notes-es', 'cache-headers-rules', 'content-json', 'llms-txt' ) as $module ) { require "$root/inc/$module.php"; }
function url_to_postid( $url ) { $GLOBALS['snp']['asked'][] = $url; return 0; }
function current_theme_supports( $feature ) { return false; }
function sn_note_es_is_unread( int $id ): bool { return in_array( $id, $GLOBALS['snp']['unread'] ?? array(), true ); }

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { ++$pass; echo "PASS: $m\n"; } else { ++$fail; echo "FAIL: $m\n"; } }

/** The English Pages named, each with a Spanish one when it has a path. */
function pages( array $pairs ) {
	snp_spanish_site();
	$id = 1000;
	foreach ( $pairs as $en => $es ) {
		snp_add( snp_post( ++$id, $en, '2026-01-01 00:00:00', array( 'post_type' => 'page', 'path' => $en ) ) );
		if ( $es ) {
			snp_add( snp_post( $id + 100, $es, '2026-01-01 00:00:00', array( 'post_type' => 'page', 'path' => $es ) ) );
			$GLOBALS['snp']['pairs'][ $id + 100 ] = $id;
		}
	}
}

echo "Group: what the theme says it can draw\n";
$setup = (string) file_get_contents( "$root/inc/setup.php" );
foreach ( array( 'sn-notes-in-spanish', 'sn-pages-in-spanish' ) as $feature ) {
	ok( str_contains( $setup, "add_theme_support( '$feature' );" ), $feature );
}

echo "\nGroup: the footer\n";
$nav = (string) shell_exec( 'php -r ' . escapeshellarg( 'define("ABSPATH","/"); require "' . "$root/blocks/meta-nav/render.php" . '";' ) );
pages( array( 'now' => 'ahora', 'accessibility' => 'accesibilidad', 'colophon' => 'colofon', 'stats' => 'estadisticas', 'privacy-policy' => '' ) );
$es = sn_lang_meta_nav( $nav );
foreach ( array( 'ahora' => array( 'Ahora: en qué estoy', 'Ahora' ), 'accesibilidad' => array( 'Accesibilidad: declaración', 'Accesibilidad' ), 'colofon' => array( 'Colofón: cómo está hecho este sitio', 'Colofón' ), 'estadisticas' => array( 'Estadísticas: qué se lee acá', 'Estadísticas' ) ) as $path => list( $name, $hint ) ) {
	ok( str_contains( $es, "<a href=\"https://x.test/$path/\" aria-label=\"$name\" data-hint=\"$hint\">" ), "$path: its address and its name, no mark" );
}
ok( 1 === substr_count( $es, 'hreflang="en"' ) && str_contains( $es, 'aria-label="Privacidad (en inglés): política"' ) && str_contains( $es, 'href="/privacy-policy/"' ), 'a page that is not in Spanish yet stays as it is' );
pages( array( 'privacy-policy' => 'privacidad' ) );
ok( str_contains( sn_lang_meta_nav( $nav ), '<a href="https://x.test/privacidad/" aria-label="Privacidad: política" data-hint="Privacidad">' ), 'and changes when it is' );

echo "\nGroup: the feed\n";
$rss = '<li class="wp-social-link"><a href="/notes/feed/" class="x"><svg><path d="M2"></path></svg><span class="screen-reader-text">Subscribe via RSS</span></a></li>';
ok( str_replace( 'Subscribe via RSS', 'Suscribite por RSS (en inglés)', $rss ) === sn_lang_feed_link( $rss, '' ), 'the English feed while there is no other' );
ok( str_replace( array( 'Subscribe via RSS', '/notes/feed/' ), array( 'Suscribite por RSS', 'https://x.test/notas/feed/' ), $rss ) === sn_lang_feed_link( $rss, 'https://x.test/notas/feed/' ), 'the feed of the Spanish notes when there is one' );
$other = '<li><a href="https://x.test/a" title="Subscribe via RSS feed"><span>Other</span></a></li>';
ok( $other === sn_lang_feed_link( $other, 'https://x.test/notas/feed/' ), 'another link is untouched' );

echo "\nGroup: /estadisticas/\n";
$bones = static function ( $file ) use ( $root ) {
	preg_match_all( '~<!-- /?wp:.*?-->|class="[^"]*"|style="[^"]*"~', (string) @file_get_contents( "$root/templates/$file" ), $m );
	return $m[0];
};
ok( count( $bones( 'page-stats.html' ) ) > 20 && $bones( 'page-stats.html' ) === $bones( 'page-estadisticas.html' ), 'its template has the blocks, classes and styles of /stats/: change one, change the other' );
$template = (string) @file_get_contents( "$root/templates/page-estadisticas.html" );
ok( str_contains( $template, '>Lo que se lee acá, contado en el borde de la red y sin cookies.</p>' ) && str_contains( $template, '<a href="#sn-public-stats-method">Cómo se mide</a>' ), 'its two lines are Spanish' );
$rows = array_column( json_decode( (string) file_get_contents( "$root/theme.json" ), true )['customTemplates'], null, 'name' );
ok( array( 'page' ) === ( $rows['page-estadisticas']['postTypes'] ?? null ) && '' !== ( $rows['page-estadisticas']['title'] ?? '' ), 'theme.json names it, for Pages only' );

echo "\nGroup: the cache and the .json copies\n";
foreach ( array( '/notas/etiquetas/', '/notas/etiqueta/audio/', '/firma-de-origen/' ) as $path ) {
	ok( sn_edge_cache_is_list_path( $path ), "$path lists notes" );
}
foreach ( array( '/notas/etiqueta/', '/notas/etiqueta/a/b/', '/firma-de-origen/as-substrate/', '/notas/una-nota/' ) as $path ) {
	ok( ! sn_edge_cache_is_list_path( $path ), "$path does not" );
}
$GLOBALS['snp']['asked'] = array();
sn_content_json_resolve( '/verificar.json' );
ok( array() === $GLOBALS['snp']['asked'], '/verificar.json is no copy of a page' );
sn_content_json_resolve( '/ahora.json' );
ok( array() !== $GLOBALS['snp']['asked'], '/ahora.json is' );

echo "\nGroup: llms.txt\n";
pages( array( 'home' => 'inicio', 'provenance' => 'firma-de-origen' ) );
$GLOBALS['snp']['options']['page_on_front'] = 1001;
$rows = sn_llms_txt_spanish_pages();
ok( array( 'Inicio', 'Notas', 'Firma de Origen' ) === array_column( $rows, 'title' ), 'the three doors to the Spanish site' );
$plain = sn_llms_txt_body( false );
$body  = sn_llms_txt_body( false, array(), array(), array(), null, $rows );
$added = "## In Spanish\n\n- [Inicio](https://x.test/inicio/): the home page.\n- [Notas](https://x.test/notas/): the notes, translated by AI, each with a link to the English original.\n- [Firma de Origen](https://x.test/firma-de-origen/): the research hub, translated by AI.\n\n";
ok( str_replace( '## Feeds', $added . '## Feeds', $plain ) === $body, 'one short section, and nothing else moves' );
ok( $plain === sn_llms_txt_body( false, array(), array(), array(), null, array() ), 'none, no section' );
$GLOBALS['snp']['unread'] = array( 1102 );
ok( array( 'Inicio', 'Notas' ) === array_column( sn_llms_txt_spanish_pages(), 'title' ), 'a page that waits to be read is not named' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
