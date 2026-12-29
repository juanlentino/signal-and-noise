<?php
/**
 * Guard: no stylesheet types a font name, capitals, the thickness of a line, a
 * corner, a weight, a shadow, a color, the time of a transition, a letter spacing or
 * the size of text. It reads a name that theme.json sets, so a new look needs no change
 * here.
 *
 * Every .css file of the theme is read, with print, forced colors and every other
 * at-rule. A name that a stylesheet sets itself counts as its value, and so does what
 * stands after the comma in var(). ALLOWED lists what stays typed, how often, and why.
 * One more or one less is red.
 *
 * A title is text in the heading font, or a heading (h1 to h6) that no rule gives
 * another font. A link in a title is a part of it. A size in em or percent follows
 * the text around it. The name in the header has a font of its own, and it is no
 * title. The heading styles of theme.json and of the block styles read a name too.
 * The looks in styles/ are not read here, so a look can type the size of a heading.
 *
 * A stylesheet does not set a name of settings.custom either: it would win over every
 * look. The lists at :where(:root) lose to WordPress's own and serve stored pages.
 *
 * A letter spacing with no name of its own is its value times
 * letterSpacing.smallTextScale: calc(0.12em * NAME). A size of other text with no name
 * of its own does the same with fontSize.smallTextScale, in rem and with a floor of 11px
 * or more: max(calc(0.8rem * NAME), 11px).
 *
 * Not read: spacing and widths (css-shape-names, air-scale and layout-width-system), and the entrance animations, each made for one element.
 *
 * Run: php tests/css-no-typed-design.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/lib/typed-design.php';
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

const PAPER = '/\/print\.css|@media print/';
/** What stays typed: kind, place (file, at-rules and selector), how many, why. */
const ALLOWED = array(
	array( 'font', '/^assets\/css\/print\.css .*sn-resume-hero-split/', 2, 'the printed resume is a document with its own font (docs/RESUME-PDF.md)' ),
	array( 'capitals', PAPER, 3, 'paper has a look of its own' ),
	array( 'line', PAPER, 1, 'paper has a look of its own' ),
	array( 'line', '/forced-colors/', 4, 'the system colors need a line that is always there' ),
	array( 'line', '/__dot|li::(before|after)$|__no::before|has-blood-color::before|runout::before/', 7, 'dots and rings: small drawings' ),
	array( 'line', '/sn-disco-play-circle::after|sn-disco-track__icon/', 6, 'the play and pause marks are drawn with borders' ),
	array( 'line', '/ a[:, ]|__updated-link| mark$/', 10, 'the underline tells a link or a found word from the text around it, so no look takes it away' ),
	array( 'corner', '/spotify|sn-music-featured__player$/', 3, 'the player of Spotify has a corner of its own' ),
	array( 'corner', '/\.is-compact \.sn-notes-pillar$/', 1, 'a row between two lines, not a box' ),
	array( 'weight', PAPER, 2, 'paper has a look of its own' ),
	array( 'weight', '/ strong| mark$|\.current$|::before$|_title$| dt$| th$/', 11, 'bold and plain words inside the text, not a heading or a label' ),
	array( 'weight', '/sn-provenance-eyebrow|sn-resume-receipt|sn-tags-group-title/', 3, 'plain weight where the text around it may be bold' ),
	array( 'shadow', '/ \.sn-disco-controls$/', 1, 'it covers a gap in the color of the page, it is no shadow' ),
	array( 'color', '/^assets\/css\/critical\.css .*:root/', 3, 'black behind a third-party player, whose card is black on both sides, and black for the shadow of a panel on the dark side (two blocks), darker than any mix of its ground and its text' ),
	array( 'color', PAPER, 10, 'paper is black on white' ),
	array( 'color', '/sn-music-featured__player$/', 1, 'a mask: only its opacity counts' ),
	array( 'color', '/^assets\/css\/components-20-essay\.css iframe/', 1, 'gray words in a picture, which cannot read a name' ),
	array( 'time', '/sn-disco-card$|sn-disco-play-badge$|sn-notes-pillar(::before)?$|sn-notes-row-excerpt-wrap$|::details-content$|\.wp-block-image img$| a:not/', 8, 'a move made for one element' ),
	array( 'spacing', PAPER, 10, 'paper has a look of its own' ),
	array( 'size', PAPER, 5, 'paper has a look of its own' ),
	array( 'size', '/max-height.*\.sn-hero-title$/', 1, 'the name of this title, with a part of the height of a low screen as its ceiling' ),
	array( 'size', '/p:first-of-type::first-letter$/', 1, 'the drop cap: one letter, set against the lines of the text beside it' ),
	array( 'size', '/\.sn-(404-suggestions \.sn-notes-row-title|kbdn-title|resume-fold-co|provenance-caption-label)$/', 4, 'small titles, each of one element with a place of its own, where a longer line wraps' ),
	array( 'small size', PAPER, 13, 'paper has a look of its own' ),
	array( 'small size', '/max-width: 782px\).*input|\.sn-cmdk-input$/', 3, 'a phone zooms in on a field with text under 16px' ),
	array( 'small size', '/\.sn-notes-search button$|\.sn-resume-fold summary::after$/', 2, 'an arrow and a plus sign: icons' ),
	array( 'small size', '/__scale$|-lane-n$|\[data-hint\]::(before|after)|\.is-unavailable::after$|li(:not\(.*\))?::before$|h2[^ ]*::before$|\.sn-signal-path$/', 8, 'its own size is 11px, not in rem; it takes the number of theme.json and keeps the floor' ),
);
/** Titles that take their font from an h1 or h2, which their selector does not name. A new class of that kind has to be added here. */
const TITLES = '/\.sn-(door-label|hero-title|side-title)$/';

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

/** The last part of each selector of a rule: the element that the rule styles. With $of_link, the part before a link. */
function subjects( $place, $of_link = false ) {
	return array_map( static fn( $s ) => (string) preg_replace( array( $of_link ? '/[\s>]+a(::?[\w-]+|\[[^]]*\])*$/' : '/^$/', '/^.*[\s>+~]/' ), '', trim( $s ) ), explode( ',', (string) preg_replace( '/(?<!:is)(\((?:[^()]|(?1))*\))/', '', $place ) ) );
}
/** The fonts of a list of declarations: rule or class of its subject, true for the heading font. */
function fonts( array $list, array $fonts = array( '.has-heading-font-family' => true ) ) {
	foreach ( $list as list( $place, $prop, $value ) ) {
		if ( ! preg_match( '/^font(-family)?$/', $prop ) || ! str_contains( $value, '--font-family--' ) ) { continue; }
		$fonts[ $place ] = str_contains( $value, '--font-family--heading' );
		foreach ( subjects( $place ) as $s ) { if ( preg_match( '/^\.[\w-]+$/', $s ) ) { $fonts[ $s ] = $fonts[ $place ] || ! empty( $fonts[ $s ] ); } }
	}
	return $fonts;
}
/** Whether a rule styles a title. */
function is_title( $place, array $fonts ) {
	if ( isset( $fonts[ $place ] ) ) { return $fonts[ $place ]; }
	foreach ( subjects( $place, true ) as $s ) {
		preg_match_all( '/\.[\w-]+/', $s, $m );
		$known = array_intersect_key( $fonts, array_flip( $m[0] ) );
		if ( $known ? in_array( true, $known, true ) : preg_match( '/^(:is\()?h[1-6]\b/', $s ) || preg_match( TITLES, $s ) ) { return true; }
	}
	return false;
}

$root  = dirname( __DIR__ );
$files = array( "$root/style.css" );
foreach ( array( 'assets', 'blocks' ) as $dir ) {
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/$dir", FilesystemIterator::SKIP_DOTS ) ) as $file ) {
		if ( str_ends_with( (string) $file, '.css' ) ) { $files[] = (string) $file; }
	}
}
$all = array(); $own = array(); $fonts = fonts( array() );
foreach ( $files as $file ) {
	$all[ $file ] = declarations( (string) file_get_contents( $file ) );
	$fonts        = fonts( $all[ $file ], $fonts );
	foreach ( $all[ $file ] as list( , $prop, $value ) ) {
		if ( preg_match( '/^--(?!wp--)/', $prop ) && 'color' !== typed_kind( $prop, $value ) ) { $own[ $prop ] = $value; } // A name of a stylesheet counts as its value.
	}
}
$read = 0; $set = array(); $typed = array(); $used = array_fill( 0, count( ALLOWED ), array() );
foreach ( $all as $file => $list ) {
	foreach ( $list as list( $place, $prop, $value ) ) {
		++$read;
		if ( str_starts_with( $prop, '--wp--custom--' ) ) {
			if ( ':where(:root)' !== $place ) { $set[] = substr( $file, strlen( $root ) + 1 ) . " $place { $prop: $value }"; } // The lists at :where(:root) are for stored pages: css-shape-names holds their values.
			continue;
		}
		$known = (string) preg_replace_callback( '/var\(\s*(--[\w-]+)\s*(?:,(?:[^()]|(\((?:[^()]|(?2))*\)))*)?\)/', static fn( $m ) => $own[ $m[1] ] ?? $m[0], $value );
		$kind  = typed_kind( $prop, $value ) ?: typed_kind( $prop, $known );
		if ( 'font-size' === $prop && is_title( $place, $fonts ) ) {
			$kind = str_contains( $value, '--small-text-scale' ) ? 'size' : $kind; // A title has a name of its own.
		} elseif ( 'size' === $kind ) {
			$kind = 'small size';
		}
		if ( '' === $kind ) { continue; }
		$place = substr( $file, strlen( $root ) + 1 ) . " $place";
		foreach ( ALLOWED as $i => $one ) {
			if ( $kind === $one[0] && preg_match( $one[1], $place ) ) { $used[ $i ][] = "$place { $prop: $value }"; continue 2; }
		}
		$typed[ $kind ][] = "$place { $prop: $value }";
	}
}
ok( count( $files ) > 30 && $read > 3500, count( $files ) . " stylesheets, $read declarations read" );
foreach ( array( 'font', 'capitals', 'line', 'corner', 'weight', 'shadow', 'color', 'time', 'spacing', 'size', 'small size' ) as $kind ) {
	$bad = $typed[ $kind ] ?? array();
	ok( ! $bad, "no stylesheet types a value of the kind $kind" . ( $bad ? ', not here:' . "\n  " . implode( "\n  ", $bad ) : '' ) );
}
$system = preg_grep( '/^assets\/css\/components-17-dark-figures\.css @media \(forced-colors: active\) .*--accent-fill(-text)?: Canvas(Text)? }$/', $set );
$bad    = array_diff( $set, $system );
ok( 2 === count( $system ) && ! $bad, 'no stylesheet sets a name of settings.custom, only the two accent names of a drawing in forced colors, to a system color' . ( $bad ? ', not here (set the value in theme.json or in a look):' . "\n  " . implode( "\n  ", $bad ) : '' ) );
foreach ( ALLOWED as $i => list( $kind, $where, $count, $why ) ) {
	ok( count( $used[ $i ] ) === $count, "$count typed ($kind): $why" . ( count( $used[ $i ] ) === $count ? '' : ', but ' . count( $used[ $i ] ) . " match $where:\n  " . implode( "\n  ", $used[ $i ] ) ) );
}

$planted = array(
	'font'     => array( 'font-family: Georgia, serif', 'font: 700 1rem/1.2 Arial', 'font-family: var(--x, Georgia)' ),
	'capitals' => array( 'text-transform: uppercase', 'text-transform: capitalize' ),
	'line'     => array( 'border-top: 1px solid var(--x)', 'outline: 0.125rem solid currentColor', 'border-width: thick', 'border: max(var(--x), 2px) solid 3px', 'border: var(--x, 1px) solid', 'border-top: 0.2vw solid var(--x)', 'outline: 0.1cm solid var(--x)' ),
	'corner'   => array( 'border-radius: 4px', 'border-radius: 0', 'border-top-left-radius: 1em' ),
	'weight'   => array( 'font-weight: 500', 'font-weight: bold', 'font-weight: var(--x, var(--y, 700))' ),
	'shadow'   => array( 'box-shadow: 0 1px 3px var(--x)', 'filter: drop-shadow(0 0 2px var(--x))', 'text-shadow: 1px 1px var(--x)' ),
	'color'    => array( 'color: #123', 'background: white', 'border-color: rgb(1 2 3)', '--x: hsl(1 2% 3%)', 'box-shadow: 0 0 2px rgba(0, 0, 0, 0.2)', 'color: var(--x, rgb(1 2 3))', 'color: firebrick', 'border-top: var(--x) solid GoldenRod', 'background: linear-gradient(to right, var(--x), var(--y, sienna))', '--x: 0 0 var(--y) red', 'column-rule: var(--x) solid firebrick', 'column-rule: var(--x) solid #123' ),
	'time'     => array( 'transition: color 0.2s ease', 'transition-duration: 150ms' ),
	'spacing'  => array( 'letter-spacing: 0.12em', 'letter-spacing: 1px', 'letter-spacing: var(--x, 0.1em)', 'letter-spacing: calc(0.12em * 1)', 'letter-spacing: calc(0.12em + var(--x))' ),
	'size'     => array( 'font-size: 1.5rem', 'font-size: clamp(1rem, 2vw, 2rem)', 'font-size: min(var(--x), 10vh)', 'font-size: var(--x, 20px)', 'font-size: large', 'font-size: 0.8rem', 'font-size: max(0.75rem, 11px)', 'font-size: calc(0.8rem * var(--x))', 'font-size: max(calc(11px * var(--x)), 11px)', 'font-size: max(calc(0.8rem * var(--x)), 9px)', 'font-size: max(calc(0.8rem * 1), 11px)' ),
	''         => array( 'font-size: var(--x)', 'font-size: max(var(--x), 11px)', 'font-size: max(calc(0.8rem * var(--x)), 11px)', 'font-size: max(calc(clamp(1rem, 2vw, 2rem) * var(--x)), 12px)', 'font-size: max(0.75em, 11px)', 'font-size: 0.6em', 'font-size: 90%', 'letter-spacing: calc(0.12em * var(--x))', 'letter-spacing: var(--x)', 'letter-spacing: 0', 'letter-spacing: normal', 'font-family: var(--x), monospace', 'font-weight: var(--x, var(--y))', 'color: var(--x, inherit)', 'border: 0', 'border: var(--x) solid transparent', 'border-radius: 50%', 'color: currentColor', 'transition: color var(--x) ease, top 0s', 'box-shadow: none', 'background: color-mix(in srgb, var(--x) 20%, transparent)', 'background: url(sienna.png) no-repeat center', 'border: var(--x) solid CanvasText', 'border-bottom: var(--x) solid color-mix(in srgb, var(--y) 12%, transparent)', 'background: var(--x) fixed', 'background: radial-gradient(circle at top, var(--x), var(--y))', 'background: var(--x) padding-box', 'text-decoration: underline wavy var(--x)', 'border-top: var(--x) groove var(--y)', 'outline: var(--x) auto Mark', 'fill: context-fill', 'column-rule: var(--x) solid var(--y)' ),
);
foreach ( $planted as $kind => $list ) {
	$seen = array_map( static fn( $d ) => typed_kind( ...array_slice( declarations( "@media (x) { a { $d } }" )[0], 1 ) ), $list );
	ok( array( (string) $kind ) === array_values( array_unique( $seen ) ), count( $list ) . ' planted declarations count as ' . ( $kind ? $kind : 'nothing typed' ) . ': ' . implode( '; ', $list ) );
}
$css   = '.a { font-family: var(--wp--preset--font-family--heading) } .b { font-family: var(--wp--preset--font-family--body) } ';
$probe = array( '.x .a' => true, 'h2.wp-block-heading' => true, '.x > h3, p' => true, '.sn-side-title' => true, ':is(h1, h2).y' => true, '.b' => false, 'h3.b' => false, 'p' => false, 'h2 p' => false, 'x:has(> h2) p' => false, 'h2 a:hover' => true, '.a > a' => true, '.has-heading-font-family' => true, 'p a' => false, '.b a' => false, 'h2 + a' => false );
$seen  = array_map( static fn( $s ) => is_title( $s, fonts( declarations( $css ) ) ), array_combine( array_keys( $probe ), array_keys( $probe ) ) );
ok( $probe === $seen, 'a title is told from other text by its font or by its tag: ' . implode( '; ', array_keys( $probe ) ) );
$json = '';
foreach ( array_merge( array( "$root/theme.json" ), glob( "$root/styles/blocks/*.json" ) ) as $file ) { $json .= json_encode( json_decode( (string) file_get_contents( $file ), true )['styles'] ?? array(), JSON_UNESCAPED_SLASHES ); }
preg_match_all( '#"(?:h[1-6]|heading|core/heading|core/post-title)":(\{(?:[^{}]|(?1))*\})#', $json, $m );
preg_match_all( '/"fontSize":"(?!var[(:])[^"]*"/', implode( $m[0] ), $bad );
ok( $m[0] && ! $bad[0], count( $m[0] ) . ' heading styles of theme.json and the block styles type no size' . ( $bad[0] ? ', but ' . implode( ', ', $bad[0] ) : '' ) );
preg_match_all( '/"(font|letter)(?:Size|Spacing)":"([^"]*)"/', $json, $m, PREG_SET_ORDER );
$bad = array_filter( $m, static fn( $one ) => ! str_starts_with( $one[2], 'var:' ) && '' !== typed_kind( 'font' === $one[1] ? 'font-size' : 'letter-spacing', $one[2] ) );
ok( $m && ! $bad, count( $m ) . ' sizes and letter spacings of theme.json and the block styles are names or take the number for small text' . ( $bad ? ', but ' . implode( ', ', array_column( $bad, 0 ) ) : '' ) );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
