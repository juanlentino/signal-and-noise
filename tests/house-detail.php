<?php
require_once __DIR__ . '/lib/components-source.php'; // the component layer, joined (2026-10-31 split)
/**
 * Standalone test: the second round of design details (2026-10-17), built after
 * the owner approved the rendered mockups.
 *
 *   1. House glyphs: arrows and the numero sign come from small generated
 *      fonts (tools/build-house-glyphs.py) declared as extra faces, with a
 *      unicode-range, of a font that lacks them (today DM Mono and Bebas).
 *   2. Section numerals on notes with three or more sections, and in the TOC.
 *   3. Prose list markers: rust 01. and en rules for plain lists in notes.
 *   5. Print running head and folio, plus orphans and widows.
 *   6. A blood caret in the site's text fields; the contact message box grows
 *      with its text and never starts shorter than it does today.
 *
 * Run: php tests/house-detail.php
 */

if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
define( 'ABSPATH', '/' );
define( 'SN_PRINT_HEAD_TEST', true );

$root = dirname( __DIR__ );
$css  = static function ( $f ) use ( $root ) {
	// components.css is the component layer's joined parts since 2026-10-31.
	$src = 'components.css' === $f ? snt_components_source() : (string) file_get_contents( $root . '/assets/css/' . $f );
	return (string) preg_replace( '#/\*.*?\*/#s', '', $src );
};

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { ++$pass; echo "PASS: $m\n"; } else { ++$fail; echo "FAIL: $m\n"; } }

/**
 * Code points a WOFF (zlib) font maps to a real glyph, read from its cmap.
 *
 * @param string $file
 * @return int[]
 */
function woff_cmap( $file ) {
	$b = (string) @file_get_contents( $file );
	if ( strlen( $b ) < 44 || 'wOFF' !== substr( $b, 0, 4 ) ) {
		return array();
	}
	$n    = unpack( 'n', substr( $b, 12, 2 ) )[1];
	$cmap = null;
	for ( $i = 0; $i < $n; $i++ ) {
		$e = unpack( 'a4tag/Noff/Ncomp/Norig', substr( $b, 44 + 20 * $i, 16 ) );
		if ( 'cmap' === $e['tag'] ) {
			$raw  = substr( $b, $e['off'], $e['comp'] );
			$cmap = $e['comp'] < $e['orig'] ? gzuncompress( $raw ) : $raw;
		}
	}
	if ( ! is_string( $cmap ) ) {
		return array();
	}
	$cps = array();
	$nt  = unpack( 'n', substr( $cmap, 2, 2 ) )[1];
	for ( $i = 0; $i < $nt; $i++ ) {
		$r   = unpack( 'nplat/nenc/Noff', substr( $cmap, 4 + 8 * $i, 8 ) );
		$sub = substr( $cmap, $r['off'] );
		if ( 4 !== unpack( 'n', substr( $sub, 0, 2 ) )[1] ) {
			continue;
		}
		$seg = unpack( 'n', substr( $sub, 6, 2 ) )[1] / 2;
		for ( $s = 0; $s < $seg; $s++ ) {
			$end   = unpack( 'n', substr( $sub, 14 + 2 * $s, 2 ) )[1];
			$start = unpack( 'n', substr( $sub, 16 + 2 * $seg + 2 * $s, 2 ) )[1];
			$delta = unpack( 'n', substr( $sub, 16 + 4 * $seg + 2 * $s, 2 ) )[1];
			$rng   = unpack( 'n', substr( $sub, 16 + 6 * $seg + 2 * $s, 2 ) )[1];
			for ( $cp = $start; $cp <= $end && 0xFFFF !== $cp; $cp++ ) {
				if ( 0 === $rng ) {
					$gid = ( $cp + $delta ) & 0xFFFF;
				} else {
					// glyphIdArray entry: idRangeOffset is relative to its own slot.
					$at  = 16 + 6 * $seg + 2 * $s + $rng + 2 * ( $cp - $start );
					$gid = unpack( 'n', substr( $sub, $at, 2 ) )[1];
					$gid = $gid ? ( $gid + $delta ) & 0xFFFF : 0;
				}
				if ( 0 !== $gid ) {
					$cps[] = $cp;
				}
			}
		}
	}
	return array_values( array_unique( $cps ) );
}

echo "Group 1: house glyphs\n";
// A glyph file belongs to a font that has no arrows or no numero sign. A font with its own needs none.
$faces = array();
foreach ( array_merge( array( "$root/theme.json" ), glob( "$root/styles/*.json" ) ) as $file ) {
	foreach ( json_decode( (string) file_get_contents( $file ), true )['settings']['typography']['fontFamilies'] ?? array() as $fam ) {
		foreach ( $fam['fontFace'] ?? array() as $i => $f ) {
			$faces[] = array( 'family' => basename( $file ) . ' ' . $fam['slug'], 'i' => $i, 'file' => basename( (string) ( (array) $f['src'] )[0] ) ) + $f;
		}
	}
}
$is_glyphs = static fn( $f ) => str_starts_with( $f['file'], 'sn-glyphs-' );
if ( ! array_filter( $faces, $is_glyphs ) ) { echo "NOTE: no list of fonts names a glyph file (sn-glyphs-), so nothing is checked about them. Arrows and the numero sign come from the fonts themselves: look at them on a page.\n"; }
foreach ( array_filter( $faces, $is_glyphs ) as $f ) {
	$name  = "{$f['family']}: {$f['file']}";
	$range = array();
	preg_match_all( '/U\+([0-9A-F]+)(?:-([0-9A-F]+))?/i', $f['unicodeRange'] ?? '', $m, PREG_SET_ORDER );
	foreach ( $m as $r ) { $range = array_merge( $range, range( hexdec( $r[1] ), hexdec( $r[2] ?? $r[1] ) ) ); }
	$got = woff_cmap( "$root/assets/fonts/{$f['file']}" );
	sort( $range ); sort( $got );
	ok( $range && $range === $got, "$name has a unicodeRange, and it lists the glyphs of the file (" . count( $got ) . ')' );
	ok( array() === array_diff( $got, range( 0x2190, 0x2193 ), range( 0x2196, 0x2199 ), array( 0x2116 ) ), "$name has arrows and the numero sign only, so it can never stand in for a letter" );
	$main = array_filter( $faces, static fn( $g ) => $g['family'] === $f['family'] && ! $is_glyphs( $g ) && ( $g['fontWeight'] ?? '' ) === ( $f['fontWeight'] ?? '' ) );
	ok( array() !== $main && max( array_column( $main, 'i' ) ) < $f['i'], "$name has the weight of a main face of its row and is declared after it (the last declared face is checked first)" );
}
ok( 2 === substr_count( (string) file_get_contents( "$root/blocks/pillar-essays/render.php" ), 'aria-hidden="true">&#8470; ' ), 'the numero sign stays in the markup: the font draws it, nothing inside a signed region changes' );
// The generator lists the fonts it draws for: such a font, as heading or body, brings its glyph file along.
$drawn = preg_match_all( "/\('([\w-]+\.woff2)', '(sn-glyphs-[\w-]+\.woff)'/", (string) file_get_contents( "$root/tools/build-house-glyphs.py" ), $m ) ? array_combine( $m[1], $m[2] ) : array();
ok( array() !== $drawn, 'the generator is in the repo, so the fonts can be rebuilt (' . count( $drawn ) . ')' );
foreach ( $faces as $f ) {
	if ( ! isset( $drawn[ $f['file'] ] ) || ! preg_match( '/ (heading|body)$/', $f['family'] ) ) { continue; }
	ok( (bool) array_filter( $faces, static fn( $g ) => $g['family'] === $f['family'] && $g['file'] === $drawn[ $f['file'] ] ), "{$f['family']}: {$f['file']} lacks arrows, so {$drawn[ $f['file'] ]} is in the same row" );
}

echo "\nGroup 2: section numerals\n";
$article = $css( 'article.css' );
ok( 1 === preg_match( '/\.wp-block-post-content:has\(> h2\.wp-block-heading:nth-of-type\(3\)\)\s*>\s*h2\.wp-block-heading:not\(#references\)::before\s*\{[^}]*counter-increment:\s*sn-sec[^}]*content:\s*counter\(sn-sec,\s*decimal-leading-zero\)\s*\/\s*""/s', $article ), 'notes with three or more sections number them 01, 02 (alt text "" so a screen reader does not read the number); References is not numbered' );
ok( 1 === preg_match( '/h2\.wp-block-heading:not\(#references\)::before\s*\{[^}]*color:\s*var\(--wp--preset--color--rust\)/s', $article ), 'in rust, never blood' );
ok( 1 === preg_match( '/body\.single-post:has\(\.wp-block-post-content > h2\.wp-block-heading:nth-of-type\(3\)\)\s*\.sn-article-toc__list > li:not\(:has\(> a\[href="#references"\]\)\)::before\s*\{[^}]*content:\s*counter\(sn-toc,\s*decimal-leading-zero\)\s*\/\s*""/s', $article ), 'the TOC carries the same numbers under the same gate' );
// A wrapped TOC entry hangs under its text, not under the numeral (375px,
// 2026-10-19): the li pads by the slot and pulls its first line back by it.
ok( 1 === preg_match( '/nth-of-type\(3\)\)\s*\.sn-article-toc__list > li\s*\{[^}]*padding-left:\s*calc\((max\(11px \* [^;]*, 11px\)) \* 2\.6\);\s*text-indent:\s*calc\(\1 \* -2\.6\);/s', $article ), 'a wrapped TOC entry hangs under its text: the li pads by the 2.6em slot and outdents its first line by the same' );
ok( 1 === preg_match( '/\.sn-article-toc__list > li::before\s*\{[^}]*width:\s*2\.6em[^}]*font-size:\s*max\(calc\(11px \* [^;]*\), 11px\);[^}]*text-indent:\s*0/s', $article ), 'the slot is 2.6em of the same size, 11px times the number for small text, and does not inherit the outdent' );

echo "\nGroup 3: prose list markers\n";
ok( 1 === preg_match( '/\.wp-block-post-content > ol\.wp-block-list:not\(\[class\*="is-style-"\]\)\s*\{[^}]*list-style-type:\s*decimal-leading-zero/s', $article ), 'plain ordered lists count 01.' );
ok( 1 === preg_match( '/\.wp-block-post-content > ul\.wp-block-list:not\(\[class\*="is-style-"\]\)\s*\{[^}]*list-style-type:\s*"\\\\2013/s', $article ), 'plain bullets become an en rule' );
ok( 1 === preg_match( '/:is\(ol, ul\)\.wp-block-list:not\(\[class\*="is-style-"\]\) > li::marker\s*\{[^}]*color:\s*var\(--wp--preset--color--rust\)/s', $article ), 'markers in rust; styled lists (references, checklist) keep their own' );

echo "\nGroup 5: print running head\n";
$print = $css( 'print.css' );
ok( 1 === preg_match( '/@page\s*\{[^@]*@top-left\s*\{[^}]*content:\s*var\(--sn-print-title,\s*""\)/s', $print ), 'the note title runs in the top-left margin' );
ok( 1 === preg_match( '/@bottom-right\s*\{[^}]*content:\s*counter\(page,\s*decimal-leading-zero\)\s*" \/ "\s*counter\(pages,\s*decimal-leading-zero\)/s', $print ), 'and 01 / 05 in the bottom-right' );
ok( 1 === preg_match( '/orphans:\s*3;\s*widows:\s*3/', $print ), 'no single stranded lines at a page break' );

$GLOBALS['__inline'] = array();
function add_action( $h, $c, $p = 10 ) { $GLOBALS['__actions'][ $h ][] = $c; }
function wp_style_is( $h, $s ) { return 'sn-print' === $h; }
function wp_add_inline_style( $h, $css ) { $GLOBALS['__inline'][ $h ] = $css; }
function is_singular( $t = '' ) { return true; }
function get_queried_object_id() { return 7; }
function get_the_title( $id ) { return $GLOBALS['__title']; }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
require "$root/inc/print-running-head.php";
$GLOBALS['__title'] = 'Who&#8217;s signing? </style><script>alert(1)</script> "x" \\';
sn_print_running_head();
$inline = $GLOBALS['__inline']['sn-print'] ?? '';
ok( 0 === strpos( $inline, ':root{--sn-print-title:"' ), 'the title rides the print sheet as a custom property' );
ok( false === strpos( $inline, '<' ) && false === strpos( $inline, '\\\\ ' ) && 2 === substr_count( $inline, '"' ), 'every character outside a plain set is hex-escaped: no tag, quote or backslash can close the string or the style element' );
ok( false !== strpos( $inline, '\\002019' ), 'entities are decoded first, then escaped (the right single quote is \\002019)' );
ok( in_array( 'sn_print_running_head', $GLOBALS['__actions']['wp_enqueue_scripts'] ?? array(), true ), 'wired after the print sheet is enqueued' );

echo "\nGroup 6: red caret\n";
ok( 1 === preg_match( '/\.sn-notes-search input\[type="search"\]\s*\{[^}]*caret-color:\s*var\(--wp--preset--color--blood\)/s', $css( 'notes.css' ) ), '/notes search' );
ok( 1 === preg_match( '/\.sn-cmdk-input\s*\{[^}]*caret-color:\s*var\(--wp--custom--color--accent-fill, var\(--wp--preset--color--blood\)\)/s', $css( 'command-palette.css' ) ), 'the command palette, in the fill of the accent, which is seen on the panel' );
$comp = $css( 'components.css' );
ok( 1 === preg_match( '/\.atf-form \.atf-input\s*\{[^}]*caret-color:\s*var\(--wp--preset--color--blood\)/s', $comp ), 'the contact form fields' );
ok( 1 === preg_match( '/@supports\s*\(field-sizing:\s*content\)\s*\{\s*\.atf-form \.atf-textarea\s*\{[^}]*field-sizing:\s*content;[^}]*min-height:\s*calc\(5lh/s', $comp ), 'the message box grows with its text, from today\'s five-line height (rows stops counting under field-sizing)' );

echo "\nGroup 7: quiet fold\n";
$notes = $css( 'notes.css' );
ok( 1 === preg_match( '/\.sn-notes-month::details-content\s*\{[^}]*opacity:\s*0;[^}]*transition:\s*opacity 0\.12s linear,\s*content-visibility 0\.12s allow-discrete/s', $notes ), 'a collapsed month fades its rows in over 120ms, opacity only' );
ok( 1 === preg_match( '/\.sn-notes-month\[open\]::details-content\s*\{[^}]*opacity:\s*1/s', $notes ), '...to full opacity when open' );
ok( false === strpos( $notes, 'sn-note-counter' ), 'the orphaned sn-note-counter reset is gone: catalog numbers come from PHP, from the real published order' );

echo "\nGroup 8: fixes from the 2026-10-17 live sweep\n";
$article = $css( 'article.css' );
ok( 0 === preg_match( '/(^|\})\s*\.wp-block-post-content:has\(> h2\.wp-block-heading:nth-of-type\(3\)\)/', $article ), 'section numerals are never unscoped: /provenance (a page with four h2s and no TOC) showed 01 to 04' );
ok( 9 === preg_match_all( '/body\.single-post \.wp-block-post-content:has\(> h2\.wp-block-heading:nth-of-type\(3\)\)/', $article ), 'notes only: the counter reset, the numbers, and the arrival bar moved to ::after on a numbered heading' );
ok( 4 === preg_match_all( '/body\.single-post:has\(\.wp-block-post-content > h2\.wp-block-heading:nth-of-type\(3\)\) \.sn-article-toc__list/', $article ), '...and the TOC (its reset, its hanging indent, its slots, its numbers) under the same gate' );
ok( 1 === preg_match( '/\.sn-article-toc__list > li::before\s*\{[^}]*content:\s*""\s*\/\s*"";[^}]*display:\s*inline-block;[^}]*width:\s*2\.6em/s', $article ), 'every TOC entry gets the same numeral slot, References an empty one, so all entries align (References sat 25px left)' );
ok( 1 === preg_match( '/\.wp-block-button:has\(> \.wp-block-button__link:focus-visible\)::before\s*\{[^}]*inset:\s*-9px/s', $css( 'base.css' ) ), 'crop marks sit 9px out: clear of the 2px outline and its 3px offset, off a neighbour 11px away' );
$print = $css( 'print.css' );
ok( 1 === preg_match( '/@page resume\s*\{\s*@top-left\s*\{\s*content:\s*none;?\s*\}\s*@top-right\s*\{\s*content:\s*none;?\s*\}\s*@bottom-right\s*\{\s*content:\s*none;?\s*\}\s*\}/s', $print ), 'the resume prints without the running head and folio (it printed RESUME / juanlentino.com / 01 / 03)' );
ok( 1 === preg_match( '/\.atf-form \.atf-textarea\s*\{[^}]*field-sizing:\s*content;[^}]*max-block-size:\s*70svh/s', $css( 'components.css' ) ), 'the contact box stops growing at 70% of the screen and scrolls inside (40 lines made it 1414px tall)' );

echo "\nGroup 9: details for the pages that were bare (2026-10-17)\n";
$comp = $css( 'components.css' );
ok( 1 === preg_match( '/\.sn-signal-path li\[aria-current\]::before\s*\{[^}]*background:\s*var\(--wp--preset--color--blood\)/s', $comp ), 'signal path: the current essay is lit in blood' );
ok( 1 === preg_match( '/body:has\(\.sn-provenance-section\)\s*\{\s*overflow-x:\s*clip;/', $comp ), 'margin cue: body clips on the essays, so sticky works (a hidden body is a dead scroll container)' );
ok( 1 === preg_match( '/@media \(min-width:\s*1200px\)\s*\{[^@]*\.sn-provenance-section > \.sn-provenance-section-eyebrow[^{]*\{[^}]*position:\s*sticky/s', $comp ), 'margin cue: the section label holds in the gutter at 1200px and wider only' );
ok( 1 === preg_match( '/iframe\[src\^="https:\/\/calendar\.google\.com\/"\]\s*\{[^}]*linear-gradient\(90deg, var\(--wp--preset--color--void\)/s', $comp ) && false !== strpos( $comp, 'CONNECTING %C2%B7 CALENDAR.GOOGLE.COM' ), 'call: a static test strip from the palette tokens, naming the real host' );
$notes = $css( 'notes.css' );
ok( 1 === preg_match( '/\.sn-notes-row-excerpt mark\s*\{[^}]*background:\s*none;[^}]*text-decoration:\s*underline 2px var\(--wp--preset--color--blood\)/s', $notes ), 'search: the matched term is underlined in blood (it was not highlighted at all)' );
ok( 1 === preg_match( '/\.sn-notes-row-lane i\s*\{[^}]*left:\s*var\(--x\)/s', $notes ), 'search: ticks sit at their real positions' );
$layout = $css( 'layout.css' );
ok( 1 === preg_match( '/\.sn-footer a\[data-hint\]:focus-visible::after\s*\{[^}]*content:\s*attr\(data-hint\)/s', $layout ), 'footer icons name themselves on keyboard focus' );
ok( 1 === preg_match( '/@media \(hover:\s*hover\)\s*\{\s*\.sn-footer a\[data-hint\]:hover::after/s', $layout ), '...and on hover only where the pointer hovers' );
ok( 1 === preg_match( '/\.sn-footer a\[data-hint\]::after\s*\{([^}]*)\}/', $layout, $hint ) && ! str_contains( $hint[1], 'content:' ), '...and never at rest: the box is declared without content' );
ok( 1 === preg_match( '/\.sn-resume-lane i\s*\{[^}]*left:\s*var\(--s\);[^}]*width:\s*var\(--w\)/s', $css( 'resume.css' ) ), 'résumé: each lane is placed on the shared axis' );

echo "\nGroup 10: the essay breakout grid holds every section label in one gutter lane\n";
// The first margin cue narrowed the prose to 584px to make room for its label,
// and left a loose section (label and heading straight in the content, as
// Section 6 of /provenance/over-detection is) at the column edge. The post
// content is now the grid: a margin lane, the reading column, a right lane.
// The column gives up the width of the margin lane, and the right lane gives way, so
// neither a wide content width nor large text moves the text or a figure off the screen.
$comp2 = $css( 'components.css' );
ok( false === strpos( $comp2, 'body:not(:has(.wp-block-post-content > p.has-blood-color' ), 'the stand-down guard is gone: a loose section joins the lane instead' );
ok( 1 === preg_match( '/main:has\(> \.wp-block-post-content > \.sn-provenance-section\)\s*\{[^}]*grid-template-columns:[^;]*\[margin-start\] ([\d.]+)rem ([\d.]+)rem \[content-start\] min\(var\(--wp--style--global--content-size\), 100% - ([\d.]+)rem\) \[content-end\] minmax\(0, [\d.]+rem\) minmax\(0, [\d.]+rem\) \[margin-end\]/', $comp2, $lane ) && $lane[1] + $lane[2] == $lane[3], 'the essay main is a named-line grid: the reading column leaves room for the margin lane, and the right lane gives way' );
ok( 1 === preg_match( '/\.wp-block-post-content > \.sn-provenance-section\s*\{[^}]*grid-template-columns: subgrid;/', $comp2 ), 'a section takes the lanes of that grid' );
ok( 1 === preg_match( '/main:has\(> \.wp-block-post-content > \.sn-provenance-section\)\s*\{[^}]*overflow-wrap: break-word;/', $comp2 ), 'a heading word wider than the screen breaks instead of leaving it' );
ok( 1 === preg_match( '/\.sn-essay-tracklist a\s*\{[^}]*grid-template-columns: 2\.4rem minmax\(0, 1fr\) auto;/', $comp2 ), 'a long word in the tracklist does not push the length off the screen' );
ok( false !== strpos( $comp2, '> .wp-block-post-content { display: contents; }' ), 'the signed element is unboxed, not rewritten, so the tracklist can join its grid' );
ok( false !== strpos( $comp2, '> .sn-essay-tracklist { order: 1; }' ) && false !== strpos( $comp2, '> .sn-provenance-hero ~ * { order: 2; }' ), 'the tracklist shows between the title and Section 1 (owner, 2026-10-17)' );
ok( false !== strpos( $comp2, 'reading-flow: grid-order' ), 'tab order follows what is seen where the browser supports it' );
ok( false !== strpos( $comp2, 'main:has(> .wp-block-post-content > .sn-provenance-section) .wp-block-post-content :is(h2, h3, h4)[id]:target::before { content: none; }' ), 'no arrival rule beside an essay heading: it marked only the loose Section 6 and sat on the margin lane (owner, 2026-10-17); essays only, tests/resume-one.php pins the scope' );
ok( 1 === preg_match( '/\.wp-block-post-content > p\.has-blood-color:has\(\+ h2\.wp-block-heading\)[^{]*\{[^}]*position: sticky/', $comp2 ), 'a loose section label pins in the lane like a wrapped one' );
ok( 1 === preg_match( '/\.wp-block-post-content > hr\s*\{[^}]*grid-column: margin-start/', $comp2 ), 'a rule spans the lane, so the last loose label stops where its section ends' );
ok( false !== strpos( $comp2, 'container-type: scroll-state' ) && false !== strpos( $comp2, '@container scroll-state(stuck: top)' ), 'signal lock: a pinned label lights only while it is pinned' );
ok( 1 === preg_match( '/@container scroll-state\(stuck: top\)\s*\{[^@]*::before\s*\{[^}]*border:/', $comp2 ), 'the tally is a border, so forced colors keep it' );
ok( 1 === preg_match( '/\.sn-provenance-diagram-wrap\s*\{[^}]*grid-column: 3 \/ 6/', $comp2 ) && false !== strpos( $comp2, '.sn-provenance-diagram-wrap::before' ), 'the figure breaks out into the right lane inside crop marks' );
ok( 1 === preg_match( '/\.sn-essay-tracklist ol\s*\{[^}]*scroll-target-group: auto/', $comp2 ) && false !== strpos( $comp2, ':target-current' ), 'the tracklist lights the section on screen, with no script' );
ok( false !== strpos( $comp2, '.sn-essay-tracklist ~ .wp-block-post-content > .sn-provenance-toc { display: none; }' ), 'the tracklist stands in for an essay\'s own Jump to line, so the contents never show twice' );
ok( false !== strpos( $comp2, '.sn-essay-runout' ), 'the runout etching is styled' );
ok( 1 === preg_match( '/@media \(max-width: 15em\)\s*\{\s*\.sn-essay-runout\s*\{\s*flex-wrap: wrap;/', $comp2 ), 'on a phone with large text the runout wraps, so its verify link stays on the screen' );

echo "\n$pass passed, $fail failed\n";
exit( $fail > 0 ? 1 : 0 );
