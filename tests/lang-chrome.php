<?php
require_once __DIR__ . '/lib/components-source.php'; // the component layer, joined (2026-10-31 split)
/**
 * Tests: the header and footer in Spanish on Spanish pages (inc/lang-chrome.php,
 * inc/lang-chrome-footer.php), and English pages untouched.
 */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', '/' ); }

$pass = 0; $fail = 0;
function ok( $cond, $label ) {
	global $pass, $fail;
	if ( $cond ) { $pass++; echo "PASS: $label\n"; } else { $fail++; echo "FAIL: $label\n"; }
}
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return (string) $s; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function add_filter() {}
function __( $s ) { return $s; }

// sn_lang_nav_link_html() writes the href through WP_HTML_Tag_Processor.
require __DIR__ . '/lib/wp-html-api.php';
snt_require_wp_html_api();
require __DIR__ . '/../inc/lang-toggle.php';
require __DIR__ . '/../inc/lang-chrome.php';

echo "Group: a header nav link\n";
$li = '<li class="wp-block-navigation-item"><a class="wp-block-navigation-item__content" href="/music"><span class="wp-block-navigation-item__label">Music</span></a></li>';
$es = sn_lang_nav_link_html( $li, 'Music', '/music', 'https://x.test/musica/', '/musica' );
ok( false !== strpos( $es, '>Música</span>' ), 'the label is Spanish' );
ok( false !== strpos( $es, 'href="https://x.test/musica/"' ), 'it points at the published Spanish page' );
ok( false !== strpos( $es, '<a aria-current="page"' ), 'aria-current marks the Spanish page being viewed' );
$notes = sn_lang_nav_link_html( str_replace( array( '/music', 'Music' ), array( '/notes', 'Notes' ), $li ), 'Notes', '/notes', '', '/musica' );
ok( false !== strpos( $notes, '>Notas</span>' ) && false !== strpos( $notes, 'href="/notes"' ), 'a page with no Spanish version keeps its English href under a Spanish label' );
ok( false === strpos( $notes, 'aria-current' ), 'not current: no aria-current' );
// Owner, 2026-10-18: Spanish readers go to the notes anyway (a translator
// covers the English). /notas/ is a 404, so Notas keeps /notes/ and says the
// language changes, the way the footer's English links already do.
ok( 1 === preg_match( '#<a [^>]*hreflang="en"[^>]*href="/notes"|<a [^>]*href="/notes"[^>]*hreflang="en"#', $notes ), 'Notas points at the English /notes/ and carries hreflang="en" (' . $notes . ')' );
// Owner, 2026-12-29: nothing on the screen says a link leads to English. Only
// its name does, for a screen reader.
$nt = new WP_HTML_Tag_Processor( $notes );
$nt->next_tag( 'A' );
ok( null === $nt->get_attribute( 'data-hint' ), 'Notas shows no hint (' . $notes . ')' );
ok( 'Notas (en inglés): podés leerlas con el traductor del navegador.' === $nt->get_attribute( 'aria-label' ), 'its name starts with the visible "Notas" and carries the same words (WCAG 2.5.3)' );
ok( null === $nt->get_attribute( 'title' ), 'and no title, which the browser would draw' );
ok( false === strpos( $es, 'data-hint' ) && false === strpos( $es, 'aria-label' ), 'a link to a published Spanish page gets no hint and no extra name' );
$css = (string) preg_replace( '#/\*.*?\*/#s', '', snt_components_source() );
ok( 1 === preg_match( '/\.is-unavailable:focus-visible::after\s*\{[^}]*content:\s*attr\(data-hint\)/', $css ) && 1 === preg_match( '/@media \(hover: hover\)\s*\{\s*\.sn-lang-switch__seg\.is-unavailable:hover::after/', $css ), 'the hint on a disabled ES shows on keyboard focus and on hover' );
ok( 1 === preg_match( '/\}\s*\.sn-lang-switch__seg\.is-unavailable::after\s*\{([^}]*)\}/', $css, $hint ) && ! str_contains( $hint[1], 'content:' ), '...and never at rest: the box is declared without content' );
$critical = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( __DIR__ . '/../assets/css/critical.css' ) );
ok( 1 === preg_match_all( '/\.sn-en-tag\b[^{]*\{([^}]*)\}/', $critical . $css, $tag ) && str_contains( $tag[1][0], 'clip-path: inset(50%)' ) && str_contains( $tag[1][0], 'position: absolute' ), 'the plugin\'s "(en inglés)" is hidden from the eye at every width, and kept for a screen reader' );
ok( false === strpos( $es, 'hreflang' ), 'a link to a published Spanish page carries no hreflang="en"' );
ok( $li === sn_lang_nav_link_html( $li, 'Gallery', '/gallery', '', '/musica' ), 'an unknown link is left alone' );
// A URL is a replacement string for preg_replace(): "$1" or "\\1" in it would be
// read as a backreference and splice in the matched "<a ... href=" prefix
// (2026-10-16 audit). The href must carry the URL byte for byte.
foreach ( array( 'https://x.test/musica/?a=$1', 'https://x.test/musica/?a=\\1', 'https://x.test/musica/?a=${2}' ) as $odd ) {
	$got = sn_lang_nav_link_html( $li, 'Music', '/music', $odd, '/nope' );
	ok( false !== strpos( $got, 'href="' . $odd . '"' ), 'a "$" or "\\" in the Spanish URL stays literal in href: ' . $odd . ' -> ' . $got );
	ok( 1 === substr_count( $got, '<a ' ), 'and the link is not duplicated by a backreference: ' . $odd );
}

// Markup a regex on `href="..."` misreads: a ">" inside an earlier value ends
// its `[^>]*` early, and a single-quoted or unquoted href never matches. Core's
// HTML API parses the tag, so each one gets the Spanish href.
$musica = 'https://x.test/musica/';
foreach ( array(
	'<a title="Music > Spanish" href="/music"><span class="wp-block-navigation-item__label">Music</span></a>',
	"<a class=\"wp-block-navigation-item__content\" href='/music'><span class=\"wp-block-navigation-item__label\">Music</span></a>",
	'<a class="wp-block-navigation-item__content" href=/music><span class="wp-block-navigation-item__label">Music</span></a>',
) as $odd_tag ) {
	$got  = sn_lang_nav_link_html( $odd_tag, 'Music', '/music', $musica, '/nope' );
	$tags = new WP_HTML_Tag_Processor( $got );
	$tags->next_tag( 'A' );
	ok( $musica === $tags->get_attribute( 'href' ) && 1 === substr_count( $got, '<a ' ), 'the Spanish href lands on an odd tag: ' . $odd_tag . ' -> ' . $got );
}

echo "\nGroup: the chrome strings\n";
ok( false === strpos( (string) file_get_contents( __DIR__ . '/../inc/lang-chrome.php' ), 'sn-logo-link' ), 'the logo is not string-swapped here: it is core/site-title, named in inc/site-title-logo.php' );
ok( false !== strpos( sn_lang_chrome_strings( '<nav aria-label="Main navigation"><button aria-label="Open menu"></button><button aria-label="Close menu"></button></nav>' ), 'aria-label="Navegación principal"><button aria-label="Abrir el menú"></button><button aria-label="Cerrar el menú">' ), 'the nav and menu buttons are named in Spanish' );
ok( false !== strpos( sn_lang_chrome_strings( '<span class="sn-cmdk-trigger-label">Search</span>' ), '>Buscar<' ), 'Search becomes Buscar' );

echo "\nGroup: the footer\n";
$nav = (string) shell_exec( 'php -r ' . escapeshellarg( 'define("ABSPATH","/"); require "' . __DIR__ . '/../blocks/meta-nav/render.php";' ) );
$es_nav = sn_lang_meta_nav( $nav );
ok( '' !== $nav && 5 === substr_count( $es_nav, 'hreflang="en"' ), 'all five meta links switch, each marked hreflang="en"' );
ok( false === strpos( $es_nav, 'title=' ), 'the Spanish footer carries no title either' );
ok( false !== strpos( $es_nav, 'data-hint="Colofón"' ) && 5 === substr_count( $es_nav, '(en inglés)' ) && 0 === preg_match( '/data-hint="[^"]*ingl/', $es_nav ), 'the hints are the plain Spanish names; only the five names for a screen reader say the page is English' );
preg_match_all( '~aria-label="([^"]*)" data-hint="([^"]*)"~', $es_nav, $named, PREG_SET_ORDER );
ok( 5 === count( $named ) && ! array_filter( $named, static fn( $m ) => ! str_starts_with( $m[1], $m[2] ) ), 'each icon\'s name starts with the hint a reader sees (WCAG 2.5.3)' );
ok( false === strpos( $es_nav, 'sn-en-tag' ), 'and the row of icons ends as it does in English' );
ok( false === strpos( $nav, 'Colofón' ), 'the English meta-nav is untouched (the pinned bytes render without the plugin)' );
// HTML API, not exact bytes (2026-11-10): attribute order, an added class or
// single quotes no longer stop the Spanish from applying.
$odd = "<nav class=\"wp-block-navigation x\" aria-label='Main navigation'><button data-x=\"1\" aria-label=\"Open menu\" class=\"a\"></button></nav><span class=\"sn-cmdk-trigger-label extra\">Search</span>";
$got = sn_lang_chrome_strings( $odd );
ok( false !== strpos( $got, 'Navegación principal' ) && false !== strpos( $got, 'Abrir el menú' ) && false !== strpos( $got, '>Buscar<' ), 'the chrome strings switch on reordered, re-quoted, extra-class markup: ' . $got );
ok( '<p aria-label="Main navigation menu">Search</p>' === sn_lang_chrome_strings( '<p aria-label="Main navigation menu">Search</p>' ), 'only whole values are translated, and Search only in the trigger label' );
$re = str_replace( '<a href="/now/" aria-label="Now: what I&#8217;m focused on" data-hint="Now">', '<a data-hint="Now" class="z" href="/now/" aria-label="Now: what I&#8217;m focused on">', $nav );
$es_re = sn_lang_meta_nav( $re );
ok( 5 === substr_count( $es_re, 'hreflang="en"' ) && false !== strpos( $es_re, 'data-hint="Ahora"' ), 'the meta-nav switches with its attributes reordered' );

// The footer's RSS link (core/social-link, service feed): its label in Spanish
// on a Spanish page (owner, 2026-11-22). Core prints the label in a span; an
// aria-label or title that repeats it switches with it. The feed URL stays.
$rss = '<li class="wp-social-link wp-social-link-feed  wp-block-social-link"><a href="https://x.test/notes/feed/" class="wp-block-social-link-anchor"><svg width="24" height="24" viewBox="0 0 24 24"><path d="M2,8.667V12"></path></svg><span class="wp-block-social-link-label screen-reader-text">Subscribe via RSS</span></a></li>';
ok( function_exists( 'sn_lang_feed_link' ), 'sn_lang_feed_link() is defined' );
$es_rss = function_exists( 'sn_lang_feed_link' ) ? sn_lang_feed_link( $rss ) : '';
ok( str_replace( 'Subscribe via RSS', 'Suscribite por RSS (en inglés)', $rss ) === $es_rss, 'the RSS label reads "Suscribite por RSS (en inglés)", and nothing else in the link moves: ' . $es_rss );
ok( false !== strpos( $es_rss, 'href="https://x.test/notes/feed/"' ), 'the feed URL is the same' );
$rss_named = str_replace( '<a href=', '<a title="Subscribe via RSS" aria-label="Subscribe via RSS" href=', $rss );
$es_named  = function_exists( 'sn_lang_feed_link' ) ? sn_lang_feed_link( $rss_named ) : '';
ok( 3 === substr_count( $es_named, 'Suscribite por RSS' ) && false === strpos( $es_named, 'Subscribe' ), 'an aria-label or title that repeats the label switches with it' );
$other = '<li class="wp-social-link wp-social-link-github"><a href="https://github.com/x" aria-label="Subscribe via RSS feed"><span class="wp-block-social-link-label screen-reader-text">GitHub</span></a></li>';
ok( function_exists( 'sn_lang_feed_link' ) && $other === sn_lang_feed_link( $other ), 'only the whole label is translated: another link is untouched' );
// English pages: the filter returns core's markup, the same bytes as before.
$lc_src = (string) file_get_contents( __DIR__ . '/../inc/lang-chrome-footer.php' );
ok( 1 === preg_match( "~'render_block_core/social-link',\s*static function \( \\\$html \) \{\s*return sn_theme_is_spanish\(\) \? sn_lang_feed_link\( \(string\) \\\$html, sn_notes_es_feed_url\(\) \) : \\\$html;~", $lc_src ), 'the social-link filter passes an English page through untouched and translates only on a Spanish one' );
ok( false !== strpos( (string) file_get_contents( __DIR__ . '/../parts/footer.html' ), '"label":"Subscribe via RSS"' ), 'the template part keeps its English label' );

$footer = (string) file_get_contents( __DIR__ . '/../parts/footer.html' );
ok( false === strpos( $footer, 'lang-toggle' ) && false === strpos( $footer, 'sn-lang-footer' ), 'the footer carries no language link: the header switch is the one place' );
ok( ! function_exists( 'sn_lang_footer_link_html' ), 'the footer link builder is gone' );
ok( 'Light' === sn_theme_t( 'Light', 'Claro' ), 'without the plugin, the theme speaks English' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail ? 1 : 0 );
