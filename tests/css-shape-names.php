<?php
/**
 * Guard: the shape of things is set in theme.json, and the stylesheets read it.
 *
 * Lines: a border reads settings.custom.line. A mark drawn with borders keeps its
 * own numbers: the play and pause marks, the dots and rings, the test card. A line
 * drawn as a thin box or as a background reads the same names. Those that type 1 to
 * 3px are marks of a drawing or hidden text, and they are counted below.
 * Corners: a box with a frame reads settings.custom.radius: control for what you
 * press and for small tags, panel for a box that holds text, media for a picture
 * or a frame of another page. A circle is 50%, and the Spotify player keeps its own.
 * Capitals: text in the heading font reads text-case.heading, other text reads
 * text-case.label. The wordmark is the brand's own and stays in capitals.
 * Weights: text in the heading font reads font-weight.heading, and a medium
 * weight reads font-weight.medium.
 * Headings: a line height or a letter spacing in the heading font reads a name of
 * lineHeight or letterSpacing. Those that type their own are counted below too.
 * Labels: small text in capitals takes its size and its letter spacing from
 * theme.json. The older labels that type their own are counted below, and their
 * number can only go down.
 * theme.json and the block styles read the same names. The text of the page, small
 * captions and the Signal quote type their own, and they are counted below.
 * Stored pages: a sheet that a page links by itself can meet a page stored before
 * these names. It sets each one it reads at :where(:root), below WordPress's :root,
 * to the value that page was made with. A new look leaves these values alone.
 *
 * Print, forced colors and keyframes are not read here. Today's values are in
 * tests/look-of-today.php.
 *
 * Run: php tests/css-shape-names.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }
function none( array $bad, $m ) { ok( array() === $bad, $m . ( $bad ? ', not here:' . "\n  " . implode( "\n  ", $bad ) : '' ) ); }

/** The rules of a stylesheet that count on screen: a list of selector and declarations. */
function screen_rules( $css ) {
	$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	$css = (string) preg_replace( '/@(?:media[^{]*(?:\bprint\b|forced-colors)|[\w-]*keyframes|page)[^{]*(\{(?:[^{}]|(?1))*\})/', '', $css );
	preg_match_all( '/([^{};]+)\{([^{}]*)\}/', $css, $m, PREG_SET_ORDER );
	return array_map( static function ( $r ) {
		preg_match_all( '/(?<![\w-])([a-z-]+)\s*:\s*([^;]+)/', $r[2], $d );
		return array( trim( (string) preg_replace( '/\s+/', ' ', $r[1] ) ), array_combine( $d[1], array_map( static fn( $v ) => trim( str_replace( '!important', '', $v ) ), $d[2] ) ) );
	}, $m );
}

/** Every line, corner, case, weight, line height and letter spacing that the styles of a design file type themselves. */
function typed_in_json( array $node, $path ) {
	$typed = array();
	foreach ( $node as $key => $value ) {
		if ( is_array( $value ) ) {
			$typed = array_merge( $typed, typed_in_json( $value, "$path $key" ) );
		} elseif ( preg_match( '/^(width|radius|(top|bottom)(Left|Right)|textTransform|fontWeight|lineHeight|letterSpacing)$/', $key ) && ( 'width' !== $key || '0' !== $value ) && ! preg_match( '/^var[(:]/', $value ) ) {
			$typed[] = "$path { $key: $value }";
		}
	}
	return $typed;
}

function at_most( $most, array $list, $m ) { ok( count( $list ) <= $most, count( $list ) . " $m, at most $most" . ( count( $list ) > $most ? ":\n  " . implode( "\n  ", $list ) : '' ) ); }

const DRAWN  = '/sn-disco-play-circle|sn-disco-track__icon|sn-theme-toggle__dot|sn-404-digits/';
const LINKED = array( 'accessibility', 'index', 'keyboard-nav', 'notes', 'now', 'resume', 'uses', 'workflow' );
const FRAMED = '/wp-block-button__link/'; // Its corner is that of a button in theme.json.
const STORED = array( // The look of the pages stored before these names.
	'line--thin' => '1px', 'line--medium' => '2px', 'line--thick' => '3px',
	'radius--control' => '0px', 'radius--panel' => '0px', 'radius--media' => '0px',
	'text-case--label' => 'uppercase', 'text-case--heading' => 'uppercase',
	'font-weight--heading' => '400', 'font-weight--medium' => '500',
	'letter-spacing--label' => '0.14em', 'letter-spacing--label-wide' => '0.18em',
	'letter-spacing--title' => '-0.005em', 'letter-spacing--title-wide' => '0.02em',
	'line-height--headline' => '0.95', 'line-height--title' => '1.05', 'line-height--title-small' => '1.15',
	'focus--ring' => '2px',
	'motion--quick' => '0.15s', 'motion--normal' => '0.2s', 'motion--slow' => '0.3s',
	'shadow--panel' => '8px 8px 0 var(--sn-panel-shadow)',
	'measure--short' => '46ch', 'measure--medium' => '60ch', 'measure--long' => '72ch', 'measure--full' => '80ch',
);
const MARKS  = 12;
const JSON   = 9;
const TYPED  = array(
	'label'   => array( 'font-size' => 22, 'letter-spacing' => 37 ),
	'heading' => array( 'line-height' => 2, 'letter-spacing' => 8 ),
);
const DOOR   = '/^\.sn-door-label$/'; // An h2, in the heading font of theme.json.

$root  = dirname( __DIR__ );
$files = array_diff( glob( "$root/{assets/css/,assets/css/blocks/,blocks/*/}*.css", GLOB_BRACE ), array( "$root/assets/css/print.css" ) );
$rules = 0; $lines = 0; $typed_lines = array(); $marks = array(); $corners = 0; $typed_corners = array(); $no_corner = array(); $cases = 0; $wrong_case = array(); $weights = 0; $typed_weights = array(); $own = array(); $unset = array();
foreach ( $files as $file ) {
	$name = basename( dirname( $file ) ) . '/' . basename( $file );
	$css  = (string) file_get_contents( $file );
	foreach ( screen_rules( $css ) as list( $sel, $d ) ) {
		++$rules;
		$where = "$name $sel";
		$font  = $d['font-family'] ?? '';
		$head  = str_contains( $font, '--heading' ) || preg_match( DOOR, $sel );
		$round = '50%' === ( $d['border-radius'] ?? '' );
		foreach ( preg_grep( '/^border(-(top|right|bottom|left|(block|inline)(-(start|end))?))?(-width)?$/', array_keys( $d ) ) as $prop ) {
			$lines += (int) str_contains( $d[ $prop ], '--wp--custom--line--' );
			$typed  = (string) preg_replace( '/max\(var\([^)]*\), [\d.]+px\)|(?:var|color-mix)\((?:[^()]|\([^()]*\))*\)/', '', $d[ $prop ] );
			if ( preg_match( '/[1-9][\d.]*(px|em|rem)|\b(thin|medium|thick)\b/', $typed ) && ! $round && ! preg_match( DRAWN, $sel ) ) { $typed_lines[] = "$where { $prop: {$d[ $prop ]} }"; }
		}
		foreach ( array( 'width', 'height', 'background-size' ) as $prop ) {
			if ( preg_match( '/(?<![\w.-])[1-3]px/', $d[ $prop ] ?? '' ) ) { $marks[] = "$where { $prop: {$d[ $prop ]} }"; }
		}
		foreach ( preg_grep( '/^border-.*radius$/', array_keys( $d ) ) as $prop ) {
			$named    = str_contains( $d[ $prop ], '--wp--custom--radius--' );
			$corners += (int) $named;
			if ( ! $named && ! in_array( $d[ $prop ], array( '50%', 'inherit' ), true ) && ! str_contains( $sel . $d[ $prop ], 'spotify' ) ) { $typed_corners[] = "$where { $prop: {$d[ $prop ]} }"; }
		}
		if ( ! isset( $d['border-radius'] ) && str_contains( $d['border'] ?? '', '--wp--custom--line--' ) && ! preg_match( FRAMED, $sel ) ) { $no_corner[] = $where; }
		$case = $d['text-transform'] ?? 'none';
		if ( ! in_array( $case, array( 'none', 'lowercase' ), true ) && ! str_contains( $font, '--brand' ) ) {
			++$cases;
			if ( 'var(--wp--custom--text-case--' . ( $head ? 'heading' : 'label' ) . ')' !== $case ) { $wrong_case[] = "$where { text-transform: $case }"; }
		}
		$weight   = $d['font-weight'] ?? '';
		$weights += (int) str_contains( $weight, '--wp--custom--font-weight--' );
		if ( '500' === $weight || ( $head && '400' === $weight ) ) { $typed_weights[] = "$where { font-weight: $weight }"; }
		$kind = str_contains( $case, '--label' ) ? 'label' : ( $head ? 'heading' : '' );
		foreach ( array_keys( TYPED[ $kind ] ?? array() ) as $prop ) {
			$value = $d[ $prop ] ?? 'inherit';
			if ( ! str_contains( $value, 'var(' ) && ! preg_match( '/^(inherit|normal|0)$/', $value ) ) { $own[ "$kind $prop" ][] = "$where { $prop: $value }"; }
		}
	}
	if ( in_array( basename( $file, '.css' ), LINKED, true ) ) {
		preg_match_all( '/var\(--wp--custom--(' . implode( '|', array_keys( STORED ) ) . ')\)/', $css, $m );
		$at_root = preg_match( '/^:where\(:root\) \{([^}]*)\}/m', $css, $r ) ? $r[1] : '';
		foreach ( array_unique( $m[1] ) as $var ) { if ( ! str_contains( $at_root, "\t--wp--custom--$var: " . STORED[ $var ] . ';' ) ) { $unset[] = "$name --wp--custom--$var: " . STORED[ $var ]; } }
	}
}
$json = array();
foreach ( array_merge( array( "$root/theme.json" ), glob( "$root/styles/blocks/*.json" ) ) as $file ) {
	$json = array_merge( $json, typed_in_json( json_decode( (string) file_get_contents( $file ), true )['styles'], basename( $file ) ) );
}
ok( $rules > 800, count( $files ) . " stylesheets, $rules rules read" );
none( $typed_lines, "$lines borders read a line of theme.json" );
at_most( MARKS, $marks, 'thin boxes and backgrounds type 1 to 3px' );
none( $typed_corners, "$corners boxes read a corner of theme.json" );
none( $no_corner, 'a box with a line on its four sides names its corner' );
none( $wrong_case, "$cases rules read the case of a heading in the heading font, and of a label elsewhere" );
none( $typed_weights, "$weights rules read the weight of a heading or the medium weight" );
foreach ( TYPED as $kind => $most_of ) {
	foreach ( $most_of as $prop => $most ) {
		at_most( $most, $own[ "$kind $prop" ] ?? array(), "rules for a $kind type their own $prop" );
	}
}
at_most( JSON, $json, 'values of this kind are typed in the styles of theme.json and the block styles' );
none( $unset, count( LINKED ) . ' sheets that a page links by itself set the names of this kind for a stored page, each to its value of that time' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
