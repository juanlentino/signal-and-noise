<?php
/**
 * Guard: no stylesheet types a font name, capitals, the thickness of a line, a
 * corner, a weight, a shadow, a color or the time of a transition. It reads a name
 * that theme.json sets, so a new look needs no change here.
 *
 * Every .css file of the theme is read, with print, forced colors and every other
 * at-rule. A name that a stylesheet sets itself counts as its value, and so does what
 * stands after the comma in var(). ALLOWED lists what stays typed, how often, and why.
 * One more or one less is red.
 *
 * Not read: sizes, spacing and widths (css-shape-names, air-scale and
 * layout-width-system), and the entrance animations, each made for one element.
 *
 * Run: php tests/css-no-typed-design.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

const PAPER = '/\/print\.css|@media print/';
/** What stays typed: kind, place (file, at-rules and selector), how many, why. */
const ALLOWED = array(
	array( 'font', '/^assets\/css\/print\.css .*sn-resume-hero-split/', 2, 'the printed resume is a document with its own font (docs/RESUME-PDF.md)' ),
	array( 'capitals', '/^assets\/css\/critical\.css \.sn-wordmark$/', 1, 'the name in the header is the brand (docs/BRAND.md)' ),
	array( 'capitals', PAPER, 3, 'paper has a look of its own' ),
	array( 'line', PAPER, 1, 'paper has a look of its own' ),
	array( 'line', '/forced-colors/', 3, 'the system colors need a line that is always there' ),
	array( 'line', '/__dot|li::(before|after)$|__no::before|has-blood-color::before|runout::before|404-digits::before/', 8, 'dots and rings: small drawings' ),
	array( 'line', '/sn-disco-play-circle::after|sn-disco-track__icon/', 6, 'the play and pause marks are drawn with borders' ),
	array( 'line', '/ a[:, ]|__updated-link| mark$/', 10, 'the underline tells a link or a found word from the text around it, so no look takes it away' ),
	array( 'corner', '/spotify|sn-music-featured__player$/', 3, 'the player of Spotify has a corner of its own' ),
	array( 'weight', PAPER, 2, 'paper has a look of its own' ),
	array( 'weight', '/ strong| mark$|\.current$|::before$|_title$| dt$| th$/', 11, 'bold and plain words inside the text, not a heading or a label' ),
	array( 'weight', '/sn-provenance-eyebrow|sn-resume-receipt|sn-tags-group-title/', 3, 'plain weight where the text around it may be bold' ),
	array( 'shadow', '/ \.sn-disco-controls$/', 1, 'it covers a gap in the color of the page, it is no shadow' ),
	array( 'color', '/^assets\/css\/critical\.css .*:root/', 3, 'black behind a third-party player, whose card is black on both sides, and black for the shadow of a panel on the dark side (two blocks), darker than any mix of its ground and its text' ),
	array( 'color', PAPER, 10, 'paper is black on white' ),
	array( 'color', '/sn-music-featured__player$/', 1, 'a mask: only its opacity counts' ),
	array( 'color', '/^assets\/css\/components-20-essay\.css iframe/', 1, 'gray words in a picture, which cannot read a name' ),
	array( 'time', '/sn-disco-card$|sn-disco-play-badge$|sn-notes-pillar(::before)?$|sn-notes-row-excerpt-wrap$|::details-content$|\.wp-block-image img$| a:not/', 8, 'a move made for one element' ),
);
const COLORS = '[a-z]*(?:white|black|gr[ae]y|red|green|blue|yellow|brown|pink|purple|orange|gold|violet|cyan|magenta|olive|salmon|coral|khaki|orchid|turquoise)|aqua|azure|beige|bisque|chocolate|crimson|fuchsia|indigo|ivory|lavender|lime|linen|maroon|navy|peru|plum|silver|snow|tan|teal|thistle|tomato|wheat';

/** Every declaration of a stylesheet: at-rules and selector, property, value. */
function declarations( $css ) {
	preg_match_all( '/"[^"]*"|\'[^\']*\'|[{};]|[^"\'{};]+/', (string) preg_replace( '#/\*.*?\*/#s', '', $css ), $tokens );
	$out = array(); $in = array(); $text = '';
	foreach ( $tokens[0] as $token ) {
		if ( ! in_array( $token, array( '{', '}', ';' ), true ) ) { $text .= $token; continue; }
		$text = trim( (string) preg_replace( '/\s+/', ' ', $text ) );
		if ( '{' === $token ) {
			$in[] = $text;
		} else {
			if ( $in && str_contains( $text, ':' ) ) {
				list( $prop, $value ) = explode( ':', $text, 2 );
				$out[] = array( implode( ' ', $in ), strtolower( trim( $prop ) ), trim( str_replace( '!important', '', $value ) ) );
			}
			if ( '}' === $token ) { array_pop( $in ); }
		}
		$text = '';
	}
	return $out;
}

/** The kind of design value that a declaration types itself, or an empty string. */
function typed_kind( $prop, $value ) {
	do { $value = (string) preg_replace( array( '/var\(\s*--[\w-]+\s*\)/', '/var\(\s*--[\w-]+\s*,\s*([^()]*?)\s*\)/' ), array( 'NAME', '$1' ), $value, -1, $n ); } while ( $n );
	$value = (string) preg_replace( '/max\(NAME, [\d.]+px\)/', 'NAME', $value ); // A floor under a name.
	$plain = in_array( strtolower( $value ), array( 'inherit', 'none' ), true );
	if ( preg_match( '/^font(-family)?$/', $prop ) ) { return $plain || preg_match( '/^([\d.]+pt )?NAME(, (sans-serif|monospace))?$/', $value ) ? '' : 'font'; }
	if ( 'text-transform' === $prop ) { return $plain || in_array( $value, array( 'NAME', 'lowercase' ), true ) ? '' : 'capitals'; }
	if ( 'font-weight' === $prop ) { return $plain || 'NAME' === $value ? '' : 'weight'; }
	if ( str_contains( $prop, 'radius' ) ) { return $plain || preg_match( '/^(NAME|50%)( (NAME|0))*$/', $value ) ? '' : 'corner'; }
	if ( preg_match( '/^(transition|animation)(-duration)?$/', $prop ) ) { return str_starts_with( $prop, 'transition' ) && preg_match( '/(?<![\w.])(?=[\d.]*[1-9])[\d.]+m?s\b/', $value ) ? 'time' : ''; }
	if ( preg_match( '/color|background|fill|stroke|border|outline|shadow|mask|decoration|filter|^--/', $prop ) && preg_match( '/#[0-9a-f]{3,8}\b|\b(rgb|hsl|hwb|lab|lch|oklab|oklch|color)a?\(|(?<![\w-])(' . COLORS . ')(?![\w-])/i', $value ) ) { return 'color'; }
	if ( str_ends_with( $prop, 'shadow' ) || str_contains( $value, 'drop-shadow(' ) ) { return $plain || 'NAME' === $value ? '' : 'shadow'; }
	if ( preg_match( '/^(border(?!-(spacing|collapse|image))|outline(?!-offset)|column-rule|text-decoration)/', $prop ) && preg_match( '/(?<![\w.])(?=[\d.]*[1-9])[\d.]+(px|em|rem|pt|ch)|\b(thin|medium|thick)\b/', $value ) ) { return 'line'; }
	return '';
}

$root  = dirname( __DIR__ );
$files = array( "$root/style.css" );
foreach ( array( 'assets', 'blocks' ) as $dir ) {
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/$dir", FilesystemIterator::SKIP_DOTS ) ) as $file ) {
		if ( str_ends_with( (string) $file, '.css' ) ) { $files[] = (string) $file; }
	}
}
$all = array(); $own = array();
foreach ( $files as $file ) {
	$all[ $file ] = declarations( (string) file_get_contents( $file ) );
	foreach ( $all[ $file ] as list( , $prop, $value ) ) {
		if ( preg_match( '/^--(?!wp--)/', $prop ) && 'color' !== typed_kind( $prop, $value ) ) { $own[ $prop ] = $value; } // A name of a stylesheet counts as its value.
	}
}
$read = 0; $typed = array(); $used = array_fill( 0, count( ALLOWED ), array() );
foreach ( $all as $file => $list ) {
	foreach ( $list as list( $place, $prop, $value ) ) {
		++$read;
		if ( ':where(:root)' === $place && str_starts_with( $prop, '--wp--custom--' ) ) { continue; } // For stored pages: css-shape-names holds these values.
		$known = (string) preg_replace_callback( '/var\(\s*(--[\w-]+)\s*(?:,(?:[^()]|(\((?:[^()]|(?2))*\)))*)?\)/', static fn( $m ) => $own[ $m[1] ] ?? $m[0], $value );
		$kind  = typed_kind( $prop, $value ) ?: typed_kind( $prop, $known );
		if ( '' === $kind ) { continue; }
		$place = substr( $file, strlen( $root ) + 1 ) . " $place";
		foreach ( ALLOWED as $i => $one ) {
			if ( $kind === $one[0] && preg_match( $one[1], $place ) ) { $used[ $i ][] = "$place { $prop: $value }"; continue 2; }
		}
		$typed[ $kind ][] = "$place { $prop: $value }";
	}
}
ok( count( $files ) > 30 && $read > 3500, count( $files ) . " stylesheets, $read declarations read" );
foreach ( array( 'font', 'capitals', 'line', 'corner', 'weight', 'shadow', 'color', 'time' ) as $kind ) {
	$bad = $typed[ $kind ] ?? array();
	ok( ! $bad, "no stylesheet types a value of the kind $kind" . ( $bad ? ', not here:' . "\n  " . implode( "\n  ", $bad ) : '' ) );
}
foreach ( ALLOWED as $i => list( $kind, $where, $count, $why ) ) {
	ok( count( $used[ $i ] ) === $count, "$count typed ($kind): $why" . ( count( $used[ $i ] ) === $count ? '' : ', but ' . count( $used[ $i ] ) . " match $where:\n  " . implode( "\n  ", $used[ $i ] ) ) );
}

$planted = array(
	'font'     => array( 'font-family: Georgia, serif', 'font: 700 1rem/1.2 Arial', 'font-family: var(--x, Georgia)' ),
	'capitals' => array( 'text-transform: uppercase', 'text-transform: capitalize' ),
	'line'     => array( 'border-top: 1px solid var(--x)', 'outline: 0.125rem solid currentColor', 'border-width: thick', 'border: max(var(--x), 2px) solid 3px', 'border: var(--x, 1px) solid' ),
	'corner'   => array( 'border-radius: 4px', 'border-radius: 0', 'border-top-left-radius: 1em' ),
	'weight'   => array( 'font-weight: 500', 'font-weight: bold', 'font-weight: var(--x, var(--y, 700))' ),
	'shadow'   => array( 'box-shadow: 0 1px 3px var(--x)', 'filter: drop-shadow(0 0 2px var(--x))', 'text-shadow: 1px 1px var(--x)' ),
	'color'    => array( 'color: #123', 'background: white', 'border-color: rgb(1 2 3)', '--x: hsl(1 2% 3%)', 'box-shadow: 0 0 2px rgba(0, 0, 0, 0.2)', 'color: var(--x, rgb(1 2 3))' ),
	'time'     => array( 'transition: color 0.2s ease', 'transition-duration: 150ms' ),
	''         => array( 'font-family: var(--x), monospace', 'font-weight: var(--x, var(--y))', 'color: var(--x, inherit)', 'border: 0', 'border: var(--x) solid transparent', 'border-radius: 50%', 'color: currentColor', 'transition: color var(--x) ease, top 0s', 'box-shadow: none', 'background: color-mix(in srgb, var(--x) 20%, transparent)' ),
);
foreach ( $planted as $kind => $list ) {
	$seen = array_map( static fn( $d ) => typed_kind( ...array_slice( declarations( "@media (x) { a { $d } }" )[0], 1 ) ), $list );
	ok( array( (string) $kind ) === array_values( array_unique( $seen ) ), count( $list ) . ' planted declarations count as ' . ( $kind ? $kind : 'nothing typed' ) . ': ' . implode( '; ', $list ) );
}

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
