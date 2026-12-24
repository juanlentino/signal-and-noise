<?php
/**
 * Template typography must resolve to the token layer.
 *
 * Every typography value in templates/, parts/ and patterns/ must be a preset
 * slug, a block style variation, or a var(--wp--custom--…) reference. A bare
 * length, clamp or keyword is an ungoverned literal.
 *
 * WHY THIS SUITE EXISTS. On 2026-08-23 a census found 53 blocks carrying
 * literal typography and ZERO using a font-size preset — while theme.json
 * shipped a six-slug scale that governed nothing it rendered. It also found
 * letter-spacing:0.14em in parts/header.html against 0.15em everywhere else:
 * a drift no test could see, in a DYNAMIC block whose inline style is
 * generated at render time and is therefore invisible to any grep of style=".
 * Measuring serialized output instead of block attributes is what hid it.
 *
 * Run: php tests/template-typography.php
 *
 * @since theme v12.5.0
 */

// SECURITY: Prevent web access. Test fixture, not a runtime module.
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}

$theme_root = realpath( __DIR__ . '/..' );
$pass = 0; $fail = 0;
function ok( $cond, $label ) {
	global $pass, $fail;
	if ( $cond ) { $pass++; echo "PASS: $label\n"; }
	else { $fail++; echo "  FAIL: $label\n"; }
}

$theme = json_decode( file_get_contents( "$theme_root/theme.json" ), true );
ok( is_array( $theme ), 'theme.json parses' );

$custom = $theme['settings']['custom'] ?? array();

// 1. Line-height tokens.
foreach ( array( 'snug' => 1.6, 'loose' => 1.8, 'flat' => 1, 'display' => 1.02 ) as $k => $v ) {
	ok( isset( $custom['lineHeight'][ $k ] ) && (float) $custom['lineHeight'][ $k ] === (float) $v,
		"custom.lineHeight.$k === $v" );
}

// 2. The pre-existing tokens are untouched.
ok( (float) ( $custom['lineHeight']['normal'] ?? 0 ) === 1.7, 'lineHeight.normal still 1.7' );
ok( (float) ( $custom['lineHeight']['tight'] ?? 0 ) === 1.1, 'lineHeight.tight still 1.1' );
ok( ( $custom['letterSpacing']['wide'] ?? '' ) === '0.15em', 'letterSpacing.wide still 0.15em' );

// 3. NEAR-MISS REGISTER. These pairs are close and must stay distinct. Folding
//    either one would silently resize live sites: snug/normal differ by 0.1 and
//    govern 8 blocks; displayTight/tight differ by 0.01em.
ok( isset( $custom['lineHeight']['snug'], $custom['lineHeight']['normal'] )
	&& (float) $custom['lineHeight']['snug'] !== (float) $custom['lineHeight']['normal'],
	'near-miss: lineHeight.snug (1.6) is NOT lineHeight.normal (1.7)' );
// Both keys must EXIST before the inequality means anything. With `?? 'x'`
// and `?? 'y'` defaults this assertion passed while both were absent — a
// vacuous pass that would have stayed green through the regression it exists
// to catch.
ok( isset( $custom['letterSpacing']['displayTight'], $custom['letterSpacing']['tight'] )
	&& $custom['letterSpacing']['displayTight'] !== $custom['letterSpacing']['tight'],
	'near-miss: letterSpacing.displayTight (-0.03em) is NOT tight (-0.02em)' );
ok( ( $custom['letterSpacing']['displayTight'] ?? '' ) === '-0.03em', 'letterSpacing.displayTight === -0.03em' );

// 4. Single-use font-size tokens. These stay block attributes referencing
//    var(), so they never enter the editor's font-size picker.
foreach ( array(
	'micro' => '0.7rem',
	'displayXs' => 'clamp(1.5rem, 3vw, 2.5rem)',
	'displayXl' => 'clamp(3rem, 7vw, 5.5rem)',
	'displayXxl' => 'clamp(3rem, 9vw, 7rem)',
	'displayHero' => 'clamp(5rem, 15vw, 12rem)',
) as $k => $v ) {
	ok( ( $custom['fontSize'][ $k ] ?? '' ) === $v, "custom.fontSize.$k === $v" );
}

// 5. New presets exist, carry fluid:false, and hold the exact authored value.
//    fluid:false is what makes adoption non-breaking. With fluid on, WordPress
//    RE-DERIVES the value at generation time: measured on this very site,
//    0.8rem became 13px and 1rem became clamp(14px … 20px). Adopting presets
//    without the opt-out would have resized every site it touched.
$sizes = array();
foreach ( $theme['settings']['typography']['fontSizes'] ?? array() as $fs ) {
	$sizes[ $fs['slug'] ] = $fs;
}
foreach ( array(
	'eyebrow' => '0.75rem', 'prose' => '1rem', 'eyebrow-lg' => '0.85rem',
	'caption' => '0.9rem', 'nav' => '1.125rem', 'prose-lg' => '1.15rem',
) as $slug => $size ) {
	ok( isset( $sizes[ $slug ] ), "preset '$slug' exists" );
	ok( ( $sizes[ $slug ]['size'] ?? '' ) === $size, "preset '$slug' size === $size" );
}
// The three display presets are core fluid { min, max } since #387 (the old
// hand-written clamp() literals are the floor and cap here; the computed
// strings and their px are pinned in tests/fluid-type-presets.php).
foreach ( array(
	'display-lg' => array( '2.5rem', '5rem' ),
	'display-md' => array( '2rem', '2.8rem' ),
	'display-sm' => array( '1.8rem', '2.5rem' ),
) as $slug => list( $min, $max ) ) {
	ok( isset( $sizes[ $slug ] ), "preset '$slug' exists" );
	ok( ( $sizes[ $slug ]['size'] ?? '' ) === $max && ( $sizes[ $slug ]['fluid'] ?? null ) === array( 'min' => $min, 'max' => $max ),
		"preset '$slug' is size $max with fluid { $min, $max }" );
}

// THE FLUID FLOOR RULE — v12.6.1, and the reason it exists.
//
// WordPress applies fluid typography to a block's own custom fontSize, not just
// to presets, but only ABOVE a 14px floor. v12.6.0 replaced those literals with
// var() references, which WordPress cannot parse as a length — so it emitted
// them FLAT and every size at or above the floor silently lost its fluid
// scaling. Measured live: the nav went 17.552px -> 18px, the hero subtitle
// 17.9072px -> 18.4px.
//
// A preset carrying "fluid": false has exactly the same effect. So: a preset
// whose size is a BARE LENGTH at or above 0.875rem (14px) must NOT opt out.
// Below the floor WordPress skips fluid anyway, so opting out there is honest
// and keeps the value verbatim. Clamps are never fluidised either way.
//
// The reading text of the notes stands apart. Its rules never scaled, so it may
// keep one size on every screen.
foreach ( array_diff_key( $sizes, array( 'reading' => 0 ) ) as $slug => $fs ) {
	$size = (string) ( $fs['size'] ?? '' );
	if ( ! preg_match( '/^([0-9.]+)rem$/', $size, $mm ) ) {
		continue; // a clamp() or other function: fluid does not touch it
	}
	$px = (float) $mm[1] * 16;
	if ( $px >= 14 ) {
		ok( ( $fs['fluid'] ?? null ) !== false,
			"preset '$slug' ($size = {$px}px, at/above the 14px fluid floor) does NOT opt out of fluid" );
	} else {
		ok( true, "preset '$slug' ($size = {$px}px) is below the fluid floor — opting out is inert" );
	}
}

// The reading text takes its size from theme.json, and a comparison table takes
// the size of the text around it. The 11px floor stays in the rule.
foreach ( array( 'components-04-notes.css' => '.sn-note-single .wp-block-post-content li', 'article.css' => '.wp-block-table.is-style-sn-table' ) as $sheet => $sel ) {
	ok( 1 === preg_match( '/' . preg_quote( $sel, '/' ) . '\s*\{[^}]*font-size:\s*max\(var\(--wp--preset--font-size--reading\), 11px\);/', (string) file_get_contents( "$theme_root/assets/css/$sheet" ) ),
		"$sel reads the size 'reading'" );
}

// 6. The six pre-existing slugs are KEPT. Theme CSS references small, medium
//    and large; removal is a separate, evidence-gated change.
foreach ( array( 'small', 'medium', 'large', 'x-large', 'xx-large', 'xxx-large' ) as $slug ) {
	ok( isset( $sizes[ $slug ] ), "pre-existing preset '$slug' retained" );
}

// 7. No slug contains a digit. Per the handbook, a key 'abc123' becomes
//    'abc-1-2-3' — digits are hyphenated like uppercase letters.
foreach ( array_keys( $sizes ) as $slug ) {
	ok( preg_match( '/[0-9]/', $slug ) === 0, "slug '$slug' contains no digit" );
}

// 8. Block style variations exist and are built from tokens, not literals.
//
//    The expectation map below is HAND-WRITTEN and pins intent for the
//    variations we designed. What it cannot do is notice a variation nobody
//    wrote an expectation for: until #268 a fourth file could carry an invented
//    preset AND a raw literal and the whole suite stayed green (115 suites,
//    3055 assertions, 0 failed). The population is therefore DERIVED from the
//    directory and reconciled against the map, and every file is checked
//    generically whether or not it is listed.
//
//    Since #390 the map also carries the four styles inc/block-styles.php used
//    to register (Hairline, Signal, Epigraph, References), ported as partials.
//    Their typography is the one-off set the PHP strings carried: 11px-floored
//    max() sizes, a 0.08em tracking, weights. No token names those values and
//    minting tokens is a vocabulary change the port does not make, so each
//    literal is GOVERNED HERE instead: listed per file under `literals`, and
//    the generic check below accepts a literal only when this map names it.
//    tests/block-styles.php pins the values themselves against the PHP output.
$variations = array(
	'eyebrow'    => array( 'title' => 'Eyebrow',         'block' => 'core/paragraph', 'fontSize' => 'var:preset|font-size|eyebrow' ),
	'eyebrow-lg' => array( 'title' => 'Eyebrow (Large)', 'block' => 'core/paragraph', 'fontSize' => 'var:preset|font-size|eyebrow-lg' ),
	'caption'    => array( 'title' => 'Caption',         'block' => 'core/paragraph', 'fontSize' => 'var:preset|font-size|caption' ),
	'hairline'   => array( 'title' => 'Hairline',        'block' => 'core/separator' ),
	'signal'     => array( 'title' => 'Signal',          'block' => 'core/quote',
		'literals' => array( 'fontWeight' => '600', 'elements.cite.fontWeight' => '400', 'elements.cite.fontSize' => 'max(0.75rem,11px)', 'elements.cite.letterSpacing' => '0.08em' ) ),
	'epigraph'   => array( 'title' => 'Epigraph',        'block' => 'core/quote',
		'literals' => array( 'fontSize' => 'max(0.95rem,14px)', 'elements.cite.fontSize' => 'max(0.7rem,11px)', 'elements.cite.letterSpacing' => '0.08em' ) ),
	'references' => array( 'title' => 'References',      'block' => 'core/list',
		'literals' => array( 'fontSize' => 'max(0.85rem,12px)' ) ),
	// The 2026-10 reading aids: their type lives in the `css` string (boxes,
	// hairlines, the small-caps header row), so no typography key to govern.
	'checklist'  => array( 'title' => 'Checklist',       'block' => 'core/list' ),
	'sn-table'   => array( 'title' => 'Comparison table', 'block' => 'core/table' ),
	// 2026-11-10: registers the style; its type is in assets/css/article.css,
	// shared with the custom block it replaces, so no typography key here.
	'pull-quote' => array( 'title' => 'Pull-quote',      'block' => 'core/pullquote' ),
);

$variation_files = (array) glob( "$theme_root/styles/blocks/*.json" );
$on_disk = array();
foreach ( $variation_files as $vf ) { $on_disk[] = basename( $vf, '.json' ); }
sort( $on_disk );
$listed = array_keys( $variations );
sort( $listed );

ok( count( $on_disk ) > 0, 'styles/blocks/ holds variations to check (' . count( $on_disk ) . ')' );
ok( $on_disk === $listed,
	'the expectation map COVERS styles/blocks/ - on disk [' . implode( ', ', $on_disk )
	. '] vs listed [' . implode( ', ', $listed ) . ']. A new variation must be described here, not shipped unchecked.' );

// The vocabularies a variation may reference. Resolved from theme.json, never
// restated: "an invented name is silent" - WP emits no rule for a preset slug
// that does not exist, so the block renders at the inherited value and nothing
// anywhere reports an error.
$known_font_sizes = array();
foreach ( $theme['settings']['typography']['fontSizes'] ?? array() as $fs ) { $known_font_sizes[] = $fs['slug']; }
$known_letter_spacing = array_keys( $theme['settings']['custom']['letterSpacing'] ?? array() );
$known_line_height    = array_keys( $theme['settings']['custom']['lineHeight'] ?? array() );
ok( count( $known_font_sizes ) > 5 && count( $known_letter_spacing ) > 1,
	'the reference vocabularies resolved from theme.json (' . count( $known_font_sizes ) . ' font sizes, '
	. count( $known_letter_spacing ) . ' letter-spacings) - empty ones would make every check below vacuous' );

/**
 * Does a `var:preset|font-size|x` / `var:custom|letter-spacing|x` reference
 * name something that exists? Returns true for a non-reference (a keyword
 * value like `uppercase` is checked elsewhere).
 */
$resolves = static function ( $val ) use ( $known_font_sizes, $known_letter_spacing, $known_line_height ) {
	if ( 0 !== strpos( (string) $val, 'var:' ) ) { return true; }
	if ( preg_match( '#^var:preset\|font-size\|(.+)$#', (string) $val, $m ) ) {
		return in_array( $m[1], $known_font_sizes, true );
	}
	if ( preg_match( '#^var:custom\|letter-spacing\|(.+)$#', (string) $val, $m ) ) {
		return in_array( $m[1], $known_letter_spacing, true );
	}
	if ( preg_match( '#^var:custom\|line-height\|(.+)$#', (string) $val, $m ) ) {
		return in_array( $m[1], $known_line_height, true );
	}
	return true; // a reference shape this suite does not model yet
};

// EVERY file on disk, listed or not. The block's own typography and any
// element's (a variation may style `elements.cite` etc.) are both checked.
foreach ( $variation_files as $path ) {
	$name = basename( $path, '.json' );
	$v    = json_decode( (string) file_get_contents( $path ), true );
	ok( is_array( $v ), "$name.json parses" );
	if ( ! is_array( $v ) ) { continue; }
	ok( ( $v['slug'] ?? '' ) === $name, "$name slug === $name" );
	$governed = $variations[ $name ]['literals'] ?? array();
	$typo_sets = array( '' => $v['styles']['typography'] ?? array() );
	foreach ( $v['styles']['elements'] ?? array() as $el => $node ) {
		$typo_sets[ "elements.$el." ] = $node['typography'] ?? array();
	}

	foreach ( $typo_sets as $prefix => $typo ) {
		foreach ( $typo as $prop => $val ) {
			// Keyword properties are exempt because 'uppercase' and 'italic' ARE
			// the value; there is no token form of them.
			if ( in_array( $prop, array( 'textTransform', 'fontStyle' ), true ) ) { continue; }
			$key = $prefix . $prop;
			if ( array_key_exists( $key, $governed ) ) {
				ok( $governed[ $key ] === (string) $val,
					"$name.$key is the literal the map governs (got: $val)" );
				continue;
			}
			ok( strpos( (string) $val, 'var:' ) === 0,
				"$name.$key is a token reference, not a literal (got: $val)" );
			ok( $resolves( $val ),
				"$name.$key RESOLVES to something theme.json defines (got: $val) - a phantom slug paints nothing and errors nowhere" );
		}
	}
	// A governed literal that the file no longer carries is a stale entry.
	foreach ( $governed as $key => $lit ) {
		$parts = explode( '.', $key );
		$node  = 'elements' === $parts[0] ? ( $v['styles']['elements'][ $parts[1] ]['typography'] ?? array() ) : ( $v['styles']['typography'] ?? array() );
		$prop  = end( $parts );
		ok( isset( $node[ $prop ] ), "$name.$key: the governed literal is still in the file (a stale entry hides finished work)" );
	}
}

// The listed ones additionally pin their designed intent.
foreach ( $variations as $name => $expect ) {
	$path = "$theme_root/styles/blocks/$name.json";
	ok( file_exists( $path ), "styles/blocks/$name.json exists" );
	if ( ! file_exists( $path ) ) { continue; }
	$v = json_decode( (string) file_get_contents( $path ), true );
	ok( ( $v['title'] ?? '' ) === $expect['title'], "$name title === {$expect['title']}" );
	ok( in_array( $expect['block'], $v['blockTypes'] ?? array(), true ), "$name applies to {$expect['block']}" );
	if ( isset( $expect['fontSize'] ) ) {
		ok( ( $v['styles']['typography']['fontSize'] ?? '' ) === $expect['fontSize'], "$name fontSize is a preset reference" );
	}
}

// 9. The eyebrow pair carries the shared letter-spacing token and uppercase.
//    They share one token, so the 21 eyebrow sites cannot drift apart again.
foreach ( array( 'eyebrow', 'eyebrow-lg' ) as $name ) {
	$path = "$theme_root/styles/blocks/$name.json";
	$v = file_exists( $path ) ? json_decode( file_get_contents( $path ), true ) : array();
	$typo = $v['styles']['typography'] ?? array();
	ok( ( $typo['letterSpacing'] ?? '' ) === 'var:custom|letter-spacing|wide',
		"$name uses the shared letterSpacing.wide token" );
	ok( ( $typo['textTransform'] ?? '' ) === 'uppercase', "$name is uppercase" );
}

// 10. The four block styles the PHP module registered are partials now (#390).
//     The 12.6.0 claim that JSON could not express them was wrong on both
//     counts: a variation's `css` takes `!important` as written and a `& cite`
//     nesting, and `cite` is a theme.json element a variation may carry
//     (schemas.wp.org/wp/7.1, stylesVariationProperties). Inverted, not deleted:
//     the PHP file must stay gone, and each partial must name its block.
ok( ! file_exists( "$theme_root/inc/block-styles.php" ), 'inc/block-styles.php is gone; nothing registers a block style from PHP' );
foreach ( array( 'hairline' => 'core/separator', 'signal' => 'core/quote', 'epigraph' => 'core/quote', 'references' => 'core/list' ) as $name => $block ) {
	$v = json_decode( (string) file_get_contents( "$theme_root/styles/blocks/$name.json" ), true );
	ok( is_array( $v ) && in_array( $block, $v['blockTypes'] ?? array(), true ) && ! empty( $v['styles'] ),
		"block style '$name' is a partial for $block" );
}

// 11. NO UNGOVERNED LITERAL in migrated files.
//
//     Every typography value in a migrated file must be a var(--wp--...)
//     reference, a preset slug, or supplied by a block style variation. A bare
//     length, clamp or keyword is an ungoverned literal.
//
//     UNMIGRATED FILES ARE A DECLARED, SHRINKING EXEMPTION — the same device
//     v12.4.1 used and v12.4.2 removed after exactly one release. The list is
//     printed on every run so it cannot quietly become permanent, and the test
//     fails if a file on it turns out to be already clean (a stale exemption is
//     as much a defect as a missing one).
$exempt = array(
	// EMPTY as of v12.6.0. Every file migrated in the same release that
	// introduced this list, so it never got the chance to become permanent.
	// Kept as a named, empty array rather than deleted: the mechanism is the
	// point, and the next migration should reach for it rather than reinvent it.
);

$typo_keys = array( 'fontSize', 'lineHeight', 'letterSpacing' );
$files     = array();
foreach ( array( 'templates', 'parts', 'patterns' ) as $d ) {
	foreach ( (array) glob( "$theme_root/$d/*" ) as $f ) {
		if ( is_file( $f ) ) { $files[] = $f; }
	}
}

$literals_by_file = array();
foreach ( $files as $f ) {
	$rel = ltrim( str_replace( $theme_root, '', $f ), '/' );
	$src = (string) file_get_contents( $f );
	// Block comments, including self-closing — a `/-->` block carries
	// attributes too, and missing them is how the original census lost the
	// dynamic blocks.
	preg_match_all( '/<!--\s*wp:[a-zA-Z0-9\/-]+\s*(\{.*?\})\s*\/?-->/s', $src, $m );
	foreach ( (array) $m[1] as $raw ) {
		$a = json_decode( $raw, true );
		if ( ! is_array( $a ) ) { continue; }
		$t = isset( $a['style']['typography'] ) ? $a['style']['typography'] : array();
		foreach ( $typo_keys as $k ) {
			if ( ! isset( $t[ $k ] ) ) { continue; }
			$v = (string) $t[ $k ];
			if ( 0 === strpos( $v, 'var(--wp--' ) || 0 === strpos( $v, 'var:' ) ) { continue; }
			$literals_by_file[ $rel ][] = "$k=$v";
		}
	}
}

foreach ( $files as $f ) {
	$rel = ltrim( str_replace( $theme_root, '', $f ), '/' );
	$has = isset( $literals_by_file[ $rel ] );
	if ( in_array( $rel, $exempt, true ) ) {
		// A stale exemption is a defect: it hides the fact that the work is done.
		ok( $has, "EXEMPT (still unmigrated, as declared): $rel" );
		continue;
	}
	ok( ! $has, "no ungoverned typography literal: $rel"
		. ( $has ? ' — found ' . implode( ', ', $literals_by_file[ $rel ] ) : '' ) );
}

echo "\n  -- declared exemptions still standing: " . count( $exempt ) . " file(s) --\n";

// 12. THE ONE DECLARED VISUAL CHANGE. parts/header.html's navigation carried
//     letter-spacing:0.14em against 0.15em at the other twenty sites. It now
//     points at the shared token. Measured before the change: +0.176px per
//     character, ~7px across the nav, against 16px of slack at 1280px and
//     259.9px at 800px. No wrap at any width.
$header = (string) file_get_contents( "$theme_root/parts/header.html" );
ok( false === strpos( $header, '0.14em' ), 'the 0.14em nav drift is gone' );
ok( false !== strpos( $header, 'var(--wp--custom--letter-spacing--wide)' ),
	'the nav now uses the same letter-spacing token as every other eyebrow' );

// 13. NO PHANTOM TOKEN. Every var(--wp--...) reference in block markup must
//     resolve to something theme.json actually defines. A reference to a token
//     that does not exist yields no declaration at all — the browser drops it
//     silently, the element falls back to inherited type, and nothing anywhere
//     reports an error. This is the font-size twin of the phantom COLOR slug
//     that shipped four times before tests/color-slug-integrity.php closed it.
$defined = array();
foreach ( $theme['settings']['typography']['fontSizes'] ?? array() as $fs ) {
	$defined[ 'var(--wp--preset--font-size--' . $fs['slug'] . ')' ] = true;
}
$walk = function ( $node, $prefix ) use ( &$walk, &$defined ) {
	foreach ( (array) $node as $k => $v ) {
		$key = strtolower( preg_replace( '/(?<!^)(?=[A-Z])/', '-', (string) $k ) );
		if ( is_array( $v ) ) {
			$walk( $v, array_merge( $prefix, array( $key ) ) );
		} else {
			$defined[ 'var(--wp--custom--' . implode( '--', array_merge( $prefix, array( $key ) ) ) . ')' ] = true;
		}
	}
};
$walk( $theme['settings']['custom'] ?? array(), array() );

$referenced = array();
foreach ( $files as $f ) {
	$rel = ltrim( str_replace( $theme_root, '', $f ), '/' );
	preg_match_all( '/var\(--wp--(?:preset--font-size|custom)--[a-z0-9-]+\)/', (string) file_get_contents( $f ), $mm );
	foreach ( (array) $mm[0] as $ref ) {
		$referenced[ $ref ][] = $rel;
	}
}
ok( count( $referenced ) > 0, 'templates reference the token layer at all' );
foreach ( $referenced as $ref => $where ) {
	ok( isset( $defined[ $ref ] ), "token resolves: $ref (used in " . implode( ', ', array_unique( $where ) ) . ')' );
}

echo "\n$pass passed, $fail failed\n";
exit( $fail > 0 ? 1 : 0 );
