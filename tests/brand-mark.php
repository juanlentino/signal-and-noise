<?php
/**
 * Standalone test: the header's brand.
 *
 * 13.5.0 replaced a broken uploads-hosted logo with the JL mark inlined as
 * SVG. 14.0.0 (owner, 2026-09-22): the page carries the WORDMARK, the name
 * as live text in Bebas, and the JL monogram stays the favicon and OG image.
 * These pins hold: no image and no uploads dependency, one ink token, a
 * box with the old mark's heights so the header offsets hold, a home link
 * with one accessible name, and the brand once per page.
 *
 * Run: php tests/brand-mark.php
 * @since Unreleased
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

require_once __DIR__ . '/lib/custom-colors.php';
require_once __DIR__ . '/lib/header-height.php';
$root   = dirname( __DIR__ );
$header = (string) file_get_contents( $root . '/parts/header.html' );

echo "brand-mark — the header wordmark\n\nGroup 1: the header carries the wordmark as live text\n";
ok( false !== strpos( $header, '<!-- wp:site-title {"level":0,"isLink":true,"className":"sn-logo-link"} /-->' ) && false === strpos( $header, 'wp:html' ),
	'the logo is core/site-title (a P wrapper, the name from Settings, the link from home_url), not a hand-written anchor; tests/site-title-logo.php pins its link' );
ok( false === strpos( $header, '<svg' ) && false === strpos( $header, 'jl-mark' ), 'the header carries no SVG and no monogram: the page brand is the wordmark' );
ok( false === strpos( $header, '<img' ) && false === strpos( $header, 'wp-content/uploads' ), 'no <img> and no uploads URL remain in the header' );
// The monogram lives on off the page: favicon, touch icon, OG image.
foreach ( array( 'favicon.svg', 'favicon.ico', 'apple-touch-icon.png', 'og-image.png', 'jl-mark.svg' ) as $f ) {
	ok( is_file( $root . "/assets/brand/$f" ), "assets/brand/$f still ships (the JL monogram stays the icon and OG image)" );
}

echo "\nGroup 2: nothing in the theme references the dead attachment\n";
$hits = array();
foreach ( array( 'parts', 'templates', 'patterns', 'blocks', 'inc', 'assets/css', 'assets/js', 'styles' ) as $dir ) {
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/' . $dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $it as $f ) {
		if ( false !== strpos( (string) file_get_contents( (string) $f ), 'cropped-jl_logo' ) ) { $hits[] = substr( (string) $f, strlen( $root ) + 1 ); }
	}
}
ok( empty( $hits ), 'zero references to cropped-jl_logo-min-150x150.webp' . ( $hits ? ': ' . implode( ', ', $hits ) : '' ) );

echo "\nGroup 3: the wordmark's face, size and ink\n";
$heights = array(); $widths = array();
foreach ( array( 'critical', 'layout', 'responsive' ) as $css ) {
	$src = (string) file_get_contents( $root . "/assets/css/$css.css" );
	preg_match_all( '/\.sn-wordmark\s*\{([^}]*)\}/s', $src, $m );
	foreach ( $m[1] as $body ) {
		if ( preg_match( '/height:\s*(\d+)px/', $body, $h ) ) { $heights[] = (int) $h[1]; }
		if ( preg_match( '/\bwidth:\s*(\d+)px/', $body ) ) { $widths[] = $css; }
	}
}
ok( 3 === count( $heights ), 'the wordmark box has one explicit height at every breakpoint (' . count( $heights ) . ' found)' );
ok( empty( $widths ), 'no fixed pixel width: the name sets its own width' );
$crit = (string) file_get_contents( $root . '/assets/css/critical.css' );
$wm   = preg_match( '/\.sn-wordmark\s*\{([^}]*)\}/s', $crit, $wb ) ? $wb[1] : '';
// The name keeps its font when a redesign changes the heading font: it reads a name of
// its own, and that name holds the font docs/BRAND.md gives the wordmark. A look's list
// of fonts takes the place of theme.json's list, so each list has to load the font file.
// A font that every computer has needs no file: then no list loads it and assets/fonts/ has none.
$first = static fn( $stack ) => trim( strtok( (string) $stack, ',' ), " '\"" );
$fonts = static fn( $file ) => json_decode( (string) file_get_contents( $file ), true )['settings']['typography']['fontFamilies'] ?? null;
$brand = $first( json_decode( (string) file_get_contents( $root . '/theme.json' ), true )['settings']['custom']['fontFamily']['brand'] ?? '' );
preg_match( '/^Wordmark: ([^,]+),/m', (string) file_get_contents( $root . '/docs/BRAND.md' ), $doc );
ok( str_contains( $wm, 'font-family: var(--wp--custom--font-family--brand)' ), 'the wordmark reads the brand font, not the heading font' );
$same  = '' !== $brand && $brand === ( $doc[1] ?? null );
ok( $same, "fontFamily.brand in theme.json is the wordmark's font in docs/BRAND.md ($brand)" . ( $same ? '' : '. That document says ' . ( $doc[1] ?? 'none' ) . ': change its line "Wordmark: ..." too, or keep the font of the name' ) );
$loads = array();
foreach ( array_filter( array_merge( array( $root . '/theme.json' ), glob( $root . '/styles/{,*/}*.json', GLOB_BRACE ) ), $fonts ) as $file ) {
	$loads[ basename( $file ) ] = array() !== array_filter( $fonts( $file ), static fn( $row ) => $brand === $first( $row['fontFamily'] ) && ! empty( $row['fontFace'] ) );
}
ok( array() !== $loads, 'the lists of fonts are read (' . implode( ', ', array_keys( $loads ) ) . ')' );
$needs = array_filter( $loads ) || glob( $root . '/assets/fonts/' . strtolower( str_replace( ' ', '-', $brand ) ) . '-*.woff*' );
if ( ! $needs ) { echo "NOTE: no list of fonts has a file for $brand, so the name in the header is in it only where the computer has it.\n"; }
foreach ( $needs ? $loads : array() as $file => $has ) {
	ok( $has, "$file loads the font of the name in the header" . ( $has ? " ($brand)" : ": give $brand a row in its fontFamilies, with the files in fontFace" ) );
}
$custom = json_decode( (string) file_get_contents( $root . '/theme.json' ), true )['settings']['custom'];
preg_match( '/^Wordmark: [^,]+, (\w+), one line/m', (string) file_get_contents( $root . '/docs/BRAND.md' ), $case );
ok( str_contains( $wm, 'text-transform: var(--wp--custom--text-case--brand);' ) && 1 === preg_match( '/white-space:\s*nowrap/', $wm ), 'the wordmark reads text-case.brand and stays on one line' );
$is = $custom['text-case']['brand'] ?? 'none';
ok( isset( $case[1] ) && $case[1] === $is, "text-case.brand is the letter case of the wordmark in docs/BRAND.md ($is)" . ( isset( $case[1] ) && $case[1] === $is ? '' : '. That document says ' . ( $case[1] ?? 'none' ) . ': change its line "Wordmark: ..." too' ) );
$size = $custom['fontSize']['brand'] ?? '';
ok( str_contains( $wm, 'font-size: var(--wp--custom--font-size--brand);' ), 'the wordmark reads fontSize.brand' );
$same = str_contains( (string) file_get_contents( $root . '/docs/BRAND.md' ), "size `$size`" );
ok( $same, "fontSize.brand is the size of the wordmark in docs/BRAND.md ($size)" . ( $same ? '' : '. Write this size in that document too' ) );
// The size on the narrowest and on the widest screen: a plain length is the same on both.
$fs    = array_map( static fn( $wide ) => hh_px( $size, $wide, array() ), array( 0, 100000 ) );
$right = null !== $fs[0] && $fs[0] >= 32 && $fs[1] <= 2.5 * $fs[0];
ok( $right, 'the size of the name is 32px or more, and its largest is at most 2.5 times its smallest (zoom, WCAG 1.4.4): ' . ( null === $fs[0] ? $size : "{$fs[0]}-{$fs[1]}px" ) . ( $right ? '' : '. Write one length, 2rem, or clamp(2rem, 10vw, 2.875rem)' ) );
ok( 1 === preg_match( '/color:\s*var\(--wp--preset--color--bone\)/', $wm ), 'the ink is the bone token (flipped by the dark layer)' );
ok( false === strpos( $crit, 'data-theme="dark"] .sn-wordmark' ), 'no second dark-mode rule for the wordmark: the token layer already does it' );

echo "\nGroup 4: the corner of a button\n";
$tj = json_decode( (string) file_get_contents( $root . '/theme.json' ), true );
ok( 'var(--wp--custom--radius--control)' === sn_css_var( $tj['styles']['elements']['button']['border']['radius'] ?? '' ), 'theme.json: a button reads the corner of a control' );

echo "\nGroup 5: at every width a page keeps enough room for the two bars\n";
// Both bars are fixed, so a page starts below the header and ends above the footer. The room is a
// name of settings.custom.room for each bar and width, in theme.json or in a look. The header is
// the one of parts/header.html with the padding and the box of the name of that width: its rows,
// also when a part of it takes a row of its own or a long name pushes the menu to a second one
// (tests/lib/header-height.php).
const NAME = 'Juan Lentino';
/** The rules of critical.css for a wide screen (base) and those of each max-width. */
function bm_contexts( $css ) {
	$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	$out = array( 'base' => (string) preg_replace( '/@media[^{]*\{(?:[^{}]*\{[^{}]*\})*[^{}]*\}/s', '', $css ) );
	preg_match_all( '/@media\s*\(max-width:\s*(\d+)px\)\s*(\{(?:[^{}]|(?2))*\})/', $css, $m, PREG_SET_ORDER );
	foreach ( $m as $one ) { $out[ $one[1] ] = ( $out[ $one[1] ] ?? '' ) . $one[2]; }
	return $out;
}
$ctx    = bm_contexts( $crit );
$footer = (string) file_get_contents( $root . '/parts/footer.html' );
$styles = array( 'gap' => $tj['styles']['spacing']['blockGap'] );
$names  = array( 'theme.json' => hh_names( $tj['settings'] ) + $styles );
foreach ( glob( $root . '/styles/*.json' ) as $file ) {
	$look = json_decode( (string) file_get_contents( $file ), true );
	$names[ basename( $file ) ] = hh_names( $tj['settings'], $look['settings'] ?? array() ) + array( 'gap' => $look['styles']['spacing']['blockGap'] ?? $styles['gap'] );
}
$clear = preg_match( '/\.sn-logo-link\s*\{[^}]*padding-block:\s*([0-9.]+)rem/s', $crit, $m ) ? 16 * (float) $m[1] : 0;
/** The header of a part on a screen, with what critical.css sets there, and the room for it: height, room, name of the room. */
$measure = static function ( $part, $name, $bp, $wide, array $names, $other = NARROW ) use ( $ctx, $clear ) {
	$read = static fn( $rule ) => preg_match( $rule, $ctx[ $bp ] ?? '', $m ) ? $m[1] : null;
	$room = $read( '/--sn-chrome-top:\s*var\(--wp--custom--room--([\w-]+)\);/' );
	$pad  = $read( '/\.sn-header[^{]*\{[^}]*padding-top:\s*([^;!]+)!important/s' );
	$css  = array( 'box' => (float) $read( '/\.sn-wordmark\s*\{[^}]*height:\s*(\d+)px/s' ), 'clear' => $clear, 'side' => 'base' === $bp ? null : hh_px( (string) $read( '/--sn-gutter:\s*([^;]+);/' ), $wide, $names ), 'pad' => null === $pad ? null : hh_px( trim( $pad ), $wide, $names ) );
	return array( $css['box'] ? hh_height( $part, $name, $wide, $names, $css, $other ) : INF, hh_px( $names[ "--wp--custom--room--$room" ] ?? '', $wide, $names ), 'room.' . lcfirst( str_replace( ' ', '', ucwords( str_replace( '-', ' ', (string) $room ) ) ) ) );
};
/** The narrowest screens of each breakpoint, where the header has the least width: from 900px the menu stands in the row, from 375px the language switch does. */
const SCREENS = array( array( 'base', 900 ), array( 'base', 782 ), array( '781', 481 ), array( '480', 375 ), array( '480', 320 ) );
/** What a room that is no such length is told. */
const UNREAD = '%s: this test cannot read %s. Write it in px, rem or vw, alone or in calc(), clamp(), min() or max()';
foreach ( $names as $file => $look ) {
	foreach ( SCREENS as list( $bp, $wide ) ) {
		list( $high, $room, $which ) = $measure( $header, NAME, $bp, $wide, $look );
		if ( null === $room ) { ok( false, sprintf( UNREAD, "$file at {$wide}px", $which ) ); continue; }
		ok( $room >= $high, sprintf( '%s at %dpx: %s is %.0fpx for a header of %.0fpx', $file, $wide, $which, $room, $high ) . ( $room >= $high ? '' : sprintf( '. The header covers the top of the page: raise %s to %dpx or more, or make the header lower', $which, ceil( $high ) ) ) );
		list( $most ) = $measure( $header, NAME, $bp, $wide, $look, WIDE );
		if ( $most > $room && $high <= $room ) { printf( "NOTE: %s at %dpx: with wide letters the header is %.0fpx high and %s too low. This test does not know how wide the letters of %s are: look at the page.\n", $file, $wide, $most, $which, implode( ' and ', hh_unknown( $look ) ) ); }
	}
	$room = hh_px( $look['--wp--custom--room--footer-desktop'] ?? '', 1280, $look );
	if ( null === $room ) { ok( false, sprintf( UNREAD, $file, 'room.footerDesktop' ) ); continue; }
	$high = 44 + 2 * (float) hh_px( preg_match( '/"padding":\{"top":"(var:[^"]+)"/', $footer, $m ) ? sn_css_var( $m[1] ) : '', 1280, $look );
	ok( $room >= $high, sprintf( '%s: room.footerDesktop is %.0fpx for a footer of %.0fpx in one row', $file, $room, $high ) . ( $room >= $high ? '' : '. The footer covers the end of the page: raise room.footerDesktop' ) );
}
// Planted headers. Part and values are written here, so a new look does not change them. The heights are those a browser gives, the last two are added up.
$row    = '"layout":{"type":"flex","flexWrap":"wrap"}';
$own    = '"layout":{"selfStretch":"fixed","flexSize":"clamp(0px, (100vw - 899px) * 9999, 100%)"},';
$plant  = static fn( $row, $own = '' ) => '<!-- wp:group {"style":{"spacing":{"padding":{"top":"1rem","left":"2.25rem"}}},' . $row . '} --><!-- wp:group {} --><!-- wp:navigation {"style":{' . $own . '"spacing":{"blockGap":"1rem"}}} -->'
	. implode( '', array_map( static fn( $word ) => '<!-- wp:navigation-link {"label":"' . $word . '"} /-->', array( 'Home', 'About', 'Resume', 'Music', 'Services', 'Notes', 'Contact' ) ) );
$base   = array(
	'custom'     => array( 'fontFamily' => array( 'brand' => "'Bebas Neue', Impact" ), 'fontSize' => array( 'brand' => 'clamp(2rem, 10vw, 2.875rem)' ), 'letterSpacing' => array( 'brand' => '0.04em', 'wide' => '0.15em', 'labelWide' => '0.4em' ), 'room' => array( 'headerDesktop' => 'calc(118px + 2 * (var(--wp--preset--spacing--40) - 1rem))', 'headerTablet' => '80px', 'headerPhone' => '78px' ) ),
	'spacing'    => array( 'spacingSizes' => array( array( 'slug' => '40', 'size' => '1rem' ) ) ),
	'typography' => array( 'fluid' => array( 'minViewportWidth' => '320px', 'maxViewportWidth' => '1400px' ), 'fontSizes' => array( array( 'slug' => 'nav', 'size' => '1.125rem' ) ), 'fontFamilies' => array( array( 'slug' => 'heading', 'fontFamily' => "'Bebas Neue', Impact" ) ) ),
);
$nav    = static fn( $size ) => array( 'fontSizes' => array( array( 'slug' => 'nav', 'size' => $size ) ) );
$spaced = '"typography":{"letterSpacing":"var(--wp--custom--letter-spacing--label-wide)"},';
$other  = array( 'fontFamilies' => array( array( 'slug' => 'heading', 'fontFamily' => 'Beiruti, sans-serif' ) ) ); // Narrow, and not in LETTER.
foreach ( array(
	'one row'                         => array( $plant( $row ), NAME, 'base', 900, 104, 118 ),
	'a menu on a row of its own'      => array( $plant( $row, $own ), NAME, 'base', 900, 142, 118 ),
	'the same header under 900px'     => array( $plant( $row, $own ), NAME, 'base', 782, 104, 118 ),
	'a longer name'                   => array( $plant( $row ), 'Juan Lentino Studio', 'base', 900, 142, 118 ),
	'a longer name on a tablet'       => array( $plant( $row ), 'Juan Lentino Studio', '781', 481, 125, 80 ),
	'a longer name on a phone'        => array( $plant( $row ), 'Juan Lentino Studio', '480', 375, 123, 78 ),
	'larger words in the menu'        => array( $plant( $row ), NAME, 'base', 900, 104, 118, $nav( '1.45rem' ) ),
	'another font'                    => array( $plant( $row ), NAME, 'base', 900, 104, 118, $other ),
	'another font, too large'         => array( $plant( $row ), NAME, 'base', 900, 154, 118, $other + $nav( '1.75rem' ) ),
	'a menu with a wider name for its spacing' => array( $plant( $row, $spaced ), NAME, 'base', 900, 142, 118 ),
	'parts that stand below each other' => array( $plant( '"layout":{"type":"default"}' ), NAME, 'base', 782, 208, 118 ),
) as $what => $case ) {
	list( $part, $name, $bp, $screen, $real, $room ) = $case;
	list( $high, $now, $which ) = $measure( $part, $name, $bp, $screen, array( 'gap' => '0.67rem' ) + hh_names( $base, array( 'typography' => $case[6] ?? array() ) ) );
	ok( abs( $high - $real ) <= 3 && $room === (int) $now, sprintf( 'planted, %s: %.0fpx, %s than %s', $what, $high, $high > $now ? 'more' : 'less', $which ) );
}
list( $most, $now ) = $measure( $plant( $row ), NAME, 'base', 900, array( 'gap' => '0.67rem' ) + hh_names( $base, array( 'typography' => $other ) ), WIDE );
ok( $most > $now && array( 'Beiruti' ) === hh_unknown( hh_names( $base, array( 'typography' => $other ) ) ), 'planted, another font: with wide letters it takes a second row, so the test prints a note with its name' );
ok( array( 144.0, 144.0, 144.0, null, null, null ) === array_map( static fn( $v ) => hh_px( $v, 900, array() ), array( '144px', '9rem', 'max(16vw, 8rem)', '9em', '18vh', '20%' ) ), 'planted: a room in px, rem or vw is read, one in em, vh or % is not' );
$css = (string) file_get_contents( $root . '/assets/css/base.css' );
ok( 1 === preg_match( '/scroll-padding-top:\s*calc\(var\(--sn-chrome-top\)\s*\+\s*16px\)/', $css ), 'scroll-padding-top stays 16px past the body offset (it reads the variable)' );

echo "\nGroup 6: the brand appears once, top-left\n";
// Owner, 2026-09-22: the brand top-left already signs the page, and a second
// version of it bottom-left (13.6.0's stamp + wordmark + descriptor lockup) read
// as repetition, not as a signature. The footer carries no brand mark; its
// left edge belongs to the social links again, as it did before 13.6.0.
ok( ! str_contains( $footer, 'footer-signature' ) && ! str_contains( $footer, 'jl-mark' ) && ! str_contains( $footer, 'jl-stamp' ), 'the footer part carries no brand mark, stamp or signature block' );
$first_block = preg_match( '/<div class="wp-block-group sn-footer[^>]*>\s*(?:<!--(?! wp:).*?-->\s*)*<!-- wp:([a-z0-9\/-]+)/s', $footer, $fb ) ? $fb[1] : '';
ok( 'social-links' === $first_block, "the social links are the footer's first block, so they sit at its left edge (got: {$first_block})" );
ok( ! is_dir( $root . '/blocks/footer-signature' ), 'the signature block is deleted, not just unplaced (a registered, unused block still shows in the inserter)' );
$mark_count = substr_count( (string) file_get_contents( $root . '/parts/header.html' ), 'wp:site-title' );
ok( 1 === $mark_count, "the header places the wordmark exactly once (got {$mark_count})" );
ok( ! str_contains( $footer, 'sn-wordmark' ), 'the footer carries no wordmark' );
// The wordmark is ~160px wider than the monogram. Core shows the full nav from
// 600px; beside it the header wrapped to two rows from 601 to 780. The
// hamburger runs to the theme's own 781px breakpoint instead; to 899px since
// 2026-10-16, when the EN | ES switch wrapped the header again from 782 to 899.
ok( 1 === preg_match( '/@media\s*\(min-width:\s*600px\)\s*and\s*\(max-width:\s*899px\)\s*\{\s*\.sn-header \.wp-block-navigation__responsive-container-open[^{]*\{\s*display:\s*flex;\s*\}\s*\.sn-header \.wp-block-navigation__responsive-container:not\(\.hidden-by-default\):not\(\.is-menu-open\)\s*\{\s*display:\s*none;/s', $crit ), 'critical.css shows the hamburger and hides the inline nav from 600 to 899px, so the header stays one row beside the wordmark and EN | ES' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
