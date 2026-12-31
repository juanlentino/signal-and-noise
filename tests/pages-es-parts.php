<?php
/**
 * What a Spanish Page takes from its English one: a paper's brow, series, next
 * essay and place in the rail (inc/essay-es.php), its stylesheet, and its
 * absence from the English site index (inc/pages-es.php).
 *
 * Run: php tests/pages-es-parts.php
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

foreach ( array( 'SN_PILLAR_EYEBROW_TEST', 'SN_ESSAY_RUNOUT_TEST', 'SN_INDEX_RENDER_TEST', 'SN_CMDK_TEST' ) as $switch ) { define( $switch, true ); }
require __DIR__ . '/lib/notes-page.php';
require __DIR__ . '/lib/notes-es-plugin.php';
require __DIR__ . '/lib/wp-html-api.php';
snt_require_wp_html_api();
$root = dirname( __DIR__ );
foreach ( array( 'notes-index-helpers', 'lang-toggle', 'lang-chrome', 'notes-es', 'pillar-title-eyebrow', 'pages-es', 'essay-es', 'essay-signal-path', 'essay-tracklist', 'essay-runout', 'next-essay', 'cms-page-styles', 'command-palette', 'page-index-render' ) as $module ) {
	require "$root/inc/$module.php";
}
function sn_lang_page_kind( int $id ): string { return $GLOBALS['snp']['kinds'][ $id ] ?? ''; }
function sn_lang_is_page( $slug ) { return false; }
function get_page_uri( $p ) { $p = get_post( $p ); return $p->path ?? $p->post_name ?? ''; }
function is_admin() { return false; }
function is_feed() { return false; }
function get_the_ID() { return get_queried_object_id(); }
function wp_unique_id( $p ) { return $p . '1'; }
function get_block_wrapper_attributes( $a ) { return 'class="' . $a['class'] . '"'; }
function sn_notes_reading_time_for_slug( $slug ) { return 0 === strpos( $slug, 'firma-de-origen/' ) ? '7 min read' : '6 min read'; }
function sn_prov_view_data( $id ) { return array( 'note_uid' => 'abcdef0123', 'version' => 2, 'versions' => array() ); }
function get_theme_file_uri( $f ) { return $f; }
function sn_asset_ver( $f ) { return '1'; }
function wp_enqueue_style( $handle ) { $GLOBALS['snp']['styles'][] = $handle; }
function sn_theme_pillar_sort( $d ) { usort( $d, static fn( $a, $b ) => strcmp( $a['designation'], $b['designation'] ) ); return $d; }
function sn_theme_pillar_designation_parts( $d ) { return array_map( 'floatval', explode( '.', $d ) ); }
function sn_theme_pillar_descriptors() {
	return array(
		array( 'slug' => 'provenance/over-detection', 'title' => 'Over <Detection>', 'dek' => 'English one.', 'designation' => '1.00' ),
		array( 'slug' => 'provenance/as-substrate', 'title' => 'As Substrate', 'dek' => 'English two.', 'designation' => '2.00' ),
		array( 'slug' => 'provenance/without-institutions', 'title' => 'Without Institutions', 'dek' => 'English three.', 'designation' => '3.00' ),
	);
}

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { ++$pass; echo "PASS: $m\n"; } else { ++$fail; echo "FAIL: $m\n"; } }
function has( $html, $needle, $m ) { ok( str_contains( (string) $html, $needle ), $m ); }

/** The hub and three papers, two of them in Spanish too. */
function site( $queried ) {
	snp_spanish_site();
	$page = static fn( $id, $title, $path, $more = array() ) => snp_post( $id, $title, '2026-01-01 00:00:00', array_merge( array( 'post_type' => 'page', 'path' => $path, 'post_excerpt' => '' ), $more ) );
	$body = static fn( $word ) => "<p>Intro.</p><p>$word 1</p><h2 id=\"uno\">Uno</h2><p>Text.</p><p>$word 2</p><h2 id=\"dos\">Dos</h2><p>Text.</p>";
	snp_add(
		$page( 800, 'Provenance', 'provenance' ),
		$page( 801, 'Over <Detection>', 'provenance/over-detection', array( 'post_content' => $body( 'Section' ) ) ),
		$page( 802, 'As Substrate', 'provenance/as-substrate' ),
		$page( 803, 'Without Institutions', 'provenance/without-institutions' ),
		$page( 810, 'Firma de Origen', 'firma-de-origen' ),
		$page( 811, 'Over <Detection>', 'firma-de-origen/over-detection', array( 'post_content' => $body( 'Sección' ) ) ),
		$page( 812, 'As Substrate', 'firma-de-origen/as-substrate', array( 'post_excerpt' => 'Dos en español.' ) )
	);
	$GLOBALS['snp']['pairs']  += array( 810 => 800, 811 => 801, 812 => 802 );
	$GLOBALS['snp']['queried'] = $queried;
	foreach ( array( 801 => '1.00', 802 => '2.00', 803 => '3.00' ) as $id => $no ) { $GLOBALS['snp']['meta'][ $id ] = array( '_sn_pillar' => '1', '_sn_pillar_designation' => $no ); }
	sn_pillar_eyebrow_reset();
}
function brow() { return sn_pillar_eyebrow_filter( '<h1>T</h1>', array( 'blockName' => 'core/post-content' ) ); }
function rail( $root, $attributes = array() ) { ob_start(); include "$root/blocks/pillar-essays/render.php"; return ob_get_clean(); }

echo "Group: a paper in Spanish\n";
site( 811 );
$brow = brow();
has( $brow, '<p class="sn-catalog-eyebrow sn-pillar-designation"><a href="https://x.test/firma-de-origen/">&#8470; 1.00 &middot; Ensayo principal</a></p>', 'the brow has the number of the English paper and leads to /firma-de-origen/' );
has( $brow, '<nav class="sn-signal-path" aria-label="Serie de ensayos">', 'the series' );
has( $brow, '<li aria-current="page"><span class="sn-signal-path__no">1.00</span><span class="sn-signal-path__title" lang="en">Over &lt;Detection&gt;</span></li>', 'its own place in it, its English title marked' );
has( $brow, '<a href="https://x.test/firma-de-origen/as-substrate/"><span class="sn-signal-path__no">2.00</span><span class="sn-signal-path__title" lang="en">As Substrate', 'a paper that is in Spanish leads to its Spanish page' );
has( $brow, '<a href="https://x.test/provenance/without-institutions/" hreflang="en"><span', 'one that is not leads to the English one, and says so' );
has( $brow, 'aria-label="Secciones"><p class="sn-essay-tracklist__head"><span>Lado A &middot; 2 secciones</span>', 'its sections, read from its Spanish text' );
ok( str_ends_with( $brow, '<h1>T</h1>' ), 'all of it over the text' );
ok( '<div>x</div>' === sn_essay_runout_filter( '<div>x</div>', array( 'blockName' => 'core/post-content' ) ), 'no line of the signed record: the signed text is the English one' );
has( sn_next_essay_html(), '<nav class="sn-next-essay" aria-label="Siguiente ensayo"><a class="sn-next-essay__link" href="https://x.test/firma-de-origen/as-substrate/" data-sn-goal="next_essay"><span class="sn-next-essay__dir">Siguiente ensayo →</span> <span class="sn-next-essay__title" lang="en">As Substrate</span>', 'the next essay, in Spanish' );
site( 812 );
has( sn_next_essay_html(), 'href="https://x.test/provenance/without-institutions/" hreflang="en" data-sn-goal', 'the next one is the English page while it has no other' );
site( 810 );
ok( '<h1>T</h1>' === brow() && '' === sn_next_essay_html(), 'the hub is not a paper' );

echo "\nGroup: the rail and the search panel\n";
$rail = rail( $root );
has( $rail, '<a class="sn-notes-pillar-cta" href="https://x.test/firma-de-origen/over-detection/">Leer el ensayo</a>', 'the rail leads to the Spanish page' );
has( $rail, 'Ensayo principal &middot; 7 min de lectura', 'with the reading time of its text' );
has( $rail, '<p class="sn-notes-pillar-dek">Dos en español.</p>', 'and its summary' );
has( $rail, '<p class="sn-notes-pillar-dek" lang="en">English one.</p>', 'a summary that is only in English says so' );
has( $rail, 'href="https://x.test/provenance/without-institutions/" hreflang="en">', 'and so does an address' );
$panel = sn_cmdk_build_data()['pillars'];
ok( 'https://x.test/firma-de-origen/over-detection/' === $panel[0]['u'] && 'https://x.test/provenance/without-institutions/' === $panel[2]['u'], 'the panel leads where the rail does' );
ok( 'en' === $panel[0]['l'], 'and marks an English title' );
$GLOBALS['snp']['posts'][811]->post_title = 'Más que detectar';
$panel = sn_cmdk_build_data()['pillars'];
ok( array( 't' => 'Más que detectar', 'u' => 'https://x.test/firma-de-origen/over-detection/' ) === $panel[0], 'a paper with a Spanish title carries no mark' );

echo "\nGroup: the English paper\n";
site( 801 );
$brow = brow();
has( $brow, '<a href="https://x.test/provenance/">&#8470; 1.00 &middot; Pillar Essay</a>', 'the brow' );
ok( ! str_contains( $brow . sn_next_essay_html() . rail( $root ), 'firma-de-origen' ) && ! str_contains( $brow . sn_next_essay_html(), 'lang=' ), 'its links and titles are as they were' );
has( $brow, '<span>Side A &middot; 2 sections</span>', 'its sections' );

echo "\nGroup: stylesheets\n";
$pages = array( 'now' => 'sn-now', 'about/uses' => 'sn-uses', 'accessibility' => 'sn-a11y', 'workflow' => 'sn-workflow', 'call' => null );
foreach ( $pages as $path => $handle ) {
	site( 960 );
	snp_add( snp_post( 960, 'x', '2026-01-01 00:00:00', array( 'post_type' => 'page', 'path' => 'es/x' ) ), snp_post( 961, 'x', '2026-01-01 00:00:00', array( 'post_type' => 'page', 'path' => $path ) ) );
	$GLOBALS['snp']['pairs'][960] = 961;
	sn_enqueue_cms_page_styles();
	ok( ( $handle ? array( $handle ) : null ) === ( $GLOBALS['snp']['styles'] ?? null ), "the Spanish page of /$path/ has " . ( $handle ?? 'none' ) );
}

echo "\nGroup: the site index\n";
site( 0 );
$GLOBALS['snp']['kinds'] = array( 810 => 'translated', 811 => 'translated', 812 => 'coded', 800 => 'translated', 950 => 'written', 900 => 'written' );
$ids = array_column( sn_index_listed_pages( sn_index_pages_query()->posts ), 'ID' );
ok( ! array_intersect( array( 810, 811, 812 ), $ids ), 'a Spanish Page that AI translated or code prints is left out' );
ok( ! array_diff( array( 800, 801, 900, 950, 951 ), $ids ), 'the English ones and those the owner wrote stay' );
ok( array_is_list( $ids ), 'and the list has no holes' );
snp_add( ...array_map( static fn( $id ) => snp_post( $id, 'Page', '2027-01-01 00:00:00', array( 'post_type' => 'page' ) ), range( 2000, 2119 ) ) );
$ids = array_column( sn_index_listed_pages( sn_index_pages_query()->posts ), 'ID' );
ok( 100 === count( $ids ) && ! array_intersect( array( 810, 811, 812 ), $ids ), 'the limit of 100 counts the Pages listed, not the ones left out' );
ok( 1 === preg_match( '/\$sn_pages\s*=\s*sn_index_listed_pages\( sn_index_pages_query\(\)->posts \);/', (string) file_get_contents( "$root/inc/page-index-render.php" ) ), 'the page prints and counts that list' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
