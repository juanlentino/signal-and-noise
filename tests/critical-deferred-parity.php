<?php
/**
 * A rule of the inline critical CSS is written once.
 *
 * inc/assets-frontend.php prints assets/css/critical.css inside <head> at
 * wp_head priority 50, after every stylesheet, on each page that loads the
 * shared sheets. A shared sheet that sets the same property on the same selector
 * therefore never decides anything unless it alone is !important, and an edit
 * made to that second copy changes nothing on screen.
 *
 * GROUP 1 fails on such a copy, whether its value agrees or not, in the base
 * context and inside at-rules, in every theme and block sheet.
 *
 * GROUP 2 pins the shared CONSTANT: the hero reserves the viewport minus the
 * header minus the footer, so whatever `body { padding-top }` is at a given
 * breakpoint, the hero's min-height subtracts the same number.
 *
 * GROUP 3 names the rules critical.css must keep. No other sheet has them, so a
 * dropped one leaves the header, the menu or the hero without its styles.
 *
 * Run: php tests/critical-deferred-parity.php
 */

if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}

$pass = 0;
$fail = 0;
function ok( $cond, $label ) {
	global $pass, $fail;
	if ( $cond ) {
		++$pass;
		echo "PASS: $label\n";
	} else {
		++$fail;
		echo "FAIL: $label\n";
	}
}

$root = dirname( __DIR__ );

/**
 * Every declaration of a stylesheet: "at-rules | selector | property" => value.
 *
 * A selector list counts once per selector. Quoted strings are skipped over, so
 * a data: URL cannot open or close a block, and @keyframes steps are left out.
 *
 * @param string $css Stylesheet source.
 * @return array<string, string>
 */
function cdp_declarations( $css ) {
	$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	$out = array();
	$in  = array();
	$buf = '';
	preg_match_all( '/"[^"]*"|\'[^\']*\'|[{};]|[^"\'{};]+/', $css, $tokens );
	foreach ( $tokens[0] as $tok ) {
		if ( '{' === $tok ) {
			$in[] = trim( (string) preg_replace( '/\s+/', ' ', $buf ) );
			$buf  = '';
		} elseif ( ';' === $tok || '}' === $tok ) {
			$decl = trim( (string) preg_replace( '/\s+/', ' ', $buf ) );
			$buf  = '';
			$ctx  = implode( ' ', array_slice( $in, 0, -1 ) );
			if ( $in && str_contains( $decl, ':' ) && ! str_contains( $ctx, '@keyframes' ) ) {
				list( $prop, $val ) = array_map( 'trim', explode( ':', $decl, 2 ) );
				foreach ( preg_split( '/,(?![^(\[]*[)\]])/', end( $in ) ) as $sel ) {
					$out[ $ctx . ' | ' . trim( $sel ) . ' | ' . $prop ] = $val;
				}
			}
			if ( '}' === $tok ) {
				array_pop( $in );
			}
		} else {
			$buf .= $tok;
		}
	}
	return $out;
}

$critical = cdp_declarations( (string) file_get_contents( $root . '/assets/css/critical.css' ) );

echo "critical-deferred-parity\n\nGroup 1: a declaration of critical.css is written nowhere else\n";
ok( count( $critical ) > 300, 'the parser found ' . count( $critical ) . ' declarations in critical.css (guard: a parser that finds nothing asserts nothing)' );
ok(
	array( ' | .a | color' => 'red !important', ' | .b:is(i, b) | color' => 'red !important', '@media (x) | .a | top' => '0' ) === cdp_declarations( '.a, .b:is(i, b) { color: red !important } @media (x) { .a { top: 0; } }' ),
	'the parser splits a selector list, keeps the importance and names the at-rule'
);
$copies = array();
$read   = 0;
foreach ( glob( $root . '/{assets/css,assets/css/blocks,blocks/*}/*.css', GLOB_BRACE ) as $file ) {
	if ( 'critical.css' === basename( $file ) ) {
		continue;
	}
	$sheet = cdp_declarations( (string) file_get_contents( $file ) );
	$read += count( $sheet );
	foreach ( array_intersect_key( $sheet, $critical ) as $key => $val ) {
		if ( ! str_contains( $val, '!important' ) || str_contains( $critical[ $key ], '!important' ) ) {
			$copies[] = basename( $file ) . ": $key: $val";
		}
	}
}
foreach ( array_slice( $copies, 0, 12 ) as $copy ) {
	echo "   -> $copy\n";
}
ok( $read > 2000, "compared $read declarations of the other sheets" );
ok( array() === $copies, 'no other sheet sets one again where it cannot win' . ( $copies ? ' (' . count( $copies ) . ' copies)' : '' ) );

echo "\nGroup 2: every header-height consumer reads the chrome variables\n";

/*
 * Up to 13.7.1 this group compared two NUMBERS: body padding-top and the hero's
 * min-height subtrahend, per breakpoint. That caught 13.7.0's stale 108px, but
 * only after it shipped, and it missed the dvh line entirely. 13.8.0 replaced
 * the 21 hand-typed header heights with two variables, --sn-chrome-top and
 * --sn-chrome-bottom, defined once in critical.css and overridden at the two
 * breakpoints. The relationship now holds by construction, so the pin moves to
 * the construction: the variables are defined where the breakpoints need them,
 * every consumer reads them, and no consumer types a number instead.
 */
$crit_nc = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( $root . '/assets/css/critical.css' ) );
$ctxs    = array( 'base' => (string) preg_replace( '/@media[^{]*\{(?:[^{}]*\{[^{}]*\})*[^{}]*\}/s', '', $crit_nc ) );
if ( preg_match_all( '/@media\s*\(max-width:\s*(\d+)px\)\s*\{/', $crit_nc, $mq, PREG_OFFSET_CAPTURE ) ) {
	foreach ( $mq[0] as $k => $hit ) {
		$st = $hit[1] + strlen( $hit[0] );
		for ( $i = $st, $d = 1; $i < strlen( $crit_nc ) && $d > 0; $i++ ) {
			$d += ( '{' === $crit_nc[ $i ] ) - ( '}' === $crit_nc[ $i ] );
		}
		$ctxs[ $mq[1][ $k ][0] ] = ( $ctxs[ $mq[1][ $k ][0] ] ?? '' ) . substr( $crit_nc, $st, $i - $st );
	}
}
$want_def = array(
	'base' => array( '--sn-chrome-top' => 'var\(--wp--custom--room--header-desktop\);', '--sn-chrome-bottom' => 'var\(--wp--custom--room--footer-desktop\);' ),
	'781'  => array( '--sn-chrome-top' => 'var\(--wp--custom--room--header-tablet\);' ),            // the bottom stays that of a wide screen
	'480'  => array( '--sn-chrome-top' => 'var\(--wp--custom--room--header-phone\);', '--sn-chrome-bottom' => 'var\(--wp--custom--room--footer-phone\);' ),
);
foreach ( $want_def as $bp => $vars ) {
	foreach ( $vars as $v => $value ) {
		ok( 1 === preg_match( '/:root\s*\{[^}]*' . preg_quote( $v, '/' ) . ':\s*' . $value . '/s', $ctxs[ $bp ] ?? '' ), "critical.css [$bp] defines $v on :root, with the room of that width" );
	}
}

$consumers = array(
	'assets/css/critical.css' => array( 'body', 'hero' ),
	'assets/css/base.css'     => array( 'scroll' ),
);
foreach ( $consumers as $rel => $kinds ) {
	$css = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( $root . '/' . $rel ) );
	if ( in_array( 'body', $kinds, true ) ) {
		ok( 1 === preg_match( '/(?<![\w-])body\s*\{[^}]*padding-top:\s*var\(--sn-chrome-top\)/s', $css ), "$rel: body pads var(--sn-chrome-top)" );
	}
	if ( in_array( 'hero', $kinds, true ) ) {
		foreach ( array( 'vh', 'dvh' ) as $u ) {
			ok( 1 === preg_match( '/min-height:\s*calc\(100' . $u . '\s*-\s*var\(--sn-chrome-top\)\s*-\s*var\(--sn-chrome-bottom\)\)/', $css ), "$rel: the hero's 100$u line reserves both chrome variables" );
		}
	}
	if ( in_array( 'scroll', $kinds, true ) ) {
		ok( 1 === preg_match( '/scroll-padding-top:\s*calc\(var\(--sn-chrome-top\)\s*\+\s*16px\)/', $css ), "$rel: scroll-padding is the chrome offset plus 16px" );
	}
}

// No consumer anywhere types a number in place of the variable. This is the
// assertion that would have caught 13.7.0's stale dvh line before it shipped.
$typed = array();
foreach ( glob( $root . '/assets/css/{,blocks/}*.css', GLOB_BRACE ) as $file ) {
	$css = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( $file ) );
	if ( preg_match_all( '/(min-height:\s*calc\(100d?vh\s*-\s*\d+px|(?<![\w-])body\s*\{[^}]*?padding-top:\s*\d+px|scroll-padding-top:\s*\d+px)/s', $css, $hits ) ) {
		foreach ( $hits[0] as $h ) {
			$typed[] = basename( $file ) . ': ' . trim( preg_replace( '/\s+/', ' ', substr( $h, 0, 60 ) ) );
		}
	}
}
foreach ( $typed as $t ) {
	echo "   -> $t\n";
}
ok( empty( $typed ), 'no stylesheet hand-types a header height where a chrome variable belongs' . ( $typed ? ' (' . count( $typed ) . ')' : '' ) );

echo "\nGroup 3: critical.css keeps the rules that only it has\n";
$menu = '.wp-block-navigation__responsive-container.is-menu-open';
$gone = array();
foreach ( array(
	'html',
	'body',
	'body::before', // film grain
	'body::after',  // scanline
	'::selection',
	'.sn-header',
	'.sn-logo-link',
	'.sn-wordmark',
	'.sn-footer',
	'.sn-hero',
	'.sn-hero-inner',
	'.sn-hero-title',
	'.sn-hero .sn-hero-subtitle',
	'.wp-block-navigation a',
	'.wp-block-navigation a::after',
	'.wp-block-navigation a[aria-current="page"]::after',
	$menu,
	"$menu .wp-block-navigation__responsive-container-close",
	"$menu .wp-block-navigation__responsive-container-content",
	"$menu .wp-block-navigation__responsive-container-content::before",
	"$menu .wp-block-navigation__container",
	"$menu .wp-block-navigation__container.is-content-justification-right",
	// Legacy core justification class. Still emitted by WordPress 7.1 on the
	// live site, verified 2026-09-22, so it is a live fallback not dead code.
	"$menu .wp-block-navigation__container.items-justified-right",
	"$menu .wp-block-navigation-item",
	"$menu .wp-block-navigation-item a",
	"$menu .wp-block-navigation-item a:active",
	"$menu .wp-block-navigation-item a::after",
) as $sel ) {
	if ( ! array_filter( array_keys( $critical ), static fn( $d ) => str_starts_with( $d, " | $sel | " ) ) ) {
		$gone[] = $sel;
	}
}
ok( array() === $gone, 'every rule of the header, the menu, the hero and the page box is there' . ( $gone ? ': missing ' . implode( ', ', $gone ) : '' ) );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
