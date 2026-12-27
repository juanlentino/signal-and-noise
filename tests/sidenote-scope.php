<?php
/**
 * The sidenote must work on every template that renders prose, not only notes.
 *
 * Until v12.20.4 BOTH sidenote rules — the >=1280px float and the narrower
 * inline fallback — were scoped to `.single-post`. A sidenote inserted on a
 * PAGE therefore rendered with NO styling whatsoever: no float, no margin
 * escape, no hairline, no mono face. Not a degraded sidenote; an invisible
 * one, indistinguishable from the paragraph it annotates. Nothing anywhere
 * pinned either rule, so nothing said so.
 *
 * The scope is now `.wp-block-post-content`, which is what the device actually
 * requires — a constrained prose column with room beside it — and is the same
 * scope the pull-quote already used, which is exactly why THAT block worked
 * everywhere and this one did not.
 *
 * #391: the two rules live in blocks/sidenote/style.css, declared by the
 * block's manifest, not in article.css. The scope pins below read the block
 * sheet; the second half of this file pins the move itself: the combined
 * sheet's sources carry no sidenote rule, and the block sheet minifies to the
 * exact bytes article.css put in the combined sheet before the move.
 *
 * Run: php tests/sidenote-scope.php
 *
 * @since theme v12.20.4
 */

if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', '/' ); }

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

$sheet = __DIR__ . '/../blocks/sidenote/style.css';
ok( is_file( $sheet ), 'blocks/sidenote/style.css exists (the block ships its own rules, #391)' );
$raw = (string) file_get_contents( $sheet );
// COMMENT-STRIPPED: the block comment above these rules EXPLAINS the old
// `.single-post` scope and therefore contains it. A raw scan reports the bug as
// still present in the fixed file — three instances of that shape on
// 2026-09-09 alone.
$css = (string) preg_replace( '#/\*.*?\*/#s', '', $raw );
ok( $css !== $raw, 'VACUITY: the block sheet carries comments, so stripping them is doing work' );

// Every rule that styles a sidenote.
preg_match_all( '/([^{}]*\.sn-sidenote[^{}]*)\{([^}]*)\}/s', $css, $m, PREG_SET_ORDER );
ok( count( $m ) >= 2, 'both sidenote rules were located (float + narrow fallback), found ' . count( $m ) );

$selectors = array_map( static fn( $r ) => trim( preg_replace( '/\s+/', ' ', $r[1] ) ), $m );

// THE PROPERTY. Not "the selector reads X" — that would re-break the moment
// someone picks a different correct scope. What must hold is that NO sidenote
// rule is confined to a single post type.
foreach ( $selectors as $sel ) {
	ok( false === strpos( $sel, 'single-post' ), "no sidenote rule is confined to .single-post — got: $sel" );
}

// And that each one is reachable from a prose column, so widening did not
// simply delete the scope and leak the float into headers, footers or widgets.
foreach ( $selectors as $sel ) {
	ok(
		false !== strpos( $sel, 'wp-block-post-content' ) || false !== strpos( $sel, 'entry-content' ),
		"and each is scoped to the prose column rather than unscoped — got: $sel"
	);
}

// BOTH breakpoints. The narrow rule is the one that would silently strand a
// sidenote as bare body text on a phone, which is the harder failure to see.
$has_float    = (bool) preg_match( '/@media\s*\(\s*min-width:\s*1280px\s*\)\s*\{[^}]*\.sn-sidenote[^}]*float:\s*right/s', $css );
$has_fallback = (bool) preg_match( '/@media\s*\(\s*max-width:\s*1279[^)]*\)\s*\{[^}]*\.sn-sidenote[^}]*float:\s*none/s', $css );
ok( $has_float, 'the >=1280px float rule survives the rescope' );
ok( $has_fallback, 'and so does the narrower inline fallback' );

// The margin escape is load-bearing and its importance is not decorative: core
// sets margin-right:auto !important on children of .is-layout-constrained, and
// auto on a float resolves to 0. Equal importance plus higher specificity wins.
ok(
	(bool) preg_match( '/\.sn-sidenote\s*\{[^}]*margin-right:\s*-\d+px\s*!important/s', $css ),
	'the negative margin keeps its !important — without it the escape is silently dead'
);

// Specificity must stay at two classes or more, which is what beats core's
// (0,1,0). Three since 2026-10-16 (the doubled .sn-sidenote): the notes prose
// rule `.sn-note-single .wp-block-post-content p` is (0,2,1) and was winning
// the type size; tests/sidenote-note-size.php owns that half.
foreach ( $selectors as $sel ) {
	ok( substr_count( $sel, '.' ) >= 2, "selector keeps at least two-class specificity to outrank core's layout rule — got: $sel" );
}


/* ── THE MOVE (#391) ───────────────────────────────────────────────────────
 * block.json's `style` field is the documented way for a block to carry its
 * own sheet: core registers it, enqueues it where the block renders, inlines
 * it in the head, and enqueues it in the editor canvas. Three pins:
 *   1. the manifest declares the sheet;
 *   2. no source of the combined sheet carries a sidenote rule any more, so
 *      the 71 pages without a sidenote stop serving it;
 *   3. the block sheet minifies to the EXACT bytes article.css contributed to
 *      the combined sheet on origin/main before the move (captured 2026-09-20
 *      with sn_css_minify() over article.css:612-649), so the three pages
 *      with a sidenote get the same rules, just from a different file.
 * Pin 3 is the identical-output proof: a rule edited in passing, a dropped
 * !important, a re-scoped selector, all break it.
 */
$manifest = json_decode( (string) file_get_contents( __DIR__ . '/../blocks/sidenote/block.json' ), true );
ok( 'file:./style.css' === ( $manifest['style'] ?? '' ), 'block.json declares "style": "file:./style.css" (the shape pillar-essays already uses)' );

require_once __DIR__ . '/../inc/asset-combine.php';
$combined = '';
foreach ( sn_css_combine_sources() as $rel ) {
	$combined .= sn_css_minify( (string) file_get_contents( __DIR__ . '/../' . $rel ) );
}
ok( '' !== $combined, 'VACUITY: the combined sources were read' );
ok( false === strpos( $combined, '.sn-sidenote' ), 'no source of the combined sheet carries a .sn-sidenote rule (it rode article.css into every page until #391)' );

$main_bytes = "@media (min-width: 1280px){.wp-block-post-content .sn-sidenote{float: right;clear: right;width: 180px;margin-right: -200px !important;margin-top: 0;margin-bottom: 1rem;padding-left: 1rem;font-family: 'DM Mono', 'Courier New', monospace;font-size: max(0.75rem, 11px);line-height: 1.45;color: var(--wp--preset--color--rust);text-align: left}}@media (max-width: 1279.98px){.wp-block-post-content .sn-sidenote{float: none;width: auto;margin-top: 0.75rem;margin-bottom: 1.5rem;padding-top: 0.5rem;padding-left: 0;border-top: 1px solid var(--wp--preset--color--concrete);font-family: 'DM Mono', 'Courier New', monospace;font-size: 0.85rem;line-height: 1.5;color: var(--wp--preset--color--rust)}}";
// The bytes article.css carried before the #391 move, with the one deliberate
// change since: the doubled class (2026-10-16), so the rules stay identical
// in every declaration and differ only in winning on notes.
$main_bytes = str_replace( '.wp-block-post-content .sn-sidenote{', '.wp-block-post-content .sn-sidenote.sn-sidenote{', $main_bytes );
// And the second (2026-11-10): the retyped DM Mono stack names its theme.json
// preset, which resolves to the same stack (tests/css-font-roles.php).
$main_bytes = str_replace( "font-family: 'DM Mono', 'Courier New', monospace;", 'font-family: var(--wp--preset--font-family--body);', $main_bytes );
// The line above a stacked note reads its name in theme.json.
$main_bytes = str_replace( 'border-top: 1px solid', 'border-top: var(--wp--custom--line--thin) solid', $main_bytes );
// Both sizes follow the number of theme.json for small text.
$main_bytes = str_replace( array( 'font-size: max(0.75rem, 11px);', 'font-size: 0.85rem;' ), array( 'font-size: max(calc(0.75rem * var(--wp--custom--font-size--small-text-scale)), 11px);', 'font-size: max(calc(0.85rem * var(--wp--custom--font-size--small-text-scale)), 11px);' ), $main_bytes );
ok( sn_css_minify( $raw ) === $main_bytes, 'the block sheet minifies to the exact bytes article.css put in the combined sheet before the move, plus only the doubled class, the font preset, the thin line and the number for small text (identical declarations)' );

// The pattern inserts the block, never a bare paragraph: a paragraph carrying
// the class would style on no page now that the sheet loads only where the
// block renders.
$pattern = (string) file_get_contents( __DIR__ . '/../patterns/sidenote.php' );
ok( 1 === preg_match( '/<!-- wp:signal-noise\/sidenote \{"content":"[^"]+"\} \/-->/', $pattern ), 'patterns/sidenote.php inserts the signal-noise/sidenote block' );
ok( false === strpos( $pattern, 'wp:paragraph' ), 'and no longer a bare paragraph carrying the class' );

// Steps live in article.css; the scan below reads that file.
$css = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( __DIR__ . '/../assets/css/article.css' ) );


/* ── THE UNORDERED STEPS VARIANT (v12.20.5) ────────────────────────────────
 * The counter is declared on `.sn-steps__list`, NOT on `<ol>`, so swapping the
 * tag to `<ul>` fixes the semantics and leaves 01/02/03 rendering. Verified in
 * a browser against the live stylesheet before this modifier was written:
 * after replacing the <ol> with a <ul> carrying identical classes, every
 * li::before still computed to counter(sn-step, decimal-leading-zero).
 *
 * That is the failure this variant prevents — markup announcing "unordered"
 * while the pixels say "ordered", which tells a sighted reader and a screen
 * reader two different things.
 */
preg_match( '/\.sn-steps__list--plain li \{(.*?)\}/s', $css, $m_plain );
$sn_plain = $m_plain[1] ?? '';
ok( '' !== $sn_plain, 'the unordered steps variant exists' );
ok(
	1 === preg_match( '/counter-increment:\s*none/', $sn_plain ),
	'it stops the counter — otherwise the numerals persist through a tag swap'
);

preg_match( '/\.sn-steps__list--plain li::before \{(.*?)\}/s', $css, $m_marker );
$sn_marker = $m_marker[1] ?? '';
ok( '' !== $sn_marker, 'and it overrides the ::before marker' );
ok(
	0 === preg_match( '/counter\s*\(/', $sn_marker ),
	'with something that is NOT a counter — the whole point of the variant'
);
ok(
	1 === preg_match( '/content:\s*"\\\\2013"/', $sn_marker ) || false !== strpos( $sn_marker, '2013' ),
	'an en-dash, matching the theme\'s existing unordered-list idiom'
);

// The variant must not re-declare what it inherits: the bleed panel, the
// list-style reset and the label all come from the base rules. A variant that
// restates them drifts from the base the first time the base changes.
foreach ( array( 'background', 'list-style', 'float' ) as $inherited ) {
	ok(
		false === strpos( $sn_plain, $inherited . ':' ),
		"the variant does not restate '$inherited' — it inherits from .sn-steps__list"
	);
}

// And the BASE must keep its numerals: this variant is opt-in, so every
// existing steps list is unchanged.
preg_match( '/\.sn-steps__list li::before \{(.*?)\}/s', $css, $m_base );
ok(
	1 === preg_match( '/counter\s*\(\s*sn-step/', $m_base[1] ?? '' ),
	'CONTROL: the base list still renders 01/02/03 — the variant is opt-in'
);

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
