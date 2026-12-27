<?php
/**
 * Contrast is a rule for every look the theme ships, on its light and on its
 * dark side: 4.5:1 for text, 3:1 for a mark that carries meaning, and 3:1
 * between a link and the text beside it where color alone marks the link.
 *
 * The looks are read from the files by sn_looks(). The site serves one of them,
 * from a saved copy of its colors. No color of today stands here: those are in
 * tests/look-of-today.php. What the stylesheets write on what is measured in
 * tests/front-end-css-contrast.php.
 *
 * Algorithm: WCAG 2.1 SC 1.4.3 (Contrast Minimum). Relative luminance L =
 * 0.2126*R + 0.7152*G + 0.0722*B where each channel is the sRGB-to-linear
 * transform of the 8-bit value / 255. Contrast ratio = (L1 + 0.05) / (L2 + 0.05).
 *
 * @since theme v9.5.0
 */

if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}

// ─── WCAG primitive ────────────────────────────────────────────────

/**
 * Compute WCAG 2.1 relative luminance for an sRGB hex color.
 *
 * @param string $hex Hex color, with or without leading '#'.
 * @return float Luminance in [0.0, 1.0].
 */
function snt_test_relative_luminance( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		// Short form (#abc) → expand to long form (#aabbcc).
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	$r = hexdec( substr( $hex, 0, 2 ) ) / 255;
	$g = hexdec( substr( $hex, 2, 2 ) ) / 255;
	$b = hexdec( substr( $hex, 4, 2 ) ) / 255;

	$r = ( $r <= 0.03928 ) ? $r / 12.92 : pow( ( $r + 0.055 ) / 1.055, 2.4 );
	$g = ( $g <= 0.03928 ) ? $g / 12.92 : pow( ( $g + 0.055 ) / 1.055, 2.4 );
	$b = ( $b <= 0.03928 ) ? $b / 12.92 : pow( ( $b + 0.055 ) / 1.055, 2.4 );

	return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
}

/**
 * Compute WCAG 2.1 contrast ratio between two sRGB hex colors.
 *
 * @param string $hex_a
 * @param string $hex_b
 * @return float Ratio in [1.0, 21.0].
 */
function snt_test_contrast_ratio( $hex_a, $hex_b ) {
	$l1      = snt_test_relative_luminance( $hex_a );
	$l2      = snt_test_relative_luminance( $hex_b );
	$lighter = max( $l1, $l2 );
	$darker  = min( $l1, $l2 );
	return ( $lighter + 0.05 ) / ( $darker + 0.05 );
}

/**
 * Normalise a hex colour to lowercase 6-digit, no '#', so short and long
 * form never read as a difference.
 *
 * @param string $hex
 * @return string
 */
function snt_test_norm_hex( $hex ) {
	$hex = strtolower( ltrim( trim( (string) $hex ), '#' ) );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	return $hex;
}

require_once __DIR__ . '/lib/custom-colors.php';
$looks = sn_looks();

// ─── Load palette from theme.json ──────────────────────────────────

$theme_json_path = __DIR__ . '/../theme.json';
$theme_json      = json_decode( (string) file_get_contents( $theme_json_path ), true );

if ( ! is_array( $theme_json ) ) {
	echo "FATAL: cannot read theme.json at $theme_json_path\n";
	exit( 2 );
}

// ─── Harness ───────────────────────────────────────────────────────
$pass = 0; $fail = 0;

function cb_gte( $actual, $expected, $msg ) {
	global $pass, $fail;
	if ( $actual >= $expected ) {
		$pass++;
		echo "  PASS: $msg (got " . sprintf( '%.2f', $actual ) . ":1)\n";
	} else {
		$fail++;
		echo "  FAIL: $msg (expected >= " . sprintf( '%.2f', $expected ) . ", got " . sprintf( '%.2f', $actual ) . ":1)\n";
	}
}

echo "Contrast in every look, light and dark\n";

// ─── Tests 1 and 2: the pairs of the palette ────────────────────────
echo "\nTest 1: every look keeps its light side light and its dark side dark\n";
// The browser draws scrollbars and form fields light or dark (color-scheme), and
// the film grain darkens one side and lightens the other.
cb_gte( count( $looks ), 4, 'theme.json and a look in styles/ are read, light and dark' );
foreach ( $looks as $label => $look ) {
	$white = snt_test_contrast_ratio( $look['colors']['void'], '#ffffff' );
	$black = snt_test_contrast_ratio( $look['colors']['void'], '#000000' );
	$fits  = $look['dark'] ? $white >= $black : $black >= $white;
	cb_gte( $look['dark'] ? $white : $black, $look['dark'] ? $black : $white, "$label: the ground (void) is " . ( $look['dark'] ? 'nearer to black than to white' : 'nearer to white than to black' )
		. ( $fits ? '' : ( $look['dark'] ? '. This side takes a dark ground: choose a darker void in settings.custom.color.dark' : '. This side takes a light ground: choose a lighter void in settings.color.palette. A dark ground goes in settings.custom.color.dark' ) ) );
}

/** The pairs that the styles make with the names of the palette: text or mark, ground, least contrast, where. */
const PAIRS = array(
	array( 'bone', 'void', 4.5, 'text on the page' ),
	array( 'bone', 'asphalt', 4.5, 'text in a gray box' ),
	array( 'rust', 'void', 4.5, 'quiet text on the page' ),
	array( 'rust', 'asphalt', 4.5, 'quiet text in a gray box' ),
	array( 'blood', 'void', 4.5, 'a link on the page' ),
	array( 'blood', 'asphalt', 4.5, 'a link in a gray box' ),
	array( 'accent-fill-text', 'accent-fill', 4.5, 'text on the accent fill' ),
	array( 'signal', 'void', 3.0, 'dots and marks, never text: see Test 8' ),
	array( 'blood', 'bone', 3.0, 'a link beside text, where color alone marks it' ),
);
/** A pair that is too weak today, and why it is. One that is strong enough again does not belong here. */
const TOO_WEAK = array(
	'high-contrast light: blood on asphalt' => 'a link in the steps list (.sn-pattern-steps-enumerated) or in a correction (.sn-correction) of assets/css/article.css takes the accent on the gray box. The repair changes how these links look, so it is a change of its own',
);
/**
 * Whether a look underlines a link in running text at rest, so that color is not alone. Two values
 * make the line: styles.elements.link gives one to every link, in a list or a caption too, and
 * color.link-line is the color of it in a paragraph. It has to be seen on the page and in a gray box.
 */
function cb_link_has_line( array $look, array $styles ) {
	$line = $look['colors']['link-line'];
	return 'underline' === ( $styles['elements']['link']['typography']['textDecoration'] ?? '' ) && 'transparent' !== $line
		&& min( snt_test_contrast_ratio( $line, $look['colors']['void'] ), snt_test_contrast_ratio( $line, $look['colors']['asphalt'] ) ) >= 3.0;
}
$styles_of = static fn( $file ) => json_decode( (string) file_get_contents( __DIR__ . "/../$file" ), true )['styles'] ?? array();
echo "\nTest 2: every pair of the palette can be read in every look\n";
$weak = array();
foreach ( $looks as $label => $look ) {
	foreach ( PAIRS as list( $ink, $ground, $least, $where ) ) {
		$ratio = snt_test_contrast_ratio( $look['colors'][ $ink ], $look['colors'][ $ground ] );
		$pair  = "$label: $ink on $ground";
		if ( $ratio < $least && isset( TOO_WEAK[ $pair ] ) ) {
			$weak[ $pair ] = 1;
			printf( "  KNOWN: %s is %.2f:1: %s\n", $pair, $ratio, TOO_WEAK[ $pair ] );
			continue;
		}
		if ( 'blood on bone' === "$ink on $ground" && cb_link_has_line( $look, array_replace_recursive( $styles_of( 'theme.json' ), $styles_of( $look['file'] ) ) ) ) {
			cb_gte( $ratio, 1.0, "$pair (a link beside text has a line of its own)" );
			continue;
		}
		cb_gte( $ratio, $least, "$pair ($where)" . ( $ratio < $least && 'bone' === $ground ? ', or give links a line: styles.elements.link.typography.textDecoration "underline" and a color.link-line of 3:1' : '' ) );
	}
}
// Planted looks: only the two values together are a line, and only when the line can be seen.
$plain = array( 'colors' => array( 'void' => '#ffffff', 'asphalt' => '#eeeeee', 'link-line' => '#0a0a0a' ) );
$under = array( 'elements' => array( 'link' => array( 'typography' => array( 'textDecoration' => 'underline' ) ) ) );
$faint = array( 'colors' => array( 'link-line' => '#cccccc' ) + $plain['colors'] );
$clear = array( 'colors' => array( 'link-line' => 'transparent' ) + $plain['colors'] );
cb_gte( (int) ( array( true, false, false, false ) === array( cb_link_has_line( $plain, $under ), cb_link_has_line( $plain, array() ), cb_link_has_line( $faint, $under ), cb_link_has_line( $clear, $under ) ) ), 1, 'planted: a link has a line with both values, not with one, a faint or a transparent color' );
$over = array_diff_key( TOO_WEAK, $weak );
if ( array() === $over ) {
	$pass++;
	echo "  PASS: every exception is still needed\n";
} else {
	$fail++;
	echo '  FAIL: an exception is not needed any more: the pair is strong enough now, or its look is gone. Delete in TOO_WEAK of this file the line "' . implode( '" and the line "', array_keys( $over ) ) . "\"\n";
}

// ─── Test 6: the SERVED palette is root or a shipped variation ─────
//
// A look is chosen in the Styles screen, so the served colors can differ from
// theme.json. They have to be those of a look in the files. Requires WP: under
// plain CLI it says SKIP.
echo "\nTest 6: served palette is root or a shipped variation (requires WP)\n";

if ( ! function_exists( 'wp_get_global_stylesheet' ) ) {
	echo "  SKIP: WordPress not loaded — run via `wp eval-file " . basename( __FILE__ ) . "`.\n";
	echo "        The other tests read every look from the files and need no WordPress.\n";
} else {
	$served_css = (string) wp_get_global_stylesheet();
	$served     = array();
	if ( preg_match_all( '/--wp--preset--color--([a-z0-9-]+)\s*:\s*([^;]+);/i', $served_css, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $hit ) {
			$served[ strtolower( $hit[1] ) ] = snt_test_norm_hex( $hit[2] );
		}
	}

	if ( empty( $served ) ) {
		$fail++;
		echo "  FAIL: parsed no --wp--preset--color--* from wp_get_global_stylesheet()\n";
		echo "        (positive-control failure — broken probe, NOT 'no drift')\n";
	} else {
		// Restrict to slugs this theme owns; WP may serve others.
		$colors  = array_column( $theme_json['settings']['color']['palette'], 'color', 'slug' );
		$served  = array_intersect_key( $served, $colors );
		$matched = null;
		foreach ( $looks as $label => $look ) {
			$palette = array_map( 'snt_test_norm_hex', array_intersect_key( $look['colors'], $colors ) );
			if ( ! $look['dark'] && count( $palette ) === count( $served ) && ! array_diff_assoc( $palette, $served ) ) {
				$matched = $label;
				break;
			}
		}

		if ( null !== $matched ) {
			$pass++;
			echo "  PASS: served palette matches a shipped style — ACTIVE STYLE: $matched\n";
		} else {
			$fail++;
			echo "  FAIL: served palette matches NO shipped style — ad-hoc override or stale deploy\n";
			foreach ( $served as $slug => $hex ) {
				$root = isset( $colors[ $slug ] ) ? snt_test_norm_hex( $colors[ $slug ] ) : '(absent)';
				if ( $root !== $hex ) {
					echo "        $slug: served #$hex, root #$root\n";
				}
			}
		}
	}
}

// ─── Test 7: no sub-AA text pairing under ANY shipped palette ──────
//
// Scans the CSS for text on a surface and measures each pair in every look,
// light and dark. Needs no WP.
echo "\nTest 7: no sub-AA text pairing under ANY shipped palette (static)\n";

$css_files = array();
foreach ( array( '/../assets/css', '/../blocks' ) as $rel ) {
	$root_dir = realpath( __DIR__ . $rel );
	if ( ! $root_dir ) {
		continue;
	}
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root_dir ) ) as $file ) {
		if ( $file->isFile() && 'css' === strtolower( $file->getExtension() ) ) {
			$css_files[] = $file->getPathname();
		}
	}
}

if ( empty( $css_files ) ) {
	$fail++;
	echo "  FAIL: found no stylesheets to scan (broken probe, NOT 'no violations')\n";
} else {
	$rules = array();
	foreach ( $css_files as $file ) {
		$css = (string) file_get_contents( $file );
		if ( preg_match_all( '/([^{}]+)\{([^{}]*)\}/s', $css, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $r ) {
				$sel_lines = preg_split( '/\R/', trim( $r[1] ) );
				$rules[]   = array(
					'file' => str_replace( realpath( __DIR__ . '/..' ) . '/', '', $file ),
					'sel'  => trim( (string) end( $sel_lines ) ),
					'body' => $r[2],
				);
			}
		}
	}

	// Surfaces and text are BOTH restricted to pseudo-free rules.
	//
	// Deliberately conservative, and the limitation is the point. State
	// matters: `.x { background: transparent; color: bone }` and
	// `.x:hover { background: blood; color: void }` are two different
	// contexts. An earlier cut of this test stripped `:hover` so it could
	// match more, and promptly paired the hover BACKGROUND with the resting
	// TEXT colour — reporting `.sn-cmdk-trigger` as bone-on-blood when it is
	// actually bone-on-transparent. Correctly modelling cascade and state is
	// a real CSS linter, not a test helper.
	//
	// So: resting state only. It catches the regression class that actually
	// shipped (a surface token changed, or text moved onto a darker fill)
	// with zero false positives. Hover/focus pairings are NOT covered here —
	// they remain a manual review item, noted in docs/ACCESSIBILITY.md.
	$is_plain = function ( $sel ) {
		return false === strpos( $sel, ':' );
	};

	$surfaces = array();
	foreach ( $rules as $r ) {
		if ( ! $is_plain( $r['sel'] ) ) {
			continue;
		}
		if ( ! preg_match( '/background(-color)?:\s*var\(--wp--(?:preset|custom)--color--([a-z0-9-]+)[,)]/', $r['body'], $bg ) ) {
			continue;
		}
		foreach ( explode( ',', $r['sel'] ) as $one ) {
			$one = trim( $one );
			if ( '' !== $one ) {
				$surfaces[ $one ] = $bg[2];
			}
		}
	}

	$palettes = array_map( static fn( $look ) => $look['colors'], $looks );
	echo '  palettes evaluated: ' . implode( ', ', array_keys( $palettes ) ) . "\n";
	echo '  resting-state surfaces: ' . count( $surfaces ) . "\n";

	// Longest first, so a child's own surface beats an ancestor's.
	uksort( $surfaces, function ( $x, $y ) {
		return strlen( $y ) - strlen( $x );
	} );

	$violations = 0;
	foreach ( $rules as $r ) {
		if ( ! $is_plain( $r['sel'] ) ) {
			continue;
		}
		if ( ! preg_match( '/(?<![a-z-])color:\s*var\(--wp--(?:preset|custom)--color--([a-z0-9-]+)[,)]/', $r['body'], $c ) ) {
			continue;
		}

		$bg_slug = null;
		if ( preg_match( '/background(-color)?:\s*var\(--wp--(?:preset|custom)--color--([a-z0-9-]+)[,)]/', $r['body'], $own ) ) {
			$bg_slug = $own[2];
		} else {
			foreach ( $surfaces as $surface => $slug ) {
				if ( $r['sel'] === $surface
					|| 0 === strpos( $r['sel'], $surface . ' ' )
					|| 0 === strpos( $r['sel'], $surface . '-' )
					|| false !== strpos( $r['sel'], ' ' . $surface . ' ' ) ) {
					$bg_slug = $slug;
					break;
				}
			}
		}
		if ( null === $bg_slug || $bg_slug === $c[1] ) {
			continue;
		}

		foreach ( $palettes as $label => $palette ) {
			if ( ! isset( $palette[ $c[1] ], $palette[ $bg_slug ] ) ) {
				continue;
			}
			$ratio = snt_test_contrast_ratio( $palette[ $c[1] ], $palette[ $bg_slug ] );
			if ( $ratio >= 4.5 ) {
				continue;
			}
			$violations++;
			$fail++;
			echo '  FAIL: ' . $c[1] . ' on ' . $bg_slug . ' = ' . sprintf( '%.2f', $ratio ) . ":1 under $label\n";
			echo "        {$r['sel']}  [{$r['file']}]\n";
		}
	}

	if ( 0 === $violations ) {
		$pass++;
		echo '  PASS: every text-on-surface pairing clears AA under all ' . count( $palettes ) . " shipped palettes\n";
	}
}

// ─── Test 8: signal is an OUTLINE colour, never a word ─────────────
//
// The rule the palette now encodes, and the reason v11.7.1's approach was
// wrong. That release darkened signal #ff4c47 -> #bf3935 SO THAT it could
// be text at AA. It worked, and it treated a symptom: the real defect was
// that a 3.29:1 accent was being used for link hover at all.
//
// Reverting to #ff4c47 restores the brand accent AND restores a property
// worth more than the fix: at 3.29:1 the token CANNOT pass as body text,
// so misuse is arithmetically impossible to hide. #bf3935 would have let
// signal-as-text sail through every contrast check forever.
//
// WHY THIS TEST AND NOT TEST 7. Test 7 is resting-state only (a hover
// background paired with resting text produced ~60 false positives, so it
// refuses to model state). Every signal-as-text use in this theme's
// history has been a :hover rule — precisely the shape Test 7 skips. A
// source-level check has no such blind spot: it does not care about state,
// only about whether the token appears after `color:`.
echo "\nTest 8: signal is an outline colour, never a word\n";

$signal_text_uses = array();

// theme.json: any `text` value naming signal, at any depth.
$walk = function ( $node, $path ) use ( &$walk, &$signal_text_uses ) {
	if ( is_array( $node ) ) {
		foreach ( $node as $k => $v ) {
			if ( 'text' === $k && is_string( $v ) && false !== strpos( $v, 'color--signal' ) ) {
				$signal_text_uses[] = "theme.json $path.text";
			}
			$walk( $v, $path . '.' . $k );
		}
	}
};
$walk( $theme_json['styles'] ?? array(), 'styles' );

// Stylesheets: `color:` (never border-color, background-color) naming signal.
foreach ( array( '/../assets/css', '/../blocks' ) as $rel ) {
	$root_dir = realpath( __DIR__ . $rel );
	if ( ! $root_dir ) {
		continue;
	}
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root_dir ) ) as $file ) {
		if ( ! $file->isFile() || 'css' !== strtolower( $file->getExtension() ) ) {
			continue;
		}
		$css = (string) file_get_contents( $file->getPathname() );
		if ( preg_match_all( '/(?<![a-z-])color:\s*var\(\s*--wp--preset--color--signal\s*\)/i', $css, $m ) ) {
			$signal_text_uses[] = basename( $file->getPathname() ) . ' × ' . count( $m[0] );
		}
	}
}

if ( empty( $signal_text_uses ) ) {
	$pass++;
	echo "  PASS: signal is never used as a text colour (backgrounds, borders and fills are fine)\n";
} else {
	$fail++;
	echo "  FAIL: signal used as TEXT in " . count( $signal_text_uses ) . " place(s): the palette asks 3:1 of it, enough for a mark and too little for a word\n";
	foreach ( $signal_text_uses as $where ) {
		echo "        $where\n";
	}
	echo "        Use bone for a link hover. If signal genuinely must be text, the token is wrong, not this test.\n";
}

/* ── The accent fill and the text that stands on it ───────────────────────
 * theme.json names the two (settings.custom.color), and a look can set them.
 * Test 2 measures the pair. Test 7 reads resting states only, so the
 * command-palette trigger is pinned by name: it takes the pair on hover and on
 * focus, in 11px text. */
echo "\nGroup: what fills with the accent takes the text made for it\n";
$cmdk = (string) file_get_contents( __DIR__ . '/../assets/css/command-palette.css' );
// Hover sits behind @media (hover: hover) and focus does not, so each state is looked up on its own.
foreach ( array( 'hover', 'focus-visible' ) as $state ) {
	$block = null;
	$at    = 0;
	while ( ( $at = strpos( $cmdk, '.sn-cmdk-trigger:' . $state, $at ) ) !== false ) {
		$open = strpos( $cmdk, '{', $at );
		$end  = false === $open ? false : strpos( $cmdk, '}', $open );
		if ( false !== $end ) {
			$candidate = substr( $cmdk, $open, $end - $open );
			if ( strpos( $candidate, 'color:' ) !== false ) {
				$block = $candidate;
				break;
			}
		}
		$at += 20;
	}
	cb_gte( (int) ( null !== $block && strpos( $block, 'color: var(--wp--custom--color--accent-fill-text)' ) !== false ), 1,
		"the trigger on $state takes the text made for the fill" );
	cb_gte( (int) ( null !== $block && strpos( $block, 'background: var(--wp--custom--color--accent-fill)' ) !== false ), 1,
		"and stands on the accent fill" );
}
/**
 * Every place in the styles of a design file that sets a text color and a background, with what each state changes.
 * With $ground, the color of the page, a text color without a background is a pair too: it stands on the nearest one
 * above it. A gradient is printed above the background color. The rules in a css key count as well.
 */
function pairs_of_json( array $node, $path, array $above = array(), $ground = null ) {
	$own  = array_map( static fn( $c ) => is_string( $c ) ? $c : (string) json_encode( $c ), array_intersect_key( (array) ( $node['color'] ?? array() ), array( 'text' => 1, 'background' => 1 ) ) );
	$over = $node['background']['gradient'] ?? $node['color']['gradient'] ?? null;
	if ( is_string( $over ) ) { $own['background'] = $over; }
	$pair = $own ? array_merge( str_contains( $path, ' :' ) ? $above : array(), $own ) : array();
	if ( null !== $ground ) {
		$ground = $own['background'] ?? $ground;
		if ( isset( $own['text'] ) ) { $pair = $own + array( 'background' => $ground ); }
	}
	$out  = 2 === count( $pair ) ? array( $path => $pair ) : array();
	foreach ( null === $ground ? array() : preg_split( '/[{}]/', $node['css'] ?? '' ) as $i => $rule ) {
		if ( preg_match( '/(?<![\w-])color:\s*((?:var\(|#)[^;!]+)/', $rule, $text ) ) {
			$out[ "$path css $i" ] = array( 'text' => trim( $text[1] ), 'background' => preg_match( '/background(?:-color)?:\s*([^;!]+)/', $rule, $own_ground ) ? trim( $own_ground[1] ) : $ground );
		}
	}
	foreach ( $node as $key => $child ) {
		if ( is_array( $child ) && 'color' !== $key ) { $out += pairs_of_json( $child, "$path $key", $own, $ground ); }
	}
	return $out;
}
/**
 * The colors a background shows: each color of a gradient, or the background itself.
 * The colors between them are not measured. Two different hues can have a darker one between them.
 */
function colors_of_ground( $ground ) {
	if ( ! preg_match( '/^\s*[a-z-]+-gradient\((.+)\)\s*$/s', $ground, $m ) ) { return array( $ground ); }
	$parts = preg_grep( '/^\s*(?:to |at |from |in |circle|ellipse|closest-|farthest-|[-.\d])/', preg_split( '/,(?![^()]*\))/', $m[1] ), PREG_GREP_INVERT );
	$parts = array_map( static fn( $part ) => preg_replace( array( '/(?:\s+[-.\d]+(?:%|[a-z]+))+$/', '/^transparent$/' ), array( '', 'transparent in a gradient' ), trim( $part ) ), $parts );
	return $parts ? array_values( $parts ) : array( $ground );
}
foreach ( array(
	'#fff'                                                                      => array( '#fff' ),
	'linear-gradient(#000,#222222)'                                             => array( '#000', '#222222' ),
	'linear-gradient(to right, var(--wp--preset--color--void) 0%, #fff 40% 60%)' => array( 'var(--wp--preset--color--void)', '#fff' ),
	'radial-gradient(circle at top, transparent, red 2rem)'                     => array( 'transparent in a gradient', 'red' ),
) as $planted => $want ) {
	cb_gte( (int) ( $want === colors_of_ground( $planted ) ), 1, "planted: the colors of $planted are read" );
}
echo "\nGroup: every pair of theme.json, of the block styles and of a look can be read\n";
$blocks = array();
foreach ( glob( __DIR__ . '/../styles/blocks/*.json' ) as $file ) {
	// The text color of a separator is a line, not text.
	if ( array( 'core/separator' ) === ( json_decode( (string) file_get_contents( $file ), true )['blockTypes'] ?? null ) ) { continue; }
	$blocks += pairs_of_json( $styles_of( 'styles/blocks/' . basename( $file ) ), basename( $file ), array(), 'var:preset|color|void' );
}
foreach ( $looks as $label => $look ) {
	$node  = array_replace_recursive( $styles_of( 'theme.json' ), $styles_of( $look['file'] ) );
	unset( $node['blocks']['core/separator'] ); // Its text color is a line too.
	$pairs = pairs_of_json( $node, 'theme.json', array(), 'var:preset|color|void' ) + $blocks;
	cb_gte( count( $pairs ), 5, "$label: pairs read" );
	$measured = array();
	foreach ( $pairs as $where => $pair ) {
		foreach ( colors_of_ground( $pair['background'] ) as $i => $ground ) { $measured[ $where . ( $i ? " gradient $i" : '' ) ] = array( 'background' => $ground ) + $pair; }
	}
	foreach ( $measured as $where => $pair ) {
		$known = array();
		foreach ( $pair as $key => $color ) {
			// A see-through ground shows the page.
			$color = sn_css_var( 'transparent' === $color ? 'var:preset|color|void' : $color );
			$hex   = snt_test_norm_hex( preg_match( '/^var\(--wp--(?:preset|custom)--color--([\w-]+)\)$/', $color, $m ) ? $look['colors'][ $m[1] ] ?? '' : $color );
			if ( preg_match( '/^[0-9a-f]{6}$/', $hex ) ) {
				$known[] = $hex;
			} else {
				++$fail;
				echo "  FAIL: $label: $where: the $key is \"$color\", which this suite cannot measure. Write it as #rgb, as #rrggbb, as var(--wp--preset--color--...) or as var:preset|color|... with a color of the palette. The background can be transparent, or a gradient of such colors.\n";
			}
		}
		if ( 2 === count( $known ) ) {
			cb_gte( snt_test_contrast_ratio( ...$known ), 4.5, "$label: $where" );
		}
	}
}

/* The plugin draws a share image for each note and page, with the four names of
 * settings.custom.share-image and the light palette. It reads #rgb, #rrggbb and
 * var(--wp--preset--color--...), and draws in its own colors when one of the
 * four is anything else. */
echo "\nGroup: share images can be read in every look\n";
$share_of = static fn( $file ) => json_decode( (string) file_get_contents( dirname( __DIR__ ) . "/$file" ), true )['settings']['custom']['share-image'] ?? array();
foreach ( $looks as $label => $look ) {
	if ( $look['dark'] ) { continue; }
	$share = array();
	foreach ( array_merge( $share_of( 'theme.json' ), $share_of( $look['file'] ) ) as $name => $value ) {
		$share[ $name ] = snt_test_norm_hex( preg_match( '/^var\(--wp--preset--color--([\w-]+)\)$/', $value, $m ) ? $look['colors'][ $m[1] ] ?? '' : $value );
	}
	foreach ( array( 'ground', 'text', 'quiet', 'accent' ) as $name ) {
		cb_gte( (int) preg_match( '/^[0-9a-f]{6}$/', $share[ $name ] ?? '' ), 1, "$label: share-image.$name is a color the plugin can draw" );
		if ( 'ground' !== $name ) { cb_gte( snt_test_contrast_ratio( $share[ $name ] ?? '', $share['ground'] ?? '' ), 4.5, "$label: share-image.$name on share-image.ground" ); }
	}
}

/* WordPress offers every .json file below styles/ as a look, in any folder,
 * unless the file has blockTypes. The checks above measure the looks that
 * sn_looks() reads. A look that sets no color has the colors of
 * theme.json, which are measured. It lies in styles/ or one folder below,
 * where the other suites read its fonts and its lists. */
echo "\nGroup: every look that WordPress offers is measured, if it sets a color\n";
$offered = array( 'theme.json' );
$styles  = realpath( __DIR__ . '/../styles' );
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $styles, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
	$look = (string) file_get_contents( $file );
	$path = 'styles' . substr( $file, strlen( $styles ) );
	if ( 'json' === strtolower( $file->getExtension() ) && ! isset( json_decode( $look, true )['blockTypes'] ) && ( substr_count( $path, '/' ) > 2 || preg_match( '/"(?:color|css|shadow|gradient)"\s*:/', $look ) ) ) {
		$offered[] = $path;
	}
}
$unmeasured = array_diff( $offered, array_column( $looks, 'file' ) );
cb_gte( (int) ( array() === $unmeasured ), 1, 'every look with a color of its own is measured (' . count( $offered ) . ')' . ( $unmeasured ? ', but not ' . implode( ', ', $unmeasured ) . ': a look with colors lies directly in styles/ and is not named root. A palette in it is the full one. A look without colors lies in styles/ or one folder below' : '' ) );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
