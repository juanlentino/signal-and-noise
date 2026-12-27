<?php
require_once __DIR__ . '/lib/components-source.php'; // the component layer, joined (2026-10-31 split)
/**
 * Four block styles (Hairline, Signal, Epigraph, References) are files in
 * styles/blocks/, and what they say reaches the page. Their values of today are in
 * tests/look-of-today.php: a look can change them.
 *
 * The rules checked here:
 *
 *   1. Each file has the form WordPress reads: slug, title, block, schema, known keys.
 *   2. WordPress prints every value of the file. A misspelled key prints nothing and
 *      reports nothing. Each file is compiled the way core compiles it: structured
 *      keys through WP_Theme_JSON::PROPERTIES_METADATA, the `css` key through
 *      process_blocks_custom_css, both as in class-wp-theme-json.php at 7.2.0.
 *      An !important stands only where the cascade needs it.
 *   3. The print rules of References are in assets/css/print.css. Core drops any
 *      `css` part with nested braces, so an at-rule in such a file prints nothing.
 *   4. The source order. Core prints a variation at :root :where(...), specificity
 *      0-1-0, before the theme's own sheets. A later theme rule of equal or higher
 *      specificity on the same property would win, so none may match.
 *   5. The base rule of a separator is in theme.json, where core prints it before
 *      any variation. Its color and its width are names, so they follow the dark
 *      side and a look.
 *   6. Fluid typography leaves the sizes of these files alone.
 *
 * Run from theme root:  php tests/block-styles.php
 */

// SECURITY: CLI / WP-CLI only. Mirrors every other tests/*.php fixture.
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}

require_once __DIR__ . '/lib/css-cascade.php';

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

$root  = dirname( __DIR__ );
$theme = json_decode( (string) file_get_contents( "$root/theme.json" ), true );

$block_of  = array( 'hairline' => 'core/separator', 'signal' => 'core/quote', 'epigraph' => 'core/quote', 'references' => 'core/list' );
$label_of  = array( 'hairline' => 'Hairline', 'signal' => 'Signal', 'epigraph' => 'Epigraph', 'references' => 'References' );
$block_sel = array( 'core/separator' => '.wp-block-separator', 'core/quote' => '.wp-block-quote', 'core/list' => '.wp-block-list' );

// ── Core, read not recalled ────────────────────────────────────────────────
// WP_Theme_JSON::PROPERTIES_METADATA, class-wp-theme-json.php at 7.2.0, without the
// root padding, which only the page has. Order is core's order, which is the emit order.
$properties_metadata = array(
	'aspect-ratio'        => array( 'dimensions', 'aspectRatio' ),
	'background'          => array( 'color', 'gradient' ),
	'background-color'    => array( 'color', 'background' ),
	'background-image'    => array( 'background', 'backgroundImage' ),
	'background-position' => array( 'background', 'backgroundPosition' ),
	'background-repeat'   => array( 'background', 'backgroundRepeat' ),
	'background-size'     => array( 'background', 'backgroundSize' ),
	'background-attachment' => array( 'background', 'backgroundAttachment' ),
	'background-clip'     => array( 'background', 'backgroundClip' ),
	'border-radius'       => array( 'border', 'radius' ),
	'border-top-left-radius'     => array( 'border', 'radius', 'topLeft' ),
	'border-top-right-radius'    => array( 'border', 'radius', 'topRight' ),
	'border-bottom-left-radius'  => array( 'border', 'radius', 'bottomLeft' ),
	'border-bottom-right-radius' => array( 'border', 'radius', 'bottomRight' ),
	'border-color'        => array( 'border', 'color' ),
	'border-width'        => array( 'border', 'width' ),
	'border-style'        => array( 'border', 'style' ),
	'border-top-color'    => array( 'border', 'top', 'color' ),
	'border-top-width'    => array( 'border', 'top', 'width' ),
	'border-top-style'    => array( 'border', 'top', 'style' ),
	'border-right-color'  => array( 'border', 'right', 'color' ),
	'border-right-width'  => array( 'border', 'right', 'width' ),
	'border-right-style'  => array( 'border', 'right', 'style' ),
	'border-bottom-color' => array( 'border', 'bottom', 'color' ),
	'border-bottom-width' => array( 'border', 'bottom', 'width' ),
	'border-bottom-style' => array( 'border', 'bottom', 'style' ),
	'border-left-color'   => array( 'border', 'left', 'color' ),
	'border-left-width'   => array( 'border', 'left', 'width' ),
	'border-left-style'   => array( 'border', 'left', 'style' ),
	'color'               => array( 'color', 'text' ),
	'text-align'          => array( 'typography', 'textAlign' ),
	'column-count'        => array( 'typography', 'textColumns' ),
	'font-family'         => array( 'typography', 'fontFamily' ),
	'font-size'           => array( 'typography', 'fontSize' ),
	'font-style'          => array( 'typography', 'fontStyle' ),
	'font-weight'         => array( 'typography', 'fontWeight' ),
	'letter-spacing'      => array( 'typography', 'letterSpacing' ),
	'line-height'         => array( 'typography', 'lineHeight' ),
	'margin'              => array( 'spacing', 'margin' ),
	'margin-top'          => array( 'spacing', 'margin', 'top' ),
	'margin-right'        => array( 'spacing', 'margin', 'right' ),
	'margin-bottom'       => array( 'spacing', 'margin', 'bottom' ),
	'margin-left'         => array( 'spacing', 'margin', 'left' ),
	'min-height'          => array( 'dimensions', 'minHeight' ),
	'min-width'           => array( 'dimensions', 'minWidth' ),
	'outline-color'       => array( 'outline', 'color' ),
	'outline-offset'      => array( 'outline', 'offset' ),
	'outline-style'       => array( 'outline', 'style' ),
	'outline-width'       => array( 'outline', 'width' ),
	'padding'             => array( 'spacing', 'padding' ),
	'padding-top'         => array( 'spacing', 'padding', 'top' ),
	'padding-right'       => array( 'spacing', 'padding', 'right' ),
	'padding-bottom'      => array( 'spacing', 'padding', 'bottom' ),
	'padding-left'        => array( 'spacing', 'padding', 'left' ),
	'text-decoration'     => array( 'typography', 'textDecoration' ),
	'text-shadow'         => array( 'typography', 'textShadow' ),
	'text-transform'      => array( 'typography', 'textTransform' ),
	'text-indent'         => array( 'typography', 'textIndent' ),
	'filter'              => array( 'filter', 'duotone' ),
	'box-shadow'          => array( 'shadow' ),
	'height'              => array( 'dimensions', 'height' ),
	'width'               => array( 'dimensions', 'width' ),
	'writing-mode'        => array( 'typography', 'writingMode' ),
);

// The keys a variation may carry, from schemas.wp.org/wp/7.2/theme.json
// definitions.stylesVariationProperties (stylesProperties + elements + blocks;
// the @mobile and @tablet keys are left out on purpose), and the elements
// stylesElementsPropertiesComplete names (7.2 adds label, as WP_Theme_JSON::ELEMENTS does).
$variation_keys = array( 'background', 'border', 'color', 'css', 'dimensions', 'filter', 'outline', 'shadow', 'spacing', 'typography', 'elements', 'blocks' );
$element_names  = array( 'button', 'link', 'heading', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'caption', 'cite', 'select', 'textInput', 'label' );

// WP_Theme_JSON::VALID_ELEMENT_PSEUDO_SELECTORS, 7.2.0: the states an element can have.
$element_states              = array_fill_keys( array( 'link', 'button' ), array( ':link', ':any-link', ':visited', ':hover', ':focus', ':focus-visible', ':active' ) );
$element_states['textInput'] = array( ':required', ':user-valid', ':user-invalid', ':focus', ':focus-visible', '::placeholder' );
$element_states['select']    = array( ':hover', ':focus', ':focus-visible', ':active' );

/**
 * WP_Theme_JSON::compute_style_properties, the part a partial exercises:
 * walk the property map, skip missing values and array values (longhands
 * carry those), keep "0" (numeric), convert the var: form the way
 * convert_custom_properties does. Returns [ [name, value], ... ] in emit order.
 */
function sn_bs_compute( $node, $map ) {
	$out = array();
	foreach ( $map as $prop => $path ) {
		$v = $node;
		foreach ( $path as $k ) {
			if ( ! is_array( $v ) || ! array_key_exists( $k, $v ) ) { $v = ''; break; }
			$v = $v[ $k ];
		}
		if ( ( '' === $v || null === $v ) || is_array( $v ) ) { continue; }
		if ( empty( $v ) && ! is_numeric( $v ) ) { continue; }
		$v = (string) $v;
		if ( 0 === strpos( $v, 'var:' ) ) {
			$v = 'var(--wp--' . str_replace( '|', '--', substr( $v, 4 ) ) . ')';
		}
		$out[] = array( $prop, $v );
	}
	return $out;
}

/**
 * WP_Theme_JSON::process_blocks_custom_css (7.2.0), verbatim apart from the two
 * selector helpers, which the single-selector case reduces to concatenation.
 * Returns the emitted CSS string.
 */
function sn_bs_process_custom_css( $css, $selector ) {
	$processed_css = '';
	if ( empty( $css ) || ! is_string( $css ) ) { return $processed_css; }
	$parts = explode( '&', $css );
	foreach ( $parts as $part ) {
		if ( empty( $part ) ) { continue; }
		$is_root_css = ( ! str_contains( $part, '{' ) );
		if ( $is_root_css ) {
			$processed_css .= ':root :where(' . trim( $selector ) . '){' . trim( $part ) . '}';
		} else {
			$part = explode( '{', str_replace( '}', '', $part ) );
			if ( count( $part ) !== 2 ) { continue; }
			$nested_selector = $part[0];
			$css_value       = $part[1];
			$matches            = array();
			$has_pseudo_element = preg_match( '/([>+~\s]*::[a-zA-Z-]+)/', $nested_selector, $matches );
			$pseudo_part        = $has_pseudo_element ? $matches[1] : '';
			$nested_selector    = $has_pseudo_element ? str_replace( $pseudo_part, '', $nested_selector ) : $nested_selector;
			$part_selector  = str_starts_with( $nested_selector, ' ' )
				? $selector . ' ' . trim( $nested_selector )
				: $selector . $nested_selector;
			$final_selector = ":root :where($part_selector)$pseudo_part";
			$processed_css .= $final_selector . '{' . trim( $css_value ) . '}';
		}
	}
	return $processed_css;
}

/** "sel{a:b;c:d}sel2{...}" to [ sel => [ [a,b], [c,d] ], ... ], in source order. */
function sn_bs_rules( $css ) {
	$out = array();
	preg_match_all( '/([^{}]+)\{([^{}]*)\}/', $css, $m, PREG_SET_ORDER );
	foreach ( $m as $r ) {
		$sel = trim( $r[1] );
		foreach ( explode( ';', $r[2] ) as $d ) {
			if ( false === strpos( $d, ':' ) ) { continue; }
			list( $p, $v ) = explode( ':', $d, 2 );
			$out[ $sel ][] = array( trim( $p ), trim( $v ) );
		}
	}
	return $out;
}

/**
 * Longhand expansion, last declaration wins. sn_css_expand (tests/lib) does
 * margin and padding; border, border-<side>, border-width/style/color and
 * margin-block are added here. margin-block is read as top+bottom, the
 * horizontal-tb mapping, which is the only writing mode the theme sets.
 */
function sn_bs_expand( $decls ) {
	$sides = array( 'top', 'right', 'bottom', 'left' );
	$map   = array();
	foreach ( $decls as $d ) {
		list( $p, $v ) = $d;
		$imp = ( false !== strpos( $v, '!important' ) ) ? ' !important' : '';
		$bare = trim( str_replace( '!important', '', $v ) );
		$set = array();
		if ( 'margin-block' === $p ) {
			$set = array( 'margin-top' => $v, 'margin-bottom' => $v );
		} elseif ( preg_match( '/^border(?:-(top|right|bottom|left))?$/', $p, $bm ) ) {
			// border / border-<side>: width style color, in any order; `0` alone is width 0.
			$w = '0'; $s = 'none'; $c = 'currentcolor';
			foreach ( preg_split( '/\s+(?![^(]*\))/', $bare ) as $tok ) {
				if ( preg_match( '/^(none|hidden|solid|dashed|dotted|double|groove|ridge|inset|outset)$/', $tok ) ) { $s = $tok; }
				elseif ( preg_match( '/^(\d|\.\d|thin|medium|thick|var\(--wp--custom--line--)/', $tok ) ) { $w = $tok; }
				elseif ( '' !== $tok ) { $c = $tok; }
			}
			$for = isset( $bm[1] ) && '' !== $bm[1] ? array( $bm[1] ) : $sides;
			foreach ( $for as $side ) {
				$set[ "border-$side-width" ] = $w . $imp;
				$set[ "border-$side-style" ] = $s . $imp;
				$set[ "border-$side-color" ] = $c . $imp;
			}
		} elseif ( preg_match( '/^border-(width|style|color)$/', $p, $bm ) ) {
			foreach ( $sides as $side ) { $set[ "border-$side-{$bm[1]}" ] = $v; }
		} else {
			$set = sn_css_expand( $p, $v );
		}
		foreach ( $set as $k => $val ) { $map[ $k ] = $val; }
	}
	ksort( $map );
	return $map;
}

/**
 * The keys of a block style with a value that core prints nowhere: no property has that
 * path, or the value is empty. Each state of an element is a node of its own. A state has no
 * css key, and a duotone is printed for the block alone. The space between blocks and a
 * gradient under "background" go another way in core. The key "blocks" is not read here.
 */
function sn_bs_unprinted( $node, $map, $states, $path = array() ) {
	$out = array();
	foreach ( $node as $key => $value ) {
		$at = array_merge( $path, array( $key ) );
		if ( array( 'blocks' ) === $at ) { continue; }
		$value = $value['ref'] ?? $value['url'] ?? $value; // A value taken from another place, or the address of a picture.
		if ( is_array( $value ) ) { $out = array_merge( $out, sn_bs_unprinted( $value, $map, $states, $at ) ); continue; }
		$in_element = 'elements' === $at[0];
		$in_state   = $in_element && in_array( $at[2] ?? '', $states[ $at[1] ] ?? array(), true );
		$property   = array_slice( $at, $in_element ? ( $in_state ? 3 : 2 ) : 0 );
		$map_here   = array_merge( $map, array( array( 'spacing', 'blockGap' ), array( 'background', 'gradient' ) ), $in_state ? array() : array( array( 'css' ) ) );
		if ( $in_element ) { unset( $map_here['filter'] ); }
		if ( ! in_array( $property, $map_here, true ) || '' === (string) $value ) { $out[] = implode( '.', $at ); }
	}
	return $out;
}

echo "Block styles in styles/blocks/\n\n";

// ── Group 1: the PHP module is gone, the partials exist ───────────────────
echo "Group 1: the registration moved\n";
ok( ! file_exists( "$root/inc/block-styles.php" ), 'inc/block-styles.php no longer exists' );
$php_calls = 0;
foreach ( array_merge( (array) glob( "$root/inc/*.php" ), array( "$root/functions.php" ) ) as $f ) {
	$php_calls += preg_match_all( '/\bregister_block_style\s*\(/', (string) file_get_contents( $f ) );
}
ok( 0 === $php_calls, "no register_block_style() call in inc/*.php or functions.php (found $php_calls)" );
ok( false === strpos( (string) file_get_contents( "$root/functions.php" ), 'block-styles.php' ), 'functions.php does not require the deleted module' );

$partials = array();
foreach ( $block_of as $slug => $block ) {
	$path = "$root/styles/blocks/$slug.json";
	ok( file_exists( $path ), "styles/blocks/$slug.json exists" );
	$v = file_exists( $path ) ? json_decode( (string) file_get_contents( $path ), true ) : null;
	ok( is_array( $v ), "$slug.json parses" );
	if ( ! is_array( $v ) ) { continue; }
	$partials[ $slug ] = $v;
	ok( ( $v['slug'] ?? '' ) === $slug, "$slug: slug equals the basename" );
	ok( ( $v['title'] ?? '' ) === $label_of[ $slug ], "$slug: title is {$label_of[ $slug ]}" );
	ok( ( $v['blockTypes'] ?? array() ) === array( $block_of[ $slug ] ), "$slug: blockTypes names {$block_of[ $slug ]} and nothing else" );
	ok( 3 === ( $v['version'] ?? 0 ), "$slug: version 3" );
	ok( array() === array_diff( array_keys( $v['styles'] ?? array() ), $variation_keys ),
		"$slug: every styles key is one the 7.2 schema names for a variation (" . implode( ', ', array_keys( $v['styles'] ?? array() ) ) . ')' );
	foreach ( array_keys( $v['styles']['elements'] ?? array() ) as $el ) {
		ok( in_array( $el, $element_names, true ), "$slug: element '$el' is a theme.json element" );
	}
	ok( ! isset( $v['isDefault'] ) && ! isset( $v['styles']['isDefault'] ), "$slug: opt-in, no default flag" );
}

// Every partial (the three typography ones too) pins its schema to the same
// version as theme.json, not to trunk.
$want_schema = $theme['$schema'] ?? '';
ok( 'https://schemas.wp.org/wp/7.2/theme.json' === $want_schema, 'theme.json pins the 7.2 schema (guard: the comparison below has a fixed target)' );
foreach ( (array) glob( "$root/styles/blocks/*.json" ) as $f ) {
	$j = json_decode( (string) file_get_contents( $f ), true );
	ok( ( $j['$schema'] ?? '' ) === $want_schema, basename( $f ) . ' carries the same $schema as theme.json' );
}
$hc = json_decode( (string) file_get_contents( "$root/styles/high-contrast.json" ), true );
ok( ( $hc['$schema'] ?? '' ) === $want_schema, 'styles/high-contrast.json carries the same $schema as theme.json' );

// ── Group 2: every value of the file is printed ───────────────────────────
echo "\nGroup 2: WordPress prints every value of the file\n";
foreach ( array(
	'{"color":{"gradient":"linear-gradient(#000,#222)"}}'                    => true,
	'{"background":{"backgroundImage":{"url":"file:./assets/a.png"}}}'       => true,
	'{"elements":{"link":{":hover":{"color":{"text":"#fff"}}}}}'             => true,
	'{"elements":{"link":{":hover":{"color":{"txet":"#fff"}}}}}'             => false,
	'{"elements":{"link":{":hovered":{"color":{"text":"#fff"}}}}}'           => false,
	'{"elements":{"cite":{":hover":{"color":{"text":"#fff"}}}}}'             => false,
	'{"elements":{"link":{":hover":{"css":"opacity:1"}}}}'                   => false,
	'{"elements":{"link":{"css":"opacity:1"}}}'                              => true,
	'{"elements":{"cite":{"filter":{"duotone":"none"}}}}'                    => false,
	'{"color":{"text":""}}'                                                  => false,
) as $planted => $fits ) {
	ok( $fits === ( array() === sn_bs_unprinted( json_decode( $planted, true ), $properties_metadata, $element_states ) ), "planted: $planted is " . ( $fits ? 'accepted' : 'refused' ) );
}
$new_css = array(); // slug => the CSS core emits, by selector role
foreach ( $partials as $slug => $v ) {
	$styles = $v['styles'];
	$sel    = $block_sel[ $block_of[ $slug ] ] . ".is-style-$slug";

	// Root: structured declarations, then the css key, each at :root :where(sel).
	$root_decls = sn_bs_compute( $styles, $properties_metadata );
	$root_css   = sn_bs_process_custom_css( $styles['css'] ?? '', $sel );
	$new_rules  = array();
	foreach ( $root_decls as $d ) { $new_rules[ $sel ][] = $d; }
	foreach ( sn_bs_rules( $root_css ) as $s => $ds ) {
		// :root :where(X) -> X, so the two sides key alike.
		$plain = preg_replace( '/^:root :where\((.*)\)$/', '$1', $s );
		foreach ( $ds as $d ) { $new_rules[ $plain ][] = $d; }
	}
	// Elements: core scopes each under the variation's instance class; keyed
	// here as "<sel> <element>" the way the PHP string wrote it.
	foreach ( $styles['elements'] ?? array() as $el => $node ) {
		foreach ( sn_bs_compute( $node, $properties_metadata ) as $d ) { $new_rules[ "$sel $el" ][] = $d; }
		foreach ( sn_bs_rules( sn_bs_process_custom_css( $node['css'] ?? '', "$sel $el" ) ) as $s => $ds ) {
			$plain = preg_replace( '/^:root :where\((.*)\)$/', '$1', $s );
			foreach ( $ds as $d ) { $new_rules[ $plain ][] = $d; }
		}
	}

	$lost = sn_bs_unprinted( $styles, $properties_metadata, $element_states );
	ok( array() === $lost, "$slug: WordPress prints every value" . ( $lost ? ', but not ' . implode( ', ', $lost ) . ": look for an empty value, a misspelled key or a state that the element does not have in styles/blocks/$slug.json" : '' ) );
	foreach ( array( '' => $styles ) + ( $styles['elements'] ?? array() ) as $el => $node ) {
		$lost = array_filter( explode( '&', $node['css'] ?? '' ), static fn( $part ) => '' !== trim( $part ) && ! sn_bs_rules( sn_bs_process_custom_css( $part, $sel ) ) );
		ok( array() === $lost, "$slug" . ( $el ? " $el" : '' ) . ': WordPress prints each part of its css key' . ( $lost ? ', but not "&' . implode( '", "&', $lost ) . '": it drops a part with braces inside braces' : '' ) );
	}
	$new_css[ $slug ] = $new_rules;
}

// !important stands only where the cascade needs it: a margin-left of the
// Epigraph, of any length, against the constrained layout's `margin-left: auto !important`,
// also 0-1-0, also in global-styles, which core prints before any variation.
foreach ( $partials as $slug => $v ) {
	$imp = preg_match_all( '/!important/', json_encode( $v ) );
	if ( 'epigraph' === $slug ) {
		$left  = preg_match_all( '/(?<![\w-])margin-left:[^;{}]*/', $v['styles']['css'] ?? '', $m ) ? $m[0] : array();
		$right = $imp === count( $left ) && count( $left ) === count( preg_grep( '/!important$/', $left ) ) && ! isset( $v['styles']['spacing']['margin']['left'] );
		ok( $right, 'epigraph: !important stands on margin-left and on nothing else' . ( $right ? '' : '. The layout of a page sets margin-left with !important: write "margin-left:2rem !important" in the css key, or leave margin-left out, and write no other !important' ) );
	} else {
		ok( 0 === $imp, "$slug: no !important anywhere" );
	}
}

echo "\nGroup 3: the print rules of References are in print.css\n";
$print = (string) file_get_contents( "$root/assets/css/print.css" );
$print = preg_replace( '~/\*.*?\*/~s', '', $print );
$print_rules = sn_bs_rules( $print );
$want_print = sn_bs_rules( '.wp-block-list.is-style-references li{break-inside:avoid;}.wp-block-list.is-style-references li a[href]::after{content:" (" attr(href) ")";font-size:0.85em;color:var(--wp--preset--color--rust);word-break:break-all;}' );
foreach ( $want_print as $s => $ds ) {
	$o = sn_bs_expand( $ds );
	$n = sn_bs_expand( $print_rules[ $s ] ?? array() );
	ok( isset( $print_rules[ $s ] ) && $o === $n, "print.css carries `$s` with the same " . count( $o ) . ' declarations' );
}
foreach ( $partials as $slug => $v ) {
	$all_css = json_encode( $v );
	ok( false === strpos( $all_css, '@media' ) && false === strpos( $all_css, '@' ),
		"$slug: no at-rule inside a css key (core drops any part with nested braces)" );
}
$enq = (string) file_get_contents( "$root/inc/assets-frontend.php" );
ok( 1 === preg_match( "/'sn-print',.*?'print'\s*\)/s", $enq ), 'print.css is still enqueued with media=print' );

// ── Group 4: THE SOURCE-ORDER PIN ─────────────────────────────────────────
echo "\nGroup 4: no theme sheet re-paints a variation's property at 0-1-0 or above\n";
// The styled elements as they sit on a Note: body > main.sn-note-single >
// div.wp-block-post-content (templates/single.html) > the block.
$seed = array(
	array( 'body', array( 'single-post' ) ),
	array( 'main', array( 'wp-block-group', 'sn-note-single', 'is-layout-constrained' ) ),
	array( 'div', array( 'entry-content', 'wp-block-post-content', 'is-layout-constrained' ) ),
);
$targets = array(
	'hairline'   => array( array( 'hr', array( 'wp-block-separator', 'is-style-hairline' ) ) ),
	'signal'     => array( array( 'blockquote', array( 'wp-block-quote', 'is-style-signal' ) ), array( 'cite', array() ) ),
	'epigraph'   => array( array( 'blockquote', array( 'wp-block-quote', 'is-style-epigraph' ) ), array( 'cite', array() ) ),
	'references' => array( array( 'ul', array( 'wp-block-list', 'is-style-references' ) ), array( 'li', array() ), array( 'a', array() ) ),
);
$screen = sn_css_harvest_rules( $root );
ok( count( $screen ) > 500, 'harvested ' . count( $screen ) . ' screen rules from assets/css/ (guard: the sweep has subjects)' );
$examined = 0; $skipped = array();
foreach ( $targets as $slug => $chain_tail ) {
	$rules = $new_css[ $slug ] ?? array();
	$sel   = $block_sel[ $block_of[ $slug ] ] . ".is-style-$slug";
	$chain = $seed;
	foreach ( $chain_tail as $i => $node ) {
		$chain[] = $node;
		// The variation rule that paints THIS element: the root for the block,
		// "<sel> <tag>" (or "<sel> li a") for the descendants.
		$key = 0 === $i ? $sel : $sel . ' ' . implode( ' ', array_map( function ( $n ) { return $n[0]; }, array_slice( $chain_tail, 1, $i ) ) );
		if ( ! isset( $rules[ $key ] ) ) { continue; }
		$props = array_keys( sn_bs_expand( $rules[ $key ] ) );
		$fights = array();
		foreach ( $screen as $r ) {
			if ( 'screen' !== $r['media'] && false === strpos( $r['media'], 'min-width' ) && false === strpos( $r['media'], 'max-width' ) ) { continue; }
			$m = sn_css_selector_matches( $r['sel'], $chain );
			if ( null === $m ) {
				if ( preg_match( '/is-style-|wp-block-(separator|quote|list)\b|\bcite\b/', $r['sel'] ) ) { $skipped[] = $r['sheet'] . ':' . $r['line'] . ' ' . $r['sel']; }
				continue;
			}
			if ( ! $m ) { continue; }
			$examined++;
			$spec = sn_css_specificity( $r['sel'] );
			if ( $spec[0] === 0 && $spec[1] === 0 ) { continue; } // below 0-1-0: the variation wins on specificity
			$theirs = array();
			foreach ( $r['decls'] as $p => $v ) { $theirs = array_merge( $theirs, array_keys( sn_bs_expand( array( array( $p, $v ) ) ) ) ); }
			$shared = array_intersect( $props, $theirs );
			if ( $shared ) { $fights[] = $r['sheet'] . ':' . $r['line'] . ' ' . $r['sel'] . ' {' . implode( ', ', $shared ) . '}'; }
		}
		ok( array() === $fights, "$slug: `$key` is not re-painted by a later theme rule at 0-1-0 or above" . ( $fights ? ' (' . implode( '; ', $fights ) . ')' : '' ) );
	}
}
ok( $examined > 0, "the sweep matched $examined rule/element pairs (guard: a zero here would make Group 4 vacuous)" );
echo '  skipped (selectors the resolver cannot judge, listed so the silence is honest): ' . ( $skipped ? implode( '; ', array_unique( $skipped ) ) : 'none' ) . "\n";

// ── Group 5: THE BASE RULE lives in theme.json now ────────────────────────
echo "\nGroup 5: the separator base rule is theme.json's, printed before any variation\n";
$sep = $theme['styles']['blocks']['core/separator'] ?? array();
// tests/theme-json-names.php checks that theme.json sets the names. The values of today are in tests/look-of-today.php.
// A separator is one line, so its top border alone draws it too, as in the Hairline style.
$line = ( $sep['border']['top'] ?? array() ) + ( $sep['border'] ?? array() );
foreach ( array( 'border.color' => $line['color'] ?? '', 'border.width' => $line['width'] ?? '' ) + ( isset( $sep['color']['text'] ) ? array( 'color.text' => $sep['color']['text'] ) : array() ) as $key => $value ) {
	$named = 1 === preg_match( '/^var(?::|\(--wp--)(?:preset|custom)\b/', $value );
	ok( $named, "theme.json core/separator: $key is a name" . ( $named ? " ($value)" : ", not \"$value\". Write var(--wp--...) with a color or a line of theme.json" ) );
}
ok( false === strpos( json_encode( $sep ), '!important' ), 'theme.json core/separator: no !important' );
$components = preg_replace( '~/\*.*?\*/~s', '', snt_components_source() );
ok( 0 === preg_match( '/(^|[\s,}])\.wp-block-separator\s*[{,]/m', $components ), 'components.css has no .wp-block-separator rule' );
$article = (string) file_get_contents( "$root/assets/css/article.css" );
preg_match( '/\.sn-post-closing__rule\s*\{([^}]*)\}/s', $article, $cm );
ok( isset( $cm[1] ) && false === strpos( $cm[1], '!important' ), '.sn-post-closing__rule carries no !important (nothing important is left to fight)' );
ok( isset( $cm[1] ) && 1 === preg_match( '/border-top:\s*var\(--wp--custom--line--thin\) solid var\(--wp--custom--color--line-strong\)/', $cm[1] ) && 1 === preg_match( '/opacity:\s*1\b/', $cm[1] ),
	'.sn-post-closing__rule still paints the color of a strong line at full opacity (#320), now by source order' );
// The theme's sheets print after global-styles: both are enqueued on
// wp_enqueue_scripts at the default priority, and core hooks its callback
// first (default-filters.php loads before functions.php).
ok( 1 === preg_match( "/add_action\(\s*'wp_enqueue_scripts',\s*function\(\)\s*\{[^}]*'sn-styles'/s", $enq ), 'sn-styles is enqueued on wp_enqueue_scripts at the default priority, after core enqueues global-styles' );

// ── Group 6: fluid typography cannot re-derive a partial's font size ──────
echo "\nGroup 6: fluid typography leaves these sizes alone\n";
ok( ! empty( $theme['settings']['typography']['fluid'] ), 'theme.json has fluid typography on (guard: the check below is live)' );
foreach ( $partials as $slug => $v ) {
	$sizes = array();
	if ( isset( $v['styles']['typography']['fontSize'] ) ) { $sizes[ $slug ] = $v['styles']['typography']['fontSize']; }
	foreach ( $v['styles']['elements'] ?? array() as $el => $node ) {
		if ( isset( $node['typography']['fontSize'] ) ) { $sizes[ "$slug $el" ] = $node['typography']['fontSize']; }
	}
	foreach ( $sizes as $where => $size ) {
		// wp_get_typography_value_and_unit() bails on anything but <number><unit>;
		// a bare rem or px above 14px would ship as a clamp() (archive, 12.6.0).
		ok( 0 === preg_match( '/^(\d*\.?\d+)([a-zA-Z]+|%)$/', $size ), "$where: font-size `$size` is not a value fluid typography can coerce" );
	}
}

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
