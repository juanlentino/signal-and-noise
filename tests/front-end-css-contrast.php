<?php
/**
 * Tests: every ink/surface pair clears AA in every look, on its light and its dark side.
 *
 * tests/front-end-css-inverts.php closes the LITERAL class and states what it
 * cannot see: a token used in the wrong ROLE passes a literal sweep cleanly.
 * That is this theme's own ink-as-chrome class — v12.0.1 converted the command
 * palette's SURFACES to the panel tokens and left the INK on them behind, so
 * every row went invisible in dark, and it was found by SCREENSHOT.
 *
 * The looks are read from the design files by sn_looks(). The dark side of a
 * look has its dark colors in the place of the light ones, and the dark block
 * of `assets/css/critical.css` gives the panels and the pulse their own.
 *
 * FINDINGS ARE SPLIT BY CAUSE, because the fix differs:
 *   - CONTRAST — the pair is real and below AA. Fix the CSS.
 *   - UNMAPPED — the ink resolves to the SAME colour as the surface this file
 *     assumed (1.00:1). Text is never deliberately invisible, so that is a wrong
 *     ASSUMPTION, not a bug in the design: the element sits on something else.
 *     Fix the map. Merging the two classes would send someone to change a colour
 *     that was never wrong.
 *
 * WHAT THIS CANNOT SEE: which element sits inside which is a fact about the
 * HTML, not the stylesheet. Anything not declaring its own background and not
 * named in $on_surface is assumed to sit on the page ground. Also invisible:
 * non-text contrast, opacity, blend modes, background images, and reachability
 * — dead CSS is checked and passes.
 *
 * @since 2026-08-20
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { ++$pass; echo "PASS: $m\n"; } else { ++$fail; echo "FAIL: $m\n"; } }
echo "every ink/surface pair clears AA in every look, light and dark\n\n";

$root = realpath( __DIR__ . '/..' );
require_once __DIR__ . '/lib/sn-print-media.php';
require_once __DIR__ . '/lib/custom-colors.php';

// ── colour maths (WCAG 2.x) ────────────────────────────────────────────────
function sn_fecc_rgb( $v ) {
	$v = trim( strtolower( (string) $v ) );
	if ( preg_match( '/^#([0-9a-f]{3})$/', $v, $m ) ) {
		$v = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
	}
	if ( preg_match( '/^#([0-9a-f]{6})$/', $v, $m ) ) {
		return array( hexdec( substr( $m[1], 0, 2 ) ), hexdec( substr( $m[1], 2, 2 ) ), hexdec( substr( $m[1], 4, 2 ) ) );
	}
	if ( preg_match( '/^rgba?\(\s*([0-9]+)[,\s]+([0-9]+)[,\s]+([0-9]+)/', $v, $m ) ) {
		return array( (int) $m[1], (int) $m[2], (int) $m[3] );
	}
	return null;
}
function sn_fecc_lum( $rgb ) {
	$c = array();
	foreach ( $rgb as $ch ) { $s = $ch / 255; $c[] = ( $s <= 0.03928 ) ? $s / 12.92 : pow( ( $s + 0.055 ) / 1.055, 2.4 ); }
	return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
}
function sn_fecc_ratio( $a, $b ) {
	$ra = sn_fecc_rgb( $a ); $rb = sn_fecc_rgb( $b );
	if ( null === $ra || null === $rb ) { return null; }
	$l1 = sn_fecc_lum( $ra ); $l2 = sn_fecc_lum( $rb );
	if ( $l1 < $l2 ) { $t = $l1; $l1 = $l2; $l2 = $t; }
	return ( $l1 + 0.05 ) / ( $l2 + 0.05 );
}
/** A var() resolves to the token when defined, to its FALLBACK when not — as a browser does. */
function sn_fecc_resolve( $value, $tokens, $depth = 0 ) {
	$value = trim( (string) $value );
	if ( $depth > 6 ) { return null; }
	if ( preg_match( '/^var\(\s*(--[a-zA-Z0-9-]+)\s*(?:,\s*(.*))?\)$/s', $value, $m ) ) {
		$name = $m[1];
		$slug = preg_replace( '/^--wp--(preset|custom)--color--/', '', $name );
		if ( isset( $tokens[ $slug ] ) ) { return sn_fecc_resolve( $tokens[ $slug ], $tokens, $depth + 1 ); }
		if ( isset( $tokens[ $name ] ) ) { return sn_fecc_resolve( $tokens[ $name ], $tokens, $depth + 1 ); }
		return isset( $m[2] ) && '' !== trim( $m[2] ) ? sn_fecc_resolve( $m[2], $tokens, $depth + 1 ) : null;
	}
	// The share in a mix can be a name of theme.json, which a look can set.
	$value = (string) preg_replace_callback( '/(?<=\s)var\(--wp--custom--color--([\w-]+-share[\w-]*)\)/', static fn( $m ) => $tokens[ $m[1] ] ?? $m[0], $value );
	// A mix of two solid colors is a solid color. A mix with transparent is not: sn_fecc_alpha() reads that one.
	if ( preg_match( '/^color-mix\(\s*in\s+srgb\s*,\s*(.+?)\s+([\d.]+)%\s*,\s*(.+?)\s*\)$/s', $value, $m ) ) {
		$a = sn_fecc_rgb( sn_fecc_resolve( $m[1], $tokens, $depth + 1 ) );
		$b = sn_fecc_rgb( sn_fecc_resolve( $m[3], $tokens, $depth + 1 ) );
		return $a && $b ? vsprintf( '#%02x%02x%02x', array_map( static fn( $x, $y ) => (int) round( ( $x * $m[2] + $y * ( 100 - $m[2] ) ) / 100 ), $a, $b ) ) : null;
	}
	return sn_fecc_rgb( $value ) ? $value : null;
}
/** Flatten to [selector, body], descending into at-rules and CARRYING their condition. */
function sn_fecc_rules( $css ) {
	$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	$out = array(); $n = strlen( $css ); $i = 0; $start = 0;
	while ( $i < $n ) {
		if ( '{' === $css[ $i ] ) {
			$sel = trim( substr( $css, $start, $i - $start ) );
			$depth = 0;
			for ( $j = $i; $j < $n; $j++ ) {
				if ( '{' === $css[ $j ] ) { ++$depth; }
				if ( '}' === $css[ $j ] ) { --$depth; if ( 0 === $depth ) { break; } }
			}
			$body = substr( $css, $i + 1, $j - $i - 1 );
			if ( '' !== $sel && '@' === $sel[0] ) {
				foreach ( sn_fecc_rules( $body ) as $inner ) { $out[] = array( $sel . ' ' . $inner[0], $inner[1] ); }
			} else {
				$out[] = array( $sel, $body );
			}
			$i = $j + 1; $start = $i; continue;
		}
		++$i;
	}
	return $out;
}
function sn_fecc_decls( $body ) {
	$out = array();
	foreach ( explode( ';', (string) $body ) as $d ) {
		$at = strpos( $d, ':' );
		if ( false === $at ) { continue; }
		// `!important` is cascade weight, not part of the value. Left on, it
		// makes every declaration carrying it unresolvable — and an unresolvable
		// pair is one nobody measured.
		$val = trim( preg_replace( '/\s*!\s*important\s*$/i', '', trim( substr( $d, $at + 1 ) ) ) );
		$out[ strtolower( trim( substr( $d, 0, $at ) ) ) ] = $val;
	}
	return $out;
}
/** The background a named selector paints, read from the stylesheet itself. */
function sn_fecc_bg_of_selector( array $rules, $selector ) {
	foreach ( $rules as $rule ) {
		if ( trim( preg_replace( '/\s+/', ' ', $rule[0] ) ) !== $selector ) { continue; }
		$d  = sn_fecc_decls( $rule[1] );
		$bg = $d['background-color'] ?? ( $d['background'] ?? '' );
		if ( '' !== $bg ) { return $bg; }
	}
	return null;
}

echo "Group: the looks load from the design files\n";
$palettes = array_map( static fn( $look ) => $look['colors'], sn_looks() );
$looks    = count( $palettes );
$dark     = count( preg_grep( '/ dark$/', array_keys( $palettes ) ) );
ok( $dark >= 2 && $looks === 2 * $dark, "theme.json and the looks in styles/ load, each with a light and a dark side ($looks)" );
ok( array() === array_filter( $palettes, static fn( $p ) => count( $p ) < 7 ), 'each side has the seven colors of the palette' );
ok( $palettes['root light']['void'] !== $palettes['root dark']['void'], 'the two sides differ (guard: the same colors twice would pass without a look at the dark side)' );

/** The condition in front of a color-mix() that a custom property holds. */
const SN_FECC_MIX = '@supports (color: color-mix(in srgb, red, blue)) ';

/** The links that stand in a gray box of a note. */
const SN_FECC_GRAY_LINKS = ':where(.wp-block-post-content :is(.sn-pattern-pull-quote, .sn-pull-quote, .is-style-pull-quote, .sn-pattern-compare-columns, .sn-pattern-steps-enumerated, .sn-correction)) a:where(:not(.wp-element-button)), :where(.is-style-signal) a:where(:not(.wp-element-button))';

// ── surfaces that are NOT the page ground ──────────────────────────────────
// Each names the RULE THAT PAINTS the ground, never a colour: a colour here
// would be a second copy of a fact the stylesheet already states, and copies
// drift. Resolved at run time, so a CSS change moves the measurement.
$on_surface = array(
	'.sn-cmdk-input::placeholder'                     => array( array( 'from' => '.sn-cmdk-input' ) ),
	'.sn-cmdk-panel .sn-cmdk-option__label'           => array( array( 'from' => '.sn-cmdk-panel' ) ),
	'.sn-cmdk-panel .sn-cmdk-option__sub'             => array( array( 'from' => '.sn-cmdk-panel' ) ),
	'.sn-cmdk-option.is-active .sn-cmdk-option__label, .sn-cmdk-option.is-active .sn-cmdk-option__sub'
		=> array( array( 'from' => '.sn-cmdk-option.is-active' ) ),
	'.sn-kbdn-title'                                  => array( array( 'from' => '.sn-kbdn-panel' ) ),
	'.sn-kbdn-list dd'                                => array( array( 'from' => '.sn-kbdn-panel' ) ),
	'.sn-kbdn-toggle'                                 => array( array( 'from' => '.sn-kbdn-panel' ) ), // 2026.10: the 2.1.4 off switch's label sits on the panel
	'.sn-kbdn-toggle input'                           => array( array( 'from' => '.sn-kbdn-panel' ) ), // the fill of its checkbox
	'.sn-kbdn-toggle input:focus-visible'             => array( array( 'from' => '.sn-kbdn-panel' ) ), // and the ring around it
	// A link in a gray box of a note.
	SN_FECC_GRAY_LINKS                                => array( array( 'from' => '.wp-block-post-content .sn-pattern-steps-enumerated' ) ),
	// The play mark of a track stands on the button, which each state fills.
	'@media (hover: hover) .sn-disco-track__play:hover .sn-disco-track__icon'
		=> array( array( 'from' => '@media (hover: hover) .sn-disco-track__play:hover' ) ),
	'.sn-disco-track__play:focus-visible .sn-disco-track__icon'
		=> array( array( 'from' => '.sn-disco-track__play:focus-visible, .sn-disco-track__play.is-playing' ) ),
);

$skip_ink = array( 'currentcolor', 'inherit', 'transparent', 'unset', 'initial', 'revert', 'canvas', 'graytext' ); // The last two are colors of the system: tests/forced-colors.php and lang-toggle.php read them.

/**
 * Theme-owned `--sn-*` tokens, per scheme, collected across EVERY stylesheet.
 *
 * NOT per file. `--sn-panel` and its family are declared once in critical.css
 * and consumed in command-palette.css and keyboard-nav.css. Collected per file,
 * those consumers resolve the token to NULL, and a null pair is skipped — so
 * the sweep silently stopped measuring the very surfaces this theme's
 * ink-as-chrome bug lived on, and reported a clean run. Caught by mutation:
 * reintroducing the real v12.0.1 defect produced no finding at all.
 *
 * With $plain, the values of a browser that does not know color-mix().
 */
function sn_fecc_theme_tokens( array $files, $plain = false ) {
	$local = array( 'light' => array(), 'dark' => array() );
	foreach ( $files as $file ) {
		foreach ( sn_fecc_rules( (string) file_get_contents( $file ) ) as $rule ) {
			list( $sel, $body ) = $rule;
			if ( $plain && str_starts_with( $sel, SN_FECC_MIX ) ) { continue; }
			$is_dark = ( false !== strpos( $sel, 'data-theme="dark"' ) ) || ( false !== strpos( str_replace( ' ', '', $sel ), 'prefers-color-scheme:dark' ) );
			if ( false === strpos( $sel, ':root' ) && ! $is_dark ) { continue; }
			foreach ( sn_fecc_decls( $body ) as $p => $v ) {
				if ( 0 === strpos( $p, '--' ) ) { $local[ $is_dark ? 'dark' : 'light' ][ $p ] = $v; }
			}
		}
	}
	return $local;
}

/** @return array{contrast:array,unmapped:array,unresolved:array} */
function sn_fecc_audit( $file, $palettes, $on_surface, $skip_ink, $root, $local ) {
	$rules = sn_fecc_rules( (string) file_get_contents( $file ) );
	$rel   = 'assets/css/' . basename( $file );
	$out   = array( 'contrast' => array(), 'unmapped' => array(), 'unresolved' => array() );

	foreach ( $rules as $rule ) {
		list( $sel, $body ) = $rule;
		if ( false !== strpos( $sel, ':root' ) ) { continue; }
		$flat  = trim( preg_replace( '/\s+/', ' ', $sel ) );
		$decls = sn_fecc_decls( $body );
		$ink   = $decls['color'] ?? '';
		if ( '' === $ink || in_array( strtolower( $ink ), $skip_ink, true ) ) { continue; }

		$own = $decls['background-color'] ?? ( $decls['background'] ?? '' );
		if ( '' !== $own && ( false !== strpos( $own, 'var(' ) || null !== sn_fecc_rgb( $own ) ) ) {
			$surfaces = array( $own );                  // self-contained: no assumption at all
		} elseif ( isset( $on_surface[ $flat ] ) ) {
			$surfaces = $on_surface[ $flat ];           // mapped
		} else {
			$surfaces = array( 'var(--wp--preset--color--void)' ); // assumed page ground
		}

		foreach ( $surfaces as $surface ) {
			if ( is_array( $surface ) && isset( $surface['from'] ) ) {
				$resolved = sn_fecc_bg_of_selector( $rules, $surface['from'] );
				if ( null === $resolved ) {
					$out['contrast'][] = $rel . ' :: ' . $flat . ' :: $on_surface names `' . $surface['from'] . '`, which paints nothing';
					continue;
				}
				$surface = $resolved;
			}
			foreach ( $palettes as $id => $tokens ) {
				$map = array_merge( $tokens, $local['light'], str_ends_with( $id, ' dark' ) ? $local['dark'] : array() );
				$a   = sn_fecc_resolve( $ink, $map );
				$b   = sn_fecc_resolve( $surface, $map );
				if ( null === $a || null === $b ) {
					// A pair this file cannot resolve is a pair it did not
					// measure. Silently skipping is how the sweep reported a
					// clean run over the surfaces the real bug lived on.
					$out['unresolved'][] = sprintf( '%s :: %s [%s] ink=%s surface=%s', $rel, $flat, $id, $ink, $surface );
					continue;
				}
				$r = sn_fecc_ratio( $a, $b );
				if ( null === $r || $r >= 4.5 ) { continue; }
				$line = sprintf( '%s :: %s [%s] %s on %s = %.2f:1', $rel, $flat, $id, $a, $b, $r );
				// Text is never deliberately invisible. 1.00:1 means the ASSUMED
				// surface is wrong, not that a colour is.
				if ( $r < 1.005 ) { $out['unmapped'][] = $line; } else { $out['contrast'][] = $line; }
			}
		}
	}
	return $out;
}


/**
 * Alpha of a colour value: rgba(), or a color-mix() against `transparent`.
 *
 * `color-mix( in srgb, var(--x) 38%, transparent )` is this theme's idiom for a
 * token at partial alpha — five uses before today. Treated as opaque it scores
 * a ratio no reader meets, which is the same error as ignoring rgba()'s alpha.
 */
function sn_fecc_alpha( $value ) {
	$v = trim( (string) $value );
	if ( preg_match( '/^rgba\(\s*[0-9]+[,\s]+[0-9]+[,\s]+[0-9]+[,\s\/]+([0-9.]+)\s*\)$/i', $v, $m ) ) {
		return (float) $m[1];
	}
	if ( preg_match( '/color-mix\(\s*in\s+srgb\s*,(.+?)\s+([0-9.]+)%\s*,\s*transparent\s*\)/i', $v, $m ) ) {
		return ( (float) $m[2] ) / 100;
	}
	return 1.0;
}

/** The colour inside a color-mix(...) against transparent, or the value itself. */
function sn_fecc_base_colour( $value ) {
	if ( preg_match( '/color-mix\(\s*in\s+srgb\s*,(.+?)\s+[0-9.]+%\s*,\s*transparent\s*\)/i', (string) $value, $m ) ) {
		return trim( $m[1] );
	}
	return $value;
}

/** Composite a possibly-translucent colour over an opaque ground: c = a*fg + (1-a)*bg. */
function sn_fecc_over( $value, $surface, $tokens ) {
	$fg = sn_fecc_rgb( sn_fecc_resolve( sn_fecc_base_colour( $value ), $tokens ) );
	$bg = sn_fecc_rgb( $surface );
	if ( null === $fg || null === $bg ) { return null; }
	$a   = sn_fecc_alpha( $value );
	$out = array();
	foreach ( array( 0, 1, 2 ) as $i ) { $out[] = (int) round( $a * $fg[ $i ] + ( 1 - $a ) * $bg[ $i ] ); }
	return 'rgb(' . implode( ', ', $out ) . ')';
}

/**
 * Non-text contrast (WCAG 2.2 1.4.11, 3:1) for the marks that carry MEANING.
 *
 * SCOPE IS DERIVED FROM WHAT THE SELECTOR MEANS, not from a file list:
 *   - every OUTLINE with a colour, because a focus indicator is never
 *     decorative — it is the only thing telling a keyboard user where they are;
 *   - every CARET and every fill of a checkbox (accent-color): the text cursor of a
 *     field without an outline is its focus sign;
 *   - every BORDER on a rule whose selector carries a STATE (:focus, :hover,
 *     .is-active, [aria-current], :target, .is-selected), because 1.4.11 covers
 *     "visual information required to identify components and their states".
 * A plain hairline under a table row is decoration and is not checked — WCAG
 * exempts decoration, and a blanket rule would red every rule in the codebase
 * against a standard that does not apply to it.
 *
 * AN OUTLINE AND A BORDER DO NOT SIT ON THE SAME THING. An outline is drawn
 * OUTSIDE the border edge, so it meets whatever the ancestor painted. A border
 * is drawn over the element's own background (`background-clip` is border-box
 * by default). Using one rule for both is wrong twice over, and the companion
 * plugin shipped exactly that error in its v12.5.0.
 */
function sn_fecc_nontext_audit( $file, $palettes, $on_surface, $root, $local ) {
	$rules = sn_fecc_rules( (string) file_get_contents( $file ) );
	$rel   = 'assets/css/' . basename( $file );
	$out   = array( 'contrast' => array(), 'unresolved' => array(), 'checked' => 0, 'same_as_ground' => 0 );

	// System keywords resolve inside the OS, not the stylesheet. `Highlight` is
	// the forced-colors focus colour; scoring it here would be inventing a value.
	$skip = array( 'none', 'currentcolor', 'inherit', 'transparent', 'unset', 'initial', 'revert', 'highlight', 'canvas', 'canvastext', 'linktext', 'buttontext' );
	$state_re = '/:focus|:hover|\.is-active|\[aria-current|:target|\.is-selected/';

	foreach ( $rules as $rule ) {
		list( $sel, $body ) = $rule;
		if ( false !== strpos( $sel, ':root' ) ) { continue; }
		$flat  = trim( preg_replace( '/\s+/', ' ', $sel ) );
		$decls = sn_fecc_decls( $body );

		$marks = array();
		foreach ( array( 'outline-color', 'outline' ) as $p ) {
			if ( isset( $decls[ $p ] ) ) { $marks[] = array( 'outline', $p, $decls[ $p ] ); break; }
		}
		foreach ( array( 'caret-color', 'accent-color' ) as $p ) {
			if ( isset( $decls[ $p ] ) ) { $marks[] = array( 'inside', $p, $decls[ $p ] ); }
		}
		if ( preg_match( $state_re, $flat ) ) {
			// Every form a border colour can arrive in, including the per-side
			// SHORTHANDS. Listing only `border` and `border-*-color` missed
			// `border-bottom: 2px solid var(--x)` entirely — marks that were
			// never measured and therefore never in the pass they appeared to
			// clear.
			foreach ( array( 'border-color', 'border', 'border-top', 'border-bottom', 'border-left', 'border-right', 'border-top-color', 'border-bottom-color', 'border-left-color', 'border-right-color' ) as $p ) {
				if ( isset( $decls[ $p ] ) ) { $marks[] = array( 'border', $p, $decls[ $p ] ); }
			}
		}
		if ( ! $marks ) { continue; }

		foreach ( $marks as list( $kind, $prop, $raw ) ) {
			// Pull the color out of a shorthand like `2px solid var(--x)`. A thickness that is a name goes first.
			$raw = (string) preg_replace( '/^var\(--wp--custom--(?:line|focus)--\w+\)\s+/', '', $raw );
			if ( preg_match( '/(var\(.*\)|color-mix\(.*\)|#[0-9a-fA-F]{3,8}|rgba?\([^)]*\))/', $raw, $m ) ) {
				$value = $m[1];
			} else {
				$value = trim( (string) preg_replace( '/^[0-9.]+(px|em|rem)\s+\w+\s*/', '', $raw ) );
			}
			if ( in_array( strtolower( trim( $value ) ), $skip, true ) ) { continue; }

			// An outline meets the ancestor ground; a border and a caret meet their own fill.
			$own = $decls['background-color'] ?? ( $decls['background'] ?? '' );
			if ( 'outline' !== $kind && '' !== $own && ( false !== strpos( $own, 'var(' ) || null !== sn_fecc_rgb( $own ) ) ) {
				$surfaces = array( $own );
			} elseif ( isset( $on_surface[ $flat ] ) ) {
				$surfaces = $on_surface[ $flat ];
			} else {
				$surfaces = array( 'var(--wp--preset--color--void)' );
			}

			foreach ( $surfaces as $surface ) {
				if ( is_array( $surface ) && isset( $surface['from'] ) ) {
					$resolved = sn_fecc_bg_of_selector( $rules, $surface['from'] );
					if ( null === $resolved ) { $out['unresolved'][] = "$rel :: $flat :: $prop stands on `{$surface['from']}`, which paints nothing"; continue; }
					$surface = $resolved;
				}
				foreach ( $palettes as $id => $tokens ) {
					$map = array_merge( $tokens, $local['light'], str_ends_with( $id, ' dark' ) ? $local['dark'] : array() );
					$b   = sn_fecc_resolve( $surface, $map );
					if ( null === $b ) { $out['unresolved'][] = "$rel :: $flat :: $prop [$id] surface=$surface"; continue; }
					$a = sn_fecc_over( $value, $b, $map );
					if ( null === $a ) { $out['unresolved'][] = "$rel :: $flat :: $prop [$id] value=$value"; continue; }
					// A mark the same colour as its ground is not a mark — it is
					// fill. Common here: a hover state that sets `background`
					// AND `border-color` to `blood` to draw a solid chip.
					// COUNTED, not silently dropped, so the measured total below
					// is explainable rather than merely small.
					// An OUTLINE in the color of its ground is a ring nobody sees: it is measured.
					if ( 'border' === $kind && strtolower( $a ) === strtolower( sn_fecc_rgb( $b ) ? 'rgb(' . implode( ', ', sn_fecc_rgb( $b ) ) . ')' : '' ) ) { ++$out['same_as_ground']; continue; }
					++$out['checked'];
					$r = sn_fecc_ratio( $a, $b );
					if ( null === $r || $r >= 3.0 ) { continue; }
					$out['contrast'][] = sprintf( '%s :: %s :: %s [%s] %s over %s = %.2f:1 (non-text needs 3.0)', $rel, $flat, $prop, $id, $a, $b, $r );
				}
			}
		}
	}
	return $out;
}

echo "\nGroup: every ink/surface pair clears AA (4.5:1) in every look\n";
// Print stylesheets are excluded: paper is white and dark mode never reaches
// it, so scoring `color:#000` against the dark palette is a question about a
// medium that does not exist. Derived from the enqueue, shared with the literal
// sweep so the two cannot disagree about what "a print stylesheet" means.
$print = sn_print_media_sheets( (string) file_get_contents( $root . '/inc/assets-frontend.php' ) );
ok( in_array( 'print.css', $print, true ), 'print.css is discovered as print-media and excluded from the palette sweep' );
$files = array_values( array_filter( glob( $root . '/assets/css/*.css' ), function ( $f ) use ( $print ) {
	return ! in_array( basename( $f ), $print, true );
} ) );
ok( count( $files ) > 8, 'the sweep finds the stylesheets (guard: a glob matching nothing would pass vacuously)' );

$tokens_all = sn_fecc_theme_tokens( $files );
// A mapped rule that is gone, or lost its color, leaves its text in the color of another ground.
$inked = array(); $inside = array( '.sn-disco-chip.is-active .sn-disco-chip__count' => 'not set' );
foreach ( $files as $file ) {
	foreach ( sn_fecc_rules( (string) file_get_contents( $file ) ) as $rule ) {
		if ( array_intersect_key( sn_fecc_decls( $rule[1] ), array( 'color' => 1, 'border-left-color' => 1, 'outline' => 1, 'accent-color' => 1 ) ) ) { $inked[ trim( preg_replace( '/\s+/', ' ', $rule[0] ) ) ] = 1; }
		// Text inside a control that fills with the accent: the shortcut and the word on the search button, the theme toggle, the active chip.
		if ( preg_match( '/\.sn-cmdk-(?:hint|trigger-label|trigger[^\s,]*\s+[^\s,])|\.sn-theme-toggle__label|\.sn-disco-chip\.is-active \.sn-disco-chip__count/', $rule[0] ) && isset( sn_fecc_decls( $rule[1] )['color'] ) ) {
			$inside[ trim( preg_replace( '/\s+/', ' ', $rule[0] ) ) ] = sn_fecc_decls( $rule[1] )['color'];
		}
	}
}
$gone = array_diff_key( $on_surface, $inked );
ok( array() === $gone, 'every rule named in $on_surface sets the color of its text or mark' . ( $gone ? ', not: ' . implode( ' | ', array_keys( $gone ) ) : '' ) );
$own_ink = array_diff( $inside, array( 'inherit' ) );
ok( array() === $own_ink, 'text inside a control that fills with the accent has the color of the control (color: inherit)' . ( $own_ink ? ', not: ' . implode( ' | ', array_keys( $own_ink ) ) : '' ) );

// An opacity takes contrast from text that has none to spare: on a fill of the accent the shortcut shows in full, and so does a download button under the pointer.
$full = array( '.sn-cmdk-trigger:focus-visible .sn-cmdk-hint' => 'command-palette.css', '@media (hover: hover) .sn-cmdk-trigger:hover .sn-cmdk-hint' => 'command-palette.css', '@media (hover: hover) .wp-block-file.sn-resume-download a.wp-block-file__button:hover' => 'resume.css' );
foreach ( $full as $sel => $file ) {
	$found = array_filter( sn_fecc_rules( (string) file_get_contents( "$root/assets/css/$file" ) ), static fn( $rule ) => $sel === $rule[0] && '1' === ( sn_fecc_decls( $rule[1] )['opacity'] ?? '' ) );
	ok( array() !== $found, "$file: `$sel` is not faded" );
}

ok( isset( $tokens_all['light']['--sn-panel'], $tokens_all['dark']['--sn-panel'] ), 'theme tokens are collected across ALL stylesheets — --sn-panel is declared in critical.css and consumed elsewhere' );

$contrast = array(); $unmapped = array(); $unresolved = array();
foreach ( $files as $file ) {
	$a = sn_fecc_audit( $file, $palettes, $on_surface, $skip_ink, $root, $tokens_all );
	$contrast   = array_merge( $contrast, $a['contrast'] );
	$unmapped   = array_merge( $unmapped, $a['unmapped'] );
	$unresolved = array_merge( $unresolved, $a['unresolved'] );
}
foreach ( array_slice( $unresolved, 0, 8 ) as $u ) { echo "  -> UNRESOLVED (not measured): $u\n"; }
ok( empty( $unresolved ), sprintf( 'every ink/surface pair RESOLVED and was actually measured (%d unresolved)', count( $unresolved ) ) );
foreach ( $unmapped as $u ) { echo "  -> UNMAPPED (fix the map, not the colour): $u\n"; }
foreach ( $contrast as $c ) { echo "  -> CONTRAST: $c\n"; }
ok( empty( $unmapped ), sprintf( 'no ink resolves to its own assumed surface — every nested surface is mapped (%d unmapped)', count( $unmapped ) ) );
ok( empty( $contrast ), sprintf( 'no text falls below AA on the surface it sits on (%d finding(s))', count( $contrast ) ) );


// ── non-text contrast (3:1) for focus indicators and state marks ───────────
echo "\nGroup: focus indicators and state marks clear 3:1, composited\n";
$nt = array( 'contrast' => array(), 'unresolved' => array(), 'checked' => 0, 'same_as_ground' => 0 );
foreach ( $files as $file ) {
	$a = sn_fecc_nontext_audit( $file, $palettes, $on_surface, $root, $tokens_all );
	$nt['contrast']   = array_merge( $nt['contrast'], $a['contrast'] );
	$nt['unresolved'] = array_merge( $nt['unresolved'], $a['unresolved'] );
	$nt['checked']   += $a['checked'];
	$nt['same_as_ground'] += $a['same_as_ground'];
}
echo sprintf( "  (%d comparisons measured, %d skipped as mark-equals-its-own-fill)\n", $nt['checked'], $nt['same_as_ground'] );
// A pass over nothing is not a pass. The scope rule is narrow BY DESIGN, so the
// count is the only thing separating "every mark cleared 3:1" from "the scope
// matched no marks at all" — and those read identically from the outside.
// Floor set BELOW the observed 42 with room for ordinary CSS edits, not at it —
// the job is to catch the scope rule collapsing to nothing, not to break on the
// next hover state someone adds or removes.
ok( $nt['checked'] >= 30, sprintf( 'the non-text pass actually measured marks (%d comparisons across %d palettes)', $nt['checked'], $looks ) );
foreach ( array_slice( $nt['unresolved'], 0, 6 ) as $u ) { echo "  -> UNRESOLVED (not measured): $u\n"; }
foreach ( $nt['contrast'] as $c ) { echo "  -> $c\n"; }
ok( empty( $nt['unresolved'] ), sprintf( 'every non-text mark RESOLVED and was actually measured (%d unresolved)', count( $nt['unresolved'] ) ) );
// What stands on a panel (the command palette, the keyboard help): its text, its quiet text, and the
// accent fill of the selected row, which has no ring of its own. A look sets the share of the quiet text.
$measured = array();
foreach ( $palettes as $id => $p ) {
	$map = array_merge( $p, $tokens_all['light'], str_ends_with( $id, ' dark' ) ? $tokens_all['dark'] : array() );
	foreach ( array( '--sn-panel-ink' => 4.5, '--sn-panel-ink-dim' => 4.5, 'accent-fill' => 3.0 ) as $name => $least ) {
		$measured[ "$id $name" ] = array( sn_fecc_resolve( $map[ $name ] ?? '', $map ), sn_fecc_resolve( 'var(--sn-panel)', $map ) );
		$r   = sn_fecc_ratio( ...$measured[ "$id $name" ] );
		$fix = array(
			'--sn-panel-ink'     => '. Choose ' . ( str_ends_with( $id, ' dark' ) ? 'a text color (bone) further from the ground (void)' : 'settings.custom.color.panel-text further from panel' ),
			'--sn-panel-ink-dim' => '. Raise settings.custom.color.panel-quiet-share' . ( str_ends_with( $id, ' dark' ) ? '-dark' : '' ) . ' of this look. At 100% it is the text color of the panel',
			'accent-fill'        => str_ends_with( $id, ' dark' ) ? '. Choose settings.custom.color.accent-fill further from the ground (void)' : '. Choose a settings.custom.color.panel further from the accent-fill, or another accent-fill',
		);
		ok( $r >= $least, sprintf( '%s: %s on the panel is %.2f:1 (needs %.1f)', $id, $name, $r, $least ) . ( $r < $least ? $fix[ $name ] ?? '' : '' ) );
	}
}
// The accent on a gray ground: a gray box, and the row of the notes list that the reader points at. It stays 3:1 from the text beside it.
$css_of = static fn( $f ) => (string) file_get_contents( "$root/assets/css/$f" );
$tint   = sn_fecc_bg_of_selector( sn_fecc_rules( $css_of( 'notes.css' ) ), '.sn-notes-row:focus-within' );
foreach ( $palettes as $id => $p ) {
	$map  = array_merge( $p, $tokens_all['light'], str_ends_with( $id, ' dark' ) ? $tokens_all['dark'] : array() );
	$ink  = sn_fecc_resolve( 'var(--sn-accent-on-gray)', $map );
	foreach ( array( 'a gray box' => array( $p['asphalt'], 4.5 ), 'a row of the notes list' => array( sn_fecc_over( $tint, $p['void'], $map ), 4.5 ), 'the text beside it' => array( $p['bone'], 3.0 ) ) as $on => list( $ground, $least ) ) {
		$r = sn_fecc_ratio( $ink, $ground );
		ok( null !== $r && $r >= $least, sprintf( '%s: the accent on gray against %s is %.2f:1 (needs %.1f)', $id, $on, (float) $r, $least ) . ( $r < $least ? ( str_ends_with( $id, ' dark' ) ? '. Choose another settings.custom.color.dark.blood' : '. Change settings.custom.color.accent-on-gray-share of this look: less of it is nearer to the text color' ) : '' ) );
	}
}
// The line under a search field is all that shows where the field is. Its prompt is text.
foreach ( array( '.sn-404-search__input' => 'components-13-404-search.css', '.sn-notes-search' => 'notes.css' ) as $field => $file ) {
	$rules  = sn_fecc_rules( $css_of( $file ) );
	$of     = static fn( $sel, $prop ) => implode( '', array_map( static fn( $rule ) => $sel === $rule[0] ? ( sn_fecc_decls( $rule[1] )[ $prop ] ?? '' ) : '', $rules ) );
	$prompt = '.sn-notes-search' === $field ? "$field input[type=\"search\"]::placeholder" : "$field::placeholder";
	foreach ( $palettes as $id => $p ) {
		$edge = sn_fecc_ratio( sn_fecc_over( $of( $field, 'border-bottom-color' ), $p['void'], $p ), $p['void'] );
		$text = sn_fecc_ratio( sn_fecc_resolve( $of( $prompt, 'color' ), $p ), $p['void'] );
		ok( $edge >= 3.0 && $text >= 4.5 && '1' === $of( $prompt, 'opacity' ), sprintf( '%s: %s has a line of %.2f:1 (needs 3.0) and a prompt of %.2f:1 (needs 4.5), not faded', $id, $field, (float) $edge, (float) $text ) );
	}
}
// The line under the field of the search panel, on the ground of the panel.
$line = implode( '', array_map( static fn( $rule ) => '.sn-cmdk-input' === $rule[0] ? ( sn_fecc_decls( $rule[1] )['border-bottom-color'] ?? '' ) : '', sn_fecc_rules( $css_of( 'command-palette.css' ) ) ) );
foreach ( $palettes as $id => $p ) {
	$map  = array_merge( $p, $tokens_all['light'], str_ends_with( $id, ' dark' ) ? $tokens_all['dark'] : array() );
	$edge = (float) sn_fecc_ratio( sn_fecc_resolve( $line, $map ), sn_fecc_resolve( 'var(--sn-panel)', $map ) );
	ok( $edge >= 3.0, sprintf( '%s: the field of the search panel has a line of %.2f:1 (needs 3.0)', $id, $edge ) );
}
// Every gray box of a note is in the list of that rule, and what has the accent on the gray row reads the same name.
preg_match_all( '/([^{}]+)\{[^{}]*background:\s*var\(--wp--preset--color--asphalt\)/', (string) preg_replace( '#/\*.*?\*/#s', '', $css_of( 'article.css' ) ), $boxes );
$missing = array_filter( explode( ',', implode( ',', $boxes[1] ) ), static fn( $one ) => ! preg_match( '/\.(?:sn|is-style)-[\w-]+(?=\s*$)/', $one, $m ) || ! preg_match( '/' . preg_quote( $m[0], '/' ) . '[,)]/', SN_FECC_GRAY_LINKS ) );
ok( count( $boxes[1] ) >= 4 && ! $missing, 'every gray box of article.css is named in the rule for its links' . ( $missing ? ', not: ' . implode( ' | ', array_map( 'trim', $missing ) ) : '' ) );
// :where() weighs nothing. What is left of the rule has to be the `a` alone: a class or a pseudo-class more, and it covers the hover color of theme.json.
$weigh = static fn( $list ) => array_unique( array_map( 'trim', explode( ',', (string) preg_replace( '/:where(\((?:[^()]++|(?1))*\))/', '', $list ) ) ) );
$heavy = array_diff( $weigh( SN_FECC_GRAY_LINKS ), array( 'a' ) );
ok( ! $heavy, 'a link in a gray box keeps the hover color of theme.json: its rule weighs as one `a`' . ( $heavy ? ', not: ' . implode( ' | ', $heavy ) : '' ) );
$plainred = array();
foreach ( sn_fecc_rules( $css_of( 'notes.css' ) ) as list( $sel, $body ) ) {
	if ( preg_match( '/\.sn-notes-row:\S+ \.sn-notes-row-date$|\.sn-notes-row-title a:/', $sel ) && 'var(--sn-accent-on-gray, var(--wp--preset--color--blood))' !== ( sn_fecc_decls( $body )['color'] ?? '' ) ) { $plainred[] = $sel; }
}
ok( ! $plainred, 'the date and the title of a gray row have the accent on gray' . ( $plainred ? ', not: ' . implode( ' | ', $plainred ) : '' ) );
// Gray text with white links is a look the pairs allow. With a bigger share its quiet text can be read as well.
$gray = array( 'void' => '#0a0a0a', 'bone' => '#949494' ) + $palettes['root dark'];
foreach ( array( '62.4%' => false, '100%' => true ) as $share => $readable ) {
	$map = array_merge( $gray, $tokens_all['light'], $tokens_all['dark'], array( 'panel-quiet-share-dark' => $share ) );
	$r   = sn_fecc_ratio( sn_fecc_resolve( 'var(--sn-panel-ink-dim)', $map ), sn_fecc_resolve( 'var(--sn-panel)', $map ) );
	ok( null !== $r && $readable === ( $r >= 4.5 ), sprintf( 'gray text #949494 on a dark ground, quiet share %s: %.2f:1, %s', $share, $r, $readable ? 'readable' : 'too weak' ) );
}
// Decoration in a share of the text color: the pulse of the home hero, the edge of a panel, the scan lines. The shares stand in
// critical.css, so the first two are measured with white on black: the colors of a look do not change the answer.
foreach ( array( '--sn-pulse' => 2.0, '--sn-panel-edge' => 1.5 ) as $name => $least ) {
	$r = (float) sn_fecc_ratio( sn_fecc_resolve( $tokens_all['dark'][ $name ] ?? '', array( 'void' => '#000000', 'bone' => '#ffffff' ) ), '#000000' );
	ok( $r >= $least, sprintf( 'the dark %s of critical.css is %.2f:1 with white text on a black ground (needs %.1f)', $name, $r, $least ) );
}
// The scan lines lie over the text. A look sets how much of them shows (texture.scanlines), so at most a tenth is left even at 1.
foreach ( $tokens_all as $side => $names ) {
	$share = sn_fecc_alpha( $names['--sn-scanline'] ?? '' );
	ok( $share <= 0.1, sprintf( 'the %s --sn-scanline of critical.css has %g%% of the text color (at most 10%%)', $side, 100 * $share ) );
}
ok( empty( $nt['contrast'] ), sprintf( 'no focus indicator or state mark falls below 3:1 (%d finding(s))', count( $nt['contrast'] ) ) . ( $nt['contrast'] ? '. The lines with -> above name each mark: choose its color further from the ground it is on' : '' ) );

echo "\nGroup: a browser that does not know color-mix()\n";
/**
 * Custom properties that hold a color-mix() such a browser is left with. It keeps the value and every rule that reads
 * it loses its own, so a mix stands under SN_FECC_MIX, after a plain value in the same at-rules and selector.
 */
function sn_fecc_bare_mixes( $css ) {
	$out = array(); $plain = array();
	foreach ( sn_fecc_rules( $css ) as list( $sel, $body ) ) {
		$place = str_starts_with( $sel, SN_FECC_MIX ) ? substr( $sel, strlen( SN_FECC_MIX ) ) : $sel;
		foreach ( sn_fecc_decls( $body ) as $p => $v ) {
			if ( ! str_starts_with( $p, '--' ) ) { continue; }
			if ( false === stripos( $v, 'color-mix(' ) ) { $plain[ "$sel $p" ] = 1; } elseif ( $place === $sel || ! isset( $plain[ "$place $p" ] ) ) { $out[] = "$sel { $p }"; }
		}
	}
	return $out;
}
$bare = array(); $mixes = 0;
foreach ( array_merge( glob( $root . '/assets/css/*.css' ), glob( $root . '/assets/css/*/*.css' ), glob( $root . '/blocks/*/*.css' ), array( $root . '/style.css' ) ) as $file ) {
	$css    = (string) file_get_contents( $file );
	$mixes += substr_count( $css, SN_FECC_MIX );
	foreach ( sn_fecc_bare_mixes( $css ) as $one ) { $bare[] = basename( $file ) . " $one"; }
}
ok( $mixes > 0 && ! $bare, 'every custom property with a color-mix() has a plain value before it' . ( $bare ? ', not: ' . implode( ' | ', $bare ) : '' ) );
// A name of a design file cannot stand under a condition. Only a shadow may be mixed, in the group
// of this theme and in the two lists of WordPress: without it, a box or a text has no shadow.
// The css of a design file may mix a color of its own, but not in a custom property.
$bare = array();
foreach ( array_merge( array( $root . '/theme.json' ), glob( $root . '/styles/*.json' ), glob( $root . '/styles/*/*.json' ) ) as $file ) {
	$design = json_decode( (string) file_get_contents( $file ), true );
	unset( $design['settings']['custom']['shadow'], $design['settings']['shadow'], $design['settings']['typography']['textShadowPresets'] );
	foreach ( array( 'settings' => '/color-mix\(/i', 'styles' => '/--[\w-]+\s*:[^;{}]*color-mix\(/i' ) as $part => $mixed ) {
		$values = $design[ $part ] ?? array();
		array_walk_recursive( $values, static function ( $v, $k ) use ( &$bare, $file, $part, $mixed ) { if ( is_string( $v ) && preg_match( $mixed, $v ) ) { $bare[] = basename( $file ) . " $part $k"; } } );
	}
}
ok( ! $bare, 'no name of theme.json or a look and no custom property in their css holds a color-mix(), shadows apart' . ( $bare ? ', not: ' . implode( ' | ', $bare ) : '' ) );
// CSS that PHP or a template prints: a mix in a custom property belongs in a stylesheet, where its plain value is checked.
$bare = array(); $read = 0;
foreach ( array( 'inc', 'templates', 'parts', 'patterns', 'blocks' ) as $dir ) {
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/$dir", FilesystemIterator::SKIP_DOTS ) ) as $file ) {
		if ( ! in_array( $file->getExtension(), array( 'php', 'html' ), true ) ) { continue; }
		++$read;
		if ( preg_match( '/--[\w-]+\s*:[^;{}]*color-mix\(/i', (string) file_get_contents( (string) $file ) ) ) { $bare[] = substr( (string) $file, strlen( $root ) + 1 ); }
	}
}
ok( $read > 100 && ! $bare, "no custom property in PHP or a template holds a color-mix() ($read files)" . ( $bare ? ', not: ' . implode( ' | ', $bare ) : '' ) );
$mix = '--x: color-mix(in srgb, var(--a) 5%, var(--b))';
foreach ( array(
	'alone'                                => array( 1, ":root { $mix }" ),
	'under the condition alone'            => array( 1, SN_FECC_MIX . "{ :root { $mix } }" ),
	'plain for another selector'           => array( 1, ':root { --x: var(--b) } ' . SN_FECC_MIX . "{ @media screen { :root[data-theme=\"dark\"] { $mix } } }" ),
	'plain after the mix'                  => array( 1, SN_FECC_MIX . "{ :root { $mix } } :root { --x: var(--b) }" ),
	'plain and mixed in one rule'          => array( 1, ":root { --x: var(--b); $mix }" ),
	'plain, then mixed under the condition' => array( 0, '@media screen { :root { --x: var(--b) } } ' . SN_FECC_MIX . "{ @media screen { :root { $mix } } }" ),
	'a property that is not a custom one'  => array( 0, 'p { border-color: color-mix(in srgb, var(--a) 5%, transparent) }' ),
) as $what => list( $count, $css ) ) {
	ok( count( sn_fecc_bare_mixes( $css ) ) === $count, "planted, $what: " . ( $count ? 'caught' : 'accepted' ) );
}
$plain = sn_fecc_theme_tokens( $files, true );
ok( $plain['dark']['--sn-panel'] !== $tokens_all['dark']['--sn-panel'], 'the plain values are measured, not the mixed ones' );
// A plain color cannot be faint, and the scan lines lie over the text.
ok( array( 'transparent', 'transparent' ) === array_column( $plain, '--sn-scanline' ), 'the plain scan lines are transparent on both sides' );
ok( ! in_array( $plain['dark']['--sn-pulse'] ?? '', array( '', 'var(--wp--preset--color--void)' ), true ), 'the plain dark pulse does not have the color of the page' );
foreach ( $palettes as $id => $p ) {
	$map = array_merge( $p, $plain['light'], str_ends_with( $id, ' dark' ) ? $plain['dark'] : array() );
	foreach ( array( '--sn-panel-ink' => 4.5, '--sn-panel-ink-dim' => 4.5, 'accent-fill' => 3.0, '--sn-panel-edge' => 1.5 ) as $name => $least ) {
		$pair = array( sn_fecc_resolve( $map[ $name ] ?? '', $map ), sn_fecc_resolve( 'var(--sn-panel)', $map ) );
		if ( $pair === ( $measured[ "$id $name" ] ?? null ) ) { continue; } // The same two colors as with color-mix(), measured above.
		$r = sn_fecc_ratio( ...$pair );
		ok( $r >= $least, sprintf( '%s without color-mix(): %s on the panel is %.2f:1 (needs %.1f)', $id, $name, $r, $least ) . ( $r < $least && str_ends_with( $id, ' light' ) ? '. Choose settings.custom.color.' . array( '--sn-panel-ink' => 'panel-text', '--sn-panel-ink-dim' => 'panel-quiet-plain', '--sn-panel-edge' => 'panel-edge', 'accent-fill' => 'accent-fill' )[ $name ] . ' further from panel' : '' ) );
	}
}

// Controls for the alpha maths, on hand-computable values.
ok( 0.38 === sn_fecc_alpha( 'color-mix( in srgb, var(--x) 38%, transparent )' ), 'alpha is read from a color-mix() against transparent — this theme\'s idiom for a token at partial alpha' );
ok( 0.45 === sn_fecc_alpha( 'rgba(18,112,58,.45)' ), 'and from an rgba()' );
ok( 1.0 === sn_fecc_alpha( 'var(--wp--preset--color--blood)' ), 'an opaque token reports alpha 1.0' );
ok( 'rgb(255, 128, 128)' === sn_fecc_over( 'rgba(255,0,0,0.5)', '#ffffff', array() ), 'NEGATIVE CONTROL: 50% red over white composites to rgb(255, 128, 128) — hand-computable' );
ok( 'rgb(128, 128, 128)' === sn_fecc_over( 'color-mix( in srgb, #000000 50%, transparent )', '#ffffff', array() ), 'and a 50% color-mix composites identically — the two idioms agree' );
// Drive the real auditor on planted marks, so falsifiability is PINNED rather
// than demonstrated once by hand and then trusted.
$ntp = sn_fecc_nontext_audit( $root . '/tests/fixtures/theme-contrast-probe.css', $palettes, $on_surface, $root, $tokens_all );
ok( $looks === count( $ntp['contrast'] ), 'NEGATIVE CONTROL: a weak focus ring IS caught, once per palette (' . count( $ntp['contrast'] ) . ')' );
ok( $looks === $ntp['same_as_ground'], 'and a state mark the same colour as its own fill is SKIPPED as fill, once per palette (' . $ntp['same_as_ground'] . ')' );
ok( $dark === count( preg_grep( '/ dark\]/', $ntp['contrast'] ) ), 'the planted ring is reported on the dark side too — an outline is measured against the ANCESTOR ground, which inverts' );

echo "\nGroup: negative controls\n";
ok( abs( sn_fecc_ratio( '#000000', '#ffffff' ) - 21.0 ) < 0.01, 'the maths agrees with the spec boundary: black on white is 21:1' );
ok( $palettes['root dark']['void'] === sn_fecc_resolve( 'var(--wp--preset--color--void)', $palettes['root dark'] ), 'a token resolves to its DARK value on the dark side' );
ok( $palettes['root light']['void'] === sn_fecc_resolve( 'var(--wp--preset--color--void)', $palettes['root light'] ), 'and to its light value on the light side' );
ok( '#404040' === sn_fecc_resolve( 'color-mix(in srgb, var(--ink) 25%, #000000)', array( '--ink' => '#fff' ) ), 'a mix of two solid colors is computed: a quarter of white in black is #404040' );
ok( '#123456' === sn_fecc_resolve( 'var(--sn-nope,#123456)', $palettes['root light'] ), 'an unknown token falls back exactly as a browser would' );
$rl = sn_fecc_rules( '@media (min-width:40em){.a{color:red}}.b{color:blue}' );
ok( 2 === count( $rl ) && false !== strpos( $rl[0][0], 'min-width' ), 'the parser descends into @media and CARRIES the condition' );
$cp = sn_fecc_rules( (string) file_get_contents( $root . '/assets/css/command-palette.css' ) );
ok( null !== sn_fecc_bg_of_selector( $cp, '.sn-cmdk-panel' ), 'a mapped ground resolves from the CSS (not copied into the map)' );
ok( null === sn_fecc_bg_of_selector( $cp, '.sn-not-a-selector' ), 'and a selector that paints nothing resolves to NULL, reported rather than skipped' );
// Drive the real auditor on planted text that is too weak for the page.
$fx = $root . '/tests/fixtures/theme-contrast-probe.css';
$probe = sn_fecc_audit( $fx, $palettes, $on_surface, $skip_ink, $root, $tokens_all );
ok( $looks === count( $probe['contrast'] ), 'NEGATIVE CONTROL: planted weak text is caught once per palette (' . count( $probe['contrast'] ) . ')' );
ok( $looks === count( $probe['unmapped'] ), 'NEGATIVE CONTROL: an ink identical to its assumed ground is classed UNMAPPED, not CONTRAST — once per palette (' . count( $probe['unmapped'] ) . ')' );
ok( array() === array_filter( $probe['contrast'], function ( $l ) { return false !== strpos( $l, 'sn-fx-unmapped' ); } ), 'and the UNMAPPED rule never leaks into the CONTRAST class, which would send someone to change a colour that was never wrong' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
