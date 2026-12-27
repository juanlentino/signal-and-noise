<?php
/**
 * Standalone PHP test: the styles of theme.json for a caption (figcaption) and for the
 * source of a quote (`cite`) read names of theme.json, and the focus ring of theme.json
 * is the one of base.css.
 *
 * WP core's WP_Theme_JSON::ELEMENTS maps these element keys to real CSS
 * selectors (verified vs wp-includes/class-wp-theme-json.php master):
 *   - caption => '.wp-element-caption, .wp-block-audio figcaption,
 *                 .wp-block-embed figcaption, .wp-block-gallery figcaption,
 *                 .wp-block-image figcaption, .wp-block-table figcaption,
 *                 .wp-block-video figcaption'
 *   - cite    => 'cite'
 * Both are valid `styles.elements.*` keys in the Gutenberg theme.json v3
 * schema (stylesElementsPropertiesComplete -> stylesProperties), so the
 * typography/color we declare here is emitted to those selectors.
 *
 * @since theme v9.10.0
 */

if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}

require_once __DIR__ . '/lib/custom-colors.php';

// ─── Load theme.json ───────────────────────────────────────────────

$theme_json_path = __DIR__ . '/../theme.json';
$theme_json      = json_decode( (string) file_get_contents( $theme_json_path ), true );

if ( ! is_array( $theme_json ) ) {
	echo "FATAL: cannot read/parse theme.json at $theme_json_path\n";
	echo "Result: 0 passed, 1 failed.\n";
	exit( 1 );
}

// ─── Harness ───────────────────────────────────────────────────────
$pass = 0; $fail = 0;

function tje_ok( $cond, $msg ) {
	global $pass, $fail;
	if ( $cond ) {
		$pass++;
		echo "  PASS: $msg\n";
	} else {
		$fail++;
		echo "  FAIL: $msg\n";
	}
}

echo "theme.json: caption, cite and the focus ring\n";

$elements = $theme_json['styles']['elements'] ?? array();
tje_ok( is_array( $elements ) && ! empty( $elements ), 'styles.elements exists and is non-empty' );

// ─── Tests 1 and 2: a caption and the source of a quote ────────────
// Which color, font and size they have today is in tests/look-of-today.php.
$rules = array(
	'color.text'               => array( '/^var\(--wp--(?:preset|custom)--color--[\w-]+\)$/', 'is a color of theme.json', 'write var(--wp--preset--color--...)' ),
	'typography.fontFamily'    => array( '/^var\(--wp--(?:preset|custom)--font-family--[\w-]+\)$/', 'is a font of theme.json', 'write var(--wp--preset--font-family--...)' ),
	'typography.fontSize'      => array( '/^(?:var\(--wp--(?:preset|custom)--font-size--(?!small-text-scale\))[\w-]+\)|max\(.+, ?(?:1[1-9]|[2-9]\d)(?:\.\d+)?px\))$/', 'is a size of theme.json or stops at 11px or more', 'write var(--wp--preset--font-size--...) or max(calc(0.8rem * var(--wp--custom--font-size--small-text-scale)), 11px)' ),
	'typography.textTransform' => array( '/^var\(--wp--custom--text-case--label\)$/', 'reads the case of a label', 'write var(--wp--custom--text-case--label), and the case in text-case.label' ),
);
foreach ( array( 'caption', 'cite' ) as $el ) {
	echo "\nstyles.elements.$el\n";
	foreach ( $rules as $path => list( $fits, $rule, $write ) ) {
		list( $group, $key ) = explode( '.', $path );
		if ( ! isset( $elements[ $el ][ $group ][ $key ] ) ) { continue; } // It takes the value of the text around it.
		$value = sn_css_var( (string) $elements[ $el ][ $group ][ $key ] );
		$right = 1 === preg_match( $fits, $value );
		tje_ok( $right, "$el.$path $rule" . ( $right ? " ($value)" : ", not \"$value\": $write" ) );
	}
}

/* ─────────────────────────────────────────────────────────────────────────
   v12.3.0 — the keyboard focus ring is DECLARED, not only styled.

   Verified against the shipped WP stubs, not the 7.1 RC notes:
     VALID_ELEMENT_PSEUDO_SELECTORS = link + button, each accepting
       :link :any-link :visited :hover :focus :focus-visible :active
     VALID_BLOCK_PSEUDO_SELECTORS   = core/button ONLY
   So :focus-visible IS declarable at element level (the RC-era note that
   block pseudo-states also covered Navigation Link is wrong for shipped 7.1).

   WHY DECLARE IT AT ALL, when assets/css/base.css already ships the ring:
   theme.json declared 2 :hover and ZERO focus states, so the Site Editor
   showed nothing where the front end has a tested WCAG 2.4.7 treatment. The
   authoring surface was lying about what the theme does.

   WHY THE CSS RULE STAYS: that single rule also covers [role="button"],
   [role="link"], input[type=submit|button|checkbox|radio] and summary —
   none of which theme.json can express. Replacing it would cut 2.4.7
   coverage from ten selectors to two. This ADDS a declaration; it removes
   nothing. The parity assertion below is what keeps the duplication honest.
   ───────────────────────────────────────────────────────────────────────── */
$tj   = json_decode( file_get_contents( __DIR__ . '/../theme.json' ), true );
$base = file_get_contents( __DIR__ . '/../assets/css/base.css' );

foreach ( array( 'link', 'button' ) as $el ) {
	$o = $tj['styles']['elements'][ $el ][':focus-visible']['outline'] ?? null;
	tje_ok( is_array( $o ), "elements.$el declares a :focus-visible outline" );
	foreach ( array( 'width', 'style', 'color', 'offset' ) as $k ) {
		tje_ok( isset( $o[ $k ] ) && '' !== $o[ $k ], "elements.$el :focus-visible outline declares $k" );
	}
}

// PARITY with the shipped rule. Two places now describe one ring; this is the
// assertion that stops them drifting.
tje_ok(
	1 === preg_match( '/\nbutton:focus-visible,.*?\{([^}]*)\}/s', $base, $m_ring ),
	'the global :focus-visible rule was located in base.css (guard: the regex still matches)'
);
// 2026-11-10: links and core buttons take the ring from theme.json alone; the
// CSS rule keeps only what theme.json cannot reach (bare buttons, roles,
// inputs, summary).
$sel_list = (string) ( preg_match( '/\n(button:focus-visible,[^{]*)\{/s', $base, $m_sel ) ? $m_sel[1] : '' );
tje_ok( false === strpos( $sel_list, 'a:focus-visible' ) && false === strpos( $sel_list, '.wp-block-button__link:focus-visible' ) && false !== strpos( $sel_list, 'summary:focus-visible' ), 'base.css no longer repeats the link and button rings theme.json declares' );
$ring = preg_replace( '/\s+/', ' ', $m_ring[1] ?? '' );
preg_match( '/outline:\s*([^;]+);/', $ring, $m_o );
preg_match( '/outline-offset:\s*([^;]+);/', $ring, $m_off );
$css_outline = trim( $m_o[1] ?? '' );
$css_offset  = trim( $m_off[1] ?? '' );
tje_ok( '' !== $css_outline && '' !== $css_offset, 'the CSS ring declares both outline and outline-offset' );

foreach ( array( 'link', 'button' ) as $el ) {
	$o = $tj['styles']['elements'][ $el ][':focus-visible']['outline'] ?? array();
	$composed = trim( sn_css_var( $o['width'] ?? '' ) . ' ' . ( $o['style'] ?? '' ) . ' ' . sn_css_var( $o['color'] ?? '' ) );
	tje_ok( $composed === $css_outline, "elements.$el ring matches base.css: '$composed' vs '$css_outline'" );
	tje_ok( ( $o['offset'] ?? '' ) === $css_offset, "elements.$el offset matches base.css ('$css_offset')" );
}

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
