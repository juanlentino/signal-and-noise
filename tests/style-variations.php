<?php
/**
 * Standalone fixture tests for the theme's Style Variation JSON files
 * (styles/high-contrast.json), introduced in v9.10.0.
 *
 * styles/monolith.json was REMOVED 2026-08-11 as vestigial — it shipped in
 * v9.10.0, was never activated, and remapped blood -> #000000, which turned
 * every bone-text-on-blood-background component (the active command-palette
 * row, kbd chips, buttons) into black-on-black at 1.00:1. Surfaced by
 * contrast-baseline.php Test 7, which evaluates every shipped palette rather
 * than only root. Do not reintroduce a monochrome variation without checking
 * the components that paint themselves with `blood`.
 *
 * WordPress contract (verified vs the Theme Handbook "Create theme style
 * variations" page + Gutenberg's WP_Theme_JSON_Resolver merge logic, trunk
 * 2026-06-07):
 *   - Variation files live in the theme's /styles folder, one JSON per file.
 *   - Each is a partial theme.json: $schema + version (MUST match the root
 *     theme.json, here v3 / wp/7.0 schema) + an optional-but-recommended
 *     title + settings/styles.
 *   - Variations merge into the base theme.json via array_replace_recursive.
 *     Because settings.color.palette is an INDEXED array, that deep merge
 *     replaces palette entries BY POSITION, not by slug. Therefore each
 *     variation must declare the FULL palette in the SAME ORDER as the root
 *     theme.json so every index lines up with its intended slug. These tests
 *     enforce that ordering invariant (the load-bearing correctness check).
 *
 * Run from theme root:  php tests/style-variations.php
 *
 * @since theme v9.10.0
 */

// SECURITY: CLI / WP-CLI only. A direct HTTP GET would leak internal
// structure; this is a test fixture, not a runtime module.
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}

// ─── Harness (theme convention) ────────────────────────────────────────
$pass = 0; $fail = 0;
function ha_eq( $expected, $actual, $msg ) {
	global $pass, $fail;
	if ( $expected === $actual ) {
		$pass++;
		echo "  PASS: $msg\n";
	} else {
		$fail++;
		echo "  FAIL: $msg\n    Expected: " . var_export( $expected, true ) . "\n    Actual:   " . var_export( $actual, true ) . "\n";
	}
}
function ha_true( $cond, $msg ) {
	global $pass, $fail;
	if ( $cond ) { $pass++; echo "  PASS: $msg\n"; } else { $fail++; echo "  FAIL: $msg\n"; }
}

/**
 * Pull a palette as slug => color map from a decoded variation/theme.json.
 *
 * @param array $data Decoded JSON.
 * @return array<string,string>
 */
function sv_palette_map( $data ) {
	$out = array();
	$palette = $data['settings']['color']['palette'] ?? array();
	foreach ( $palette as $entry ) {
		if ( isset( $entry['slug'], $entry['color'] ) ) {
			$out[ $entry['slug'] ] = $entry['color'];
		}
	}
	return $out;
}

/**
 * Pull the ordered slug list from a decoded variation/theme.json palette.
 *
 * @param array $data Decoded JSON.
 * @return string[]
 */
function sv_palette_order( $data ) {
	$out = array();
	$palette = $data['settings']['color']['palette'] ?? array();
	foreach ( $palette as $entry ) {
		if ( isset( $entry['slug'] ) ) {
			$out[] = $entry['slug'];
		}
	}
	return $out;
}

// ─── Load the root theme.json for the ordering invariant ───────────────
$root_path = __DIR__ . '/../theme.json';
$root_json = json_decode( (string) file_get_contents( $root_path ), true );
$root_order = sv_palette_order( $root_json );

echo "\nTest: root theme.json palette is the v3 baseline\n";
ha_true( is_array( $root_json ), 'theme.json decodes' );
ha_eq( 3, $root_json['version'] ?? null, 'theme.json version is 3' );
ha_eq(
	array( 'void', 'asphalt', 'concrete', 'rust', 'bone', 'blood', 'signal' ),
	$root_order,
	'theme.json palette order is the documented 7-slug sequence'
);

// ─── Per-variation shared assertions ───────────────────────────────────
$variations = array(
	'high-contrast.json' => 'High Contrast',
);

$decoded = array();

$root_schema = (string) ( json_decode( (string) file_get_contents( __DIR__ . '/../theme.json' ), true )['$schema'] ?? '' );
foreach ( $variations as $file => $expected_title ) {
	$path = __DIR__ . '/../styles/' . $file;
	echo "\nTest: styles/{$file}\n";

	ha_true( file_exists( $path ), 'file exists' );
	if ( ! file_exists( $path ) ) { continue; }

	$raw = (string) file_get_contents( $path );
	$data = json_decode( $raw, true );
	ha_true( null !== $data && JSON_ERROR_NONE === json_last_error(), 'valid JSON (' . json_last_error_msg() . ')' );
	if ( null === $data ) { continue; }
	$decoded[ $file ] = $data;

	// Required contract keys.
	// 13.2.3: the schema is whichever the root theme.json declares (wp/7.1, the
	// first that knows settings.viewport), never a literal here.
	ha_eq(
		$root_schema,
		$data['$schema'] ?? null,
		'$schema matches the root theme.json schema (' . $root_schema . ')'
	);
	ha_eq( 3, $data['version'] ?? null, 'version is 3 (matches root theme.json)' );
	ha_eq( $expected_title, $data['title'] ?? null, "title is \"{$expected_title}\"" );

	// Palette present + full + correctly ordered (array_replace_recursive
	// merges by index, so order MUST mirror the root theme.json).
	$pal = $data['settings']['color']['palette'] ?? null;
	ha_true( is_array( $pal ) && count( $pal ) > 0, 'settings.color.palette is a non-empty array' );
	ha_eq(
		$root_order,
		sv_palette_order( $data ),
		'palette order mirrors root theme.json (index-merge safe)'
	);
}

// ─── A look that sets a list sets all of it ────────────────────────────
// WordPress puts a look's list in the place of theme.json's list. A slug the look leaves
// out has no value for the rules and the saved blocks that read it.
echo "\nTest: a look's lists hold every slug of theme.json\n";
$missing = array();
foreach ( glob( __DIR__ . '/../styles/{,*/}*.json', GLOB_BRACE ) as $path ) {
	$look = json_decode( (string) file_get_contents( $path ), true )['settings'] ?? array();
	foreach ( array( 'palette' => 'color', 'fontFamilies' => 'typography', 'fontSizes' => 'typography', 'spacingSizes' => 'spacing' ) as $list => $group ) {
		$root_slugs = array_column( $root_json['settings'][ $group ][ $list ], 'slug' );
		foreach ( isset( $look[ $group ][ $list ] ) ? array_diff( $root_slugs, array_column( $look[ $group ][ $list ], 'slug' ) ) : array() as $slug ) {
			$missing[] = basename( $path ) . ": $list has no \"$slug\"";
		}
	}
}
ha_eq( array(), $missing, 'colors, fonts, sizes and spacing: no slug is left out' );

// ─── The values a look gives to a line ─────────────────────────────────
// Some rules put the thickness of a line inside max() or calc(). A plain 0 or a word
// like thin makes the whole declaration invalid there. The border of the keyboard help
// panel is one of them, and it is the panel's only sign of focus.
echo "\nTest: a line in theme.json or in a look is a number with its unit\n";
$bare = array();
foreach ( array( __DIR__ . '/../theme.json', ...glob( __DIR__ . '/../styles/{,*/}*.json', GLOB_BRACE ) ) as $path ) {
	$set = json_decode( (string) file_get_contents( $path ), true )['settings'] ?? array();
	foreach ( $set['custom']['line'] ?? array() as $name => $value ) {
		if ( ! preg_match( '/^[\d.]+[a-z]+$/', (string) $value ) ) { $bare[] = basename( $path ) . ": line.$name is \"$value\". Write one number with its unit, like 2px or 0.1rem. For no line, write 0px"; }
	}
}
ha_eq( array(), $bare, 'every line is one number with its unit' );

// ─── The focus ring ────────────────────────────────────────────────────
// Someone who uses the keyboard has only this ring to see where they are. In px it
// keeps its thickness when a reader makes the text smaller; in rem it would not.
echo "\nTest: the focus ring of theme.json and of every look is 2px at least\n";
$rings = array();
foreach ( array( __DIR__ . '/../theme.json', ...glob( __DIR__ . '/../styles/{,*/}*.json', GLOB_BRACE ) ) as $path ) {
	$ring = json_decode( (string) file_get_contents( $path ), true )['settings']['custom']['focus']['ring'] ?? null;
	if ( null !== $ring && ( ! preg_match( '/^([\d.]+)px$/', $ring, $m ) || $m[1] < 2 ) ) { $rings[] = basename( $path ) . ": focus.ring is $ring"; }
}
ha_eq( array(), $rings, 'the ring is written in px, 2px at least' );

// ─── The two textures ──────────────────────────────────────────────────
// They lie over the whole page, text included. A value that is no number counts as 1
// in the browser, and the page is gone.
echo "\nTest: the textures of theme.json and of every look stay faint\n";
$strong = array();
foreach ( array( __DIR__ . '/../theme.json', ...glob( __DIR__ . '/../styles/{,*/}*.json', GLOB_BRACE ) ) as $path ) {
	foreach ( json_decode( (string) file_get_contents( $path ), true )['settings']['custom']['texture'] ?? array() as $name => $value ) {
		if ( ! is_numeric( $value ) || $value < 0 || $value > 0.1 ) { $strong[] = basename( $path ) . ": texture.$name is $value"; }
	}
}
ha_eq( array(), $strong, 'each strength is a number from 0 (no texture) to 0.1' );

// ─── The size of small labels ──────────────────────────────────────────
// Some rules read these sizes with no floor of their own, among them the command, theme
// and language buttons. So the value itself is 11px at least, at 16px for 1rem.
echo "\nTest: the label sizes of theme.json and of every look are 11px at least\n";
$small = array();
foreach ( array( __DIR__ . '/../theme.json', ...glob( __DIR__ . '/../styles/{,*/}*.json', GLOB_BRACE ) ) as $path ) {
	$set   = json_decode( (string) file_get_contents( $path ), true )['settings'] ?? array();
	$sizes = array_column( $set['typography']['fontSizes'] ?? array(), 'size', 'slug' ) + ( $set['custom']['fontSize'] ?? array() );
	foreach ( array_intersect_key( $sizes, array( 'micro' => 1, 'eyebrow' => 1, 'eyebrow-lg' => 1 ) ) as $name => $size ) {
		$px = preg_match( '/^(?:clamp\()?([\d.]+)(px|rem)\b/', $size, $m ) ? (float) $m[1] * ( 'rem' === $m[2] ? 16 : 1 ) : 0;
		if ( $px < 11 ) { $small[] = basename( $path ) . ": $name is $size. Write px or rem, 11px at least. A floor is written clamp(11px, ...)"; }
	}
}
ha_eq( array(), $small, 'micro, eyebrow and eyebrow-lg are 11px at least, written in px or rem' );

// ─── Removed variations stay removed ───────────────────────────────────
// A vestigial variation is not inert: WordPress offers every file in
// /styles in the FSE switcher, so an unmaintained one is a palette any
// visitor can be shown. monolith.json remapped blood -> #000000 while CSS
// components paint bone text on blood backgrounds — black on black. Guard
// the deletion so it cannot quietly return.
echo "\nTest: retired variations are absent from /styles\n";
foreach ( array( 'monolith.json' ) as $retired ) {
	ha_true(
		! file_exists( __DIR__ . '/../styles/' . $retired ),
		"styles/{$retired} stays deleted (retired 2026-08-11 — see docblock)"
	);
}

// ─── High Contrast: push greys toward black ──────────────────
echo "\nTest: High Contrast darkens lines and quiet text vs root\n";
if ( isset( $decoded['high-contrast.json'] ) ) {
	$hc   = sv_palette_map( $decoded['high-contrast.json'] );
	$base = sv_palette_map( $root_json );

	// How light a color is, near enough to put two in order: #rgb or #rrggbb.
	$lum = static function ( $color ) {
		$hex = ltrim( (string) $color, '#' );
		$rgb = array_map( 'hexdec', 3 === strlen( $hex ) ? array_map( static fn( $c ) => $c . $c, str_split( $hex ) ) : str_split( $hex, 2 ) );
		return 0.2126 * $rgb[0] ** 2.2 + 0.7152 * $rgb[1] ** 2.2 + 0.0722 * $rgb[2] ** 2.2;
	};
	$darker = $lum( $hc['concrete'] ?? '#ffffff' ) < $lum( $base['concrete'] ?? '#000000' );
	ha_true( $darker, 'High Contrast: concrete, the color of lines, is darker than in theme.json' . ( $darker ? '' : ". It is {$hc['concrete']}, and theme.json has {$base['concrete']}: write a darker concrete in styles/high-contrast.json" ) );
	$darker = $lum( $hc['rust'] ?? '#ffffff' ) <= $lum( $base['rust'] ?? '#000000' );
	ha_true( $darker, 'High Contrast: rust, the quiet text, is not lighter than in theme.json' . ( $darker ? '' : ". It is {$hc['rust']}, and theme.json has {$base['rust']}: write this one or a darker rust in styles/high-contrast.json" ) );
}

// ─── critical.css var()-izes selection / focus / skip-link / scrollbar ──
echo "\nTest: critical.css uses palette vars (not bare hex) for variation-propagating chrome\n";
$css_path = __DIR__ . '/../assets/css/critical.css';
$css = (string) file_get_contents( $css_path );

// Isolate the chrome rules we care about so unrelated hex elsewhere in the
// file (e.g. the SVG noise data-URI) doesn't mask a regression.
function sv_block( $css, $start_needle, $end_needle ) {
	$s = strpos( $css, $start_needle );
	if ( false === $s ) { return ''; }
	$e = strpos( $css, $end_needle, $s );
	return false === $e ? substr( $css, $s ) : substr( $css, $s, $e - $s );
}

$scrollbar = sv_block( $css, 'scrollbar-color', ';' );
ha_true(
	false !== strpos( $scrollbar, 'var(--wp--preset--color--' ),
	'html scrollbar-color uses palette vars'
);
ha_true(
	false === strpos( $scrollbar, '#' ),
	'html scrollbar-color has no bare hex'
);

$selection = sv_block( $css, '::selection', '}' );
ha_true(
	false !== strpos( $selection, 'background: var(--wp--custom--color--accent-fill)' ) && false !== strpos( $selection, 'color: var(--wp--custom--color--accent-fill-text)' ),
	'::selection is the accent fill and the text made for it'
);
ha_true(
	false === strpos( $selection, '#' ),
	'::selection has no bare hex'
);

// v12.0.1: the skip link is a PANEL, not a palette-coloured element, so it
// draws from --sn-panel rather than a palette slug. The assertion the original
// was making — "token-driven, so it tracks the active style" — is unchanged and
// asserted below as "no bare hex"; what changed is WHICH token is correct.
//
// It had to change. The skip link was `background: bone; color: void`, meaning
// "the inverse of the page". That is only the same as "a contrasting panel"
// while the page is white. When dark mode inverted the palette it inverted a
// second time and became a white pill on a black page.
// 2026-11-10: the link is core's #wp-skip-link; its focus rule carries the
// panel. The block starts after the selector, so the ID's '#' is not read as hex.
$skip = sv_block( $css, '#wp-skip-link:focus {', '}' );
$skip = (string) substr( $skip, strlen( '#wp-skip-link:focus {' ) );
ha_true(
	false !== strpos( $skip, 'var(--sn-panel)' ),
	'#wp-skip-link:focus draws its surface from the panel token, not from the ink slug'
);
ha_true(
	false === strpos( $skip, '--wp--preset--color--bone' ),
	'#wp-skip-link:focus does not use the INK slug as a background (the double-inversion bug)'
);
ha_true(
	false === strpos( $skip, '#' ) && false !== strpos( $skip, 'var(--wp--preset--color--blood)' ),
	'#wp-skip-link:focus has no bare hex, and its outline is the blood palette var'
);
ha_true(
	false === strpos( $css, '.sn-skip-link' ) && false === strpos( $css, "#wp-skip-link {\n\tdisplay: none;" ),
	"no theme copy of the link and core's is no longer hidden"
);

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
