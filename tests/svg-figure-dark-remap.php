<?php
require_once __DIR__ . '/lib/components-source.php'; // the component layer, joined (2026-10-31 split)
/**
 * Tests: the hand-authored SVG figures follow the palette into dark.
 *
 * WHAT THIS GUARDS. 13 core/html figures across 12 published notes paint no
 * background of their own, so they sit on the page ground, and their colours
 * are literal SVG presentation attributes. No instrument in this repo could
 * reach them: tests/front-end-css-contrast.php reads STYLESHEETS, and raw SVG
 * inside post_content is not a stylesheet. Measured on the dark ground,
 * fill="#222" — the figure TITLE in five notes — is 1.2:1.
 *
 * assets/css/components.css remaps those literals to tokens, dark scheme only,
 * in the two blocks this theme always writes in pairs. This file pins:
 *   1. both blocks exist and are BYTE-MIRRORED (one edited alone is the bug)
 *   2. every remap is JUSTIFIED — the original literal really does fail on the
 *      dark ground, so the map cannot quietly grow entries that fix nothing
 *   3. every remap TARGET clears AA on that ground at its role's threshold
 *   4. the documented exclusions stay excluded
 *
 * VACUOUS-PASS GUARD. front-end-css-contrast.php shipped a first version whose
 * rule regex matched NOTHING, so its dark palette stayed a copy of light and
 * the whole sweep compared light against light and passed. Every parse in this
 * file therefore asserts a non-zero count before anything is judged.
 */

if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

function svg_rgb( $v ) {
	$v = strtolower( trim( $v ) );
	if ( 'white' === $v ) { $v = '#ffffff'; }
	if ( preg_match( '/^#([0-9a-f]{3})$/', $v, $m ) ) { $v = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2]; }
	if ( ! preg_match( '/^#([0-9a-f]{6})$/', $v, $m ) ) { return null; }
	return array( hexdec( substr( $m[1], 0, 2 ) ), hexdec( substr( $m[1], 2, 2 ) ), hexdec( substr( $m[1], 4, 2 ) ) );
}
function svg_lum( $rgb ) {
	$c = array();
	foreach ( $rgb as $ch ) { $s = $ch / 255; $c[] = ( $s <= 0.03928 ) ? $s / 12.92 : pow( ( $s + 0.055 ) / 1.055, 2.4 ); }
	return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
}
function svg_ratio( $a, $b ) {
	$ra = svg_rgb( $a ); $rb = svg_rgb( $b );
	if ( null === $ra || null === $rb ) { return null; }
	$l1 = svg_lum( $ra ); $l2 = svg_lum( $rb );
	if ( $l1 < $l2 ) { $t = $l1; $l1 = $l2; $l2 = $t; }
	return ( $l1 + 0.05 ) / ( $l2 + 0.05 );
}

$root = dirname( __DIR__ );
$css  = snt_components_source();
$crit = (string) file_get_contents( $root . '/assets/css/critical.css' );
ok( '' !== $css && '' !== $crit, 'both stylesheets load (a missing file must never read as "no findings")' );

/* ── the dark palette, read from source ── */
$dark = array();
if ( preg_match( '/:root\[data-theme="dark"\]\s*\{(.*?)\n\}/s', $crit, $m ) ) {
	foreach ( explode( ';', $m[1] ) as $d ) {
		if ( preg_match( '/(--wp--preset--color--[a-z-]+)\s*:\s*(#[0-9a-fA-F]{3,6})/', $d, $dm ) ) {
			$dark[ $dm[1] ] = strtolower( $dm[2] );
		}
	}
}
ok( count( $dark ) >= 7, 'dark palette parsed from critical.css (' . count( $dark ) . ' tokens) — a zero here would make every ratio below meaningless' );
$ground = $dark['--wp--preset--color--void'] ?? '';
ok( '#0a0a0a' === $ground, "the dark ground parses as #0a0a0a (got '$ground')" );

/* ── the remap, parsed out of both blocks ── */
function svg_map( $css, $prefix ) {
	$map = array();
	$q = preg_quote( $prefix, '/' );
	if ( preg_match_all( '/((?:' . $q . '\s+\.sn-note-single\s+\.entry-content\s+svg\s+\[(?:fill|stroke)="[^"]+"\]\s*,?\s*)+)\{\s*(fill|stroke)\s*:\s*var\((--wp--preset--color--[a-z-]+)\)/s', $css, $ms, PREG_SET_ORDER ) ) {
		foreach ( $ms as $set ) {
			preg_match_all( '/\[(fill|stroke)="([^"]+)"\]/', $set[1], $lits, PREG_SET_ORDER );
			foreach ( $lits as $l ) { $map[ $l[1] . '|' . $l[2] ] = $set[3]; }
		}
	}
	return $map;
}
$a = svg_map( $css, ':root[data-theme="dark"]' );
$b = svg_map( $css, ':root:not([data-theme="light"])' );
ok( count( $a ) > 0, 'the [data-theme="dark"] block parses ' . count( $a ) . ' remap rules (0 would be the vacuous-pass trap)' );
ok( count( $b ) > 0, 'the prefers-color-scheme block parses ' . count( $b ) . ' remap rules' );
ksort( $a ); ksort( $b );
ok( $a === $b, 'BOTH dark blocks carry an IDENTICAL map — editing one alone is the failure this theme writes them in pairs to avoid' );

/* ── every remap must be justified, and must land somewhere legible ── */
// concrete carries rules/hairlines (non-text, AA 3:1); void IS the ground.
$thresh = array( 'concrete' => 3.0, 'bone' => 4.5, 'rust' => 4.5, 'blood' => 4.5 );
foreach ( $a as $key => $token ) {
	list( $prop, $lit ) = explode( '|', $key, 2 );
	$slug = substr( $token, strlen( '--wp--preset--color--' ) );
	$val  = $dark[ $token ] ?? '';
	ok( '' !== $val, "remap target $token resolves in the dark palette (for $prop=\"$lit\")" );
	if ( 'void' === $slug ) {
		ok( $val === $ground, "$prop=\"$lit\" maps to the GROUND itself — these are the figures' own local surfaces, which must disappear into the page, not contrast with it" );
		continue;
	}
	$before = svg_ratio( $lit, $ground );
	$after  = svg_ratio( $val, $ground );
	$min    = $thresh[ $slug ] ?? 4.5;
	ok( null !== $before && $before < $min, sprintf( '%s="%s" is JUSTIFIED — it measures %.1f:1 on the dark ground, under its %.1f threshold', $prop, $lit, (float) $before, $min ) );
	ok( null !== $after && $after >= $min, sprintf( '%s="%s" -> %s lands at %.1f:1, clearing %.1f', $prop, $lit, $slug, (float) $after, $min ) );
}

/* ── documented exclusions ── */
ok( ! isset( $a['fill|currentColor'] ) && ! isset( $a['stroke|currentColor'] ), 'currentColor is NOT remapped — 65 declarations already follow the cascade' );
ok( ! isset( $a['fill|#16a34a'] ) && ! isset( $a['stroke|#16a34a'] ), 'the green is NOT remapped — it clears AA on the dark ground and this palette has no green to map it to' );
ok( svg_ratio( '#16a34a', $ground ) >= 4.5, 'and that exclusion is measured, not assumed: #16a34a clears AA on the dark ground' );

/* ── the CONTAINER, pinned. v12.7.4 shipped this remap scoped to
 *    `.wp-block-html`, which does not exist: core/html is a PASSTHROUGH block
 *    that emits raw HTML with NO wrapper. The rules matched zero elements and
 *    every assertion in this file still passed, because a CSS-text test checks
 *    a selector's SHAPE and never whether the document contains it. Measured
 *    live after that release: 1.24:1, unchanged.
 *
 *    This pins the container against the theme's own template so the two
 *    cannot drift, and states plainly what still has to be checked by hand. ── */
$single = (string) file_get_contents( $root . '/templates/single.html' );
ok( false !== strpos( $single, 'wp:post-content' ), 'single.html renders wp:post-content (which emits .entry-content)' );
ok( false !== strpos( $single, 'sn-note-single' ), 'and the single-note main carries .sn-note-single' );
// Scan the RULES, not the prose about them: the comment above this remap
// necessarily NAMES .wp-block-html in order to explain why it is not used, and
// a raw-text scan reads a note ABOUT a selector as a use OF it. Same shape as
// the retired-property trap in front-end-css-contrast.php.
$css_rules = preg_replace( '#/\*.*?\*/#s', '', $css );
ok( false === strpos( $css_rules, '.wp-block-html' ), 'no RULE scopes to .wp-block-html — core/html emits no wrapper, so that selector matches nothing' );
ok( false !== strpos( $css, '.wp-block-html' ), 'and the comment still explains why, so the reason survives the next reader' );
ok( false !== strpos( $css, '.sn-note-single .entry-content svg' ), 'it scopes to .sn-note-single .entry-content svg, the container wp:post-content actually renders' );

/* ── white text in a drawing. A drawing brings its own classes, and a class that
 *    colors its rows also colors a white label on a filled badge, because a rule
 *    beats a presentation attribute: the label takes the color of its badge. This
 *    rule gives it the ground color, which is white in both light palettes. ── */
ok( 1 === preg_match( '/\}\s*\.sn-note-single \.entry-content svg text\[fill="#fff"\],\s*\.sn-note-single \.entry-content svg text\[fill="white"\]\s*\{\s*fill:\s*var\(--wp--preset--color--void\);\s*\}/', $css_rules ), 'white text in a drawing takes the ground color, outside any dark condition' );
foreach ( array( 'theme.json', 'styles/high-contrast.json' ) as $file ) {
	$void = array_column( json_decode( (string) file_get_contents( "$root/$file" ), true )['settings']['color']['palette'] ?? array(), 'color', 'slug' )['void'] ?? '';
	ok( '#ffffff' === strtolower( $void ), "$file: the ground color is white, so a white label stays white (got '$void')" );
}

/* ── on paper the figures keep their light colors: what the dark switch changes
 *    stands inside a plain `@media screen { }`, as the palette does ── */
$figures = preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( $root . '/assets/css/components-17-dark-figures.css' ) );
$print   = (string) preg_replace( '/@media\s+screen\s*(\{(?:[^{}]++|(?1))*\})/', '', $figures );
ok( false !== strpos( $figures, '[data-theme="dark"]' ) && false === strpos( $print, '[data-theme="dark"]' ), 'every rule of the dark switch for figures and images applies on screen only' );

/* ── high contrast mode paints the page in the system's colors and leaves those of
 *    a drawing. Inside a drawing the palette takes the system's colors, whatever the
 *    reader chose, and so do the literals that have no palette color in light ── */
$forced = preg_match( '/@media\s*\(forced-colors:\s*active\)\s*(\{(?:[^{}]++|(?1))*\})/', $figures, $fm ) ? $fm[1] : '';
$tokens = preg_match( '/\.sn-note-single \.entry-content svg,\s*\.sn-provenance-svg\s*\{([^}]*)\}/', $forced, $tm ) ? $tm[1] : '';
ok( 6 === substr_count( $forced, '{' ), 'high contrast mode: one rule for the palette and four for the literals, nothing after them' );
foreach ( array( 'void' => 'Canvas', 'bone' => 'CanvasText', 'rust' => 'CanvasText', 'blood' => 'CanvasText' ) as $slug => $color ) {
	ok( 1 === preg_match( '/--wp--preset--color--' . $slug . ':\s*' . $color . ';/', $tokens ), "high contrast mode: $slug is $color inside a drawing" );
}
foreach ( array( 'fill', 'stroke' ) as $prop ) {
	foreach ( array( 'CanvasText' => array( '#000', '#222', '#555', '#666' ), 'Canvas' => array( '#fff', 'white' ) ) as $color => $literals ) {
		$list = implode( ',\s*', array_map( static fn( $l ) => '\[' . $prop . '="' . $l . '"\]', $literals ) );
		ok( 1 === preg_match( '/\.sn-note-single \.entry-content svg :is\(' . $list . '\)\s*\{\s*' . $prop . ':\s*' . $color . ';\s*\}/', $forced ), "high contrast mode: $prop " . implode( ', ', $literals ) . " takes $color" );
	}
}

/* ── light mode keeps every literal as authored, white text and high contrast aside ── */
$rest = str_replace( $forced, '', $figures );
$rest = preg_replace( '/:root(\[data-theme="dark"\]|:not\(\[data-theme="light"\]\))[^{]*\{[^}]*\}/s', '', $rest );
$rest = preg_replace( '/\.sn-note-single \.entry-content svg text\[fill="#fff"\],\s*\.sn-note-single \.entry-content svg text\[fill="white"\]\s*\{[^}]*\}/', '', $rest );
ok( '' !== $forced && 0 === preg_match( '/svg[^{}]*\[(?:fill|stroke)=/', $rest ), 'no other rule changes a literal color of a drawing, so light mode renders it as authored' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
