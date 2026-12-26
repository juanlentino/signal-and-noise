<?php
/**
 * Guard: no template, part, pattern, block, PHP file or script types a color, a font, a
 * size, capitals, a weight, a line, a corner, a shadow or the time of a transition. It
 * reads a name that theme.json sets. css-no-typed-design holds the stylesheets.
 *
 * Read are the attributes of blocks, and every property that stands with its value in
 * markup, in a drawing or in a string. Not read: comments, widths and places, a font
 * size without a unit in a drawing, how long a script waits or el.animate() runs, a color
 * word that code picks from two, and the one-word name of a font in text that does not say
 * "font" or "typography" shortly before it.
 * ALLOWED lists what stays typed, how often, and why. One more or one less is red.
 *
 * Run: php tests/markup-no-typed-design.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/lib/typed-design.php';
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

/** What stays typed: kind, file, how many, why. */
const ALLOWED = array(
	array( 'line', '/^blocks\/meta-nav\/render\.php$/', 5, 'the strokes of five small drawings, measured in the units of the drawing' ),
	array( 'corner', '/^inc\/frontend-filters\.php$/', 2, 'the player of Spotify has a corner of its own: the one it comes with, and the square one it gets' ),
	array( 'font', '/^inc\/og-fonts\.php$/', 2, 'share images are drawn from font files, not from the page' ),
	array( 'color', '/^inc\/editorial-conventions\.php$/', 1, 'the example of a figure: in a feed no name exists, so the color stands after the comma' ),
	array( 'weight', '/^inc\/editorial-conventions\.php$/', 1, 'the example of a figure: its title is bold' ),
	array( 'line', '/^inc\/editorial-conventions\.php$/', 1, 'the example of a figure: a line in the units of the drawing' ),
	array( 'font', '/^inc\/editorial-conventions\.php$/', 1, 'a sentence that says a figure takes the font of the page' ),
);
const PROPERTY = '(?:font(?:-?family|-?weight|-?size)?|text-?(?:transform|decoration[\w-]*|shadow)|border[\w-]*|outline[\w-]*|(?:box-?)?shadow|[\w-]*radius|background[\w-]*|[\w-]*color|fill|stroke(?:-?width)?|filter|transition)';

/** The text of a file without its comments. In PHP the strings are put together, and a value that PHP works out counts as a name. */
function readable( $ext, $text ) {
	if ( 'js' === $ext ) { return (string) preg_replace( '~("(?:\\\\.|[^"\\\\\n])*"|\'(?:\\\\.|[^\'\\\\\n])*\'|`(?:\\\\.|[^`\\\\])*`)|//[^\n]*|/\*.*?\*/~s', '$1', $text ); }
	if ( 'php' !== $ext ) { return $text; }
	$out = '';
	foreach ( token_get_all( $text ) as $token ) {
		list( $id, $piece ) = is_array( $token ) ? $token : array( 0, $token );
		if ( in_array( $id, array( T_COMMENT, T_DOC_COMMENT, T_WHITESPACE ), true ) || '.' === $piece ) { continue; }
		$out .= match ( true ) {
			T_CONSTANT_ENCAPSED_STRING === $id => '"' === $piece[0] ? stripcslashes( substr( $piece, 1, -1 ) ) : strtr( substr( $piece, 1, -1 ), array( "\\'" => "'" ) ),
			T_ENCAPSED_AND_WHITESPACE === $id  => stripcslashes( $piece ),
			in_array( $id, array( T_INLINE_HTML, T_LNUMBER, T_DNUMBER ), true ) => $piece,
			T_DOUBLE_ARROW === $id             => ':',
			in_array( $piece, array( ';', ',', '[', ']', '{', '}', '(', ')' ), true ) || T_OPEN_TAG === $id => "\n",
			'"' === $piece                     => '',
			default                            => 'var(--php)',
		};
	}
	return (string) preg_replace( '/(var\(--php\))+/', 'var(--php)', $out );
}
/** The design values in the attributes of a block: property and value. */
function of_block( array $attributes, $path = '' ) {
	$out = array();
	foreach ( $attributes as $key => $value ) {
		$at = "$path.$key";
		if ( is_array( $value ) ) { $out = array_merge( $out, of_block( $value, $at ) ); continue; }
		if ( ! ( is_string( $value ) || is_int( $value ) ) || ! preg_match( '/\.style\.|\.custom\w*(?:Color|Gradient)/', $at ) ) { continue; } // The other attributes hold the slug of a preset.
		$property = match ( true ) {
			str_contains( $at, 'radius' ) => 'border-radius',
			1 === preg_match( '/\.(border|outline)\..*width$/i', $at ) => 'border-width',
			str_contains( $at, 'shadow' ) => 'box-shadow',
			1 === preg_match( '/color|duotone|gradient/i', $at ) => 'color',
			default => strtolower( (string) preg_replace( '/[A-Z]/', '-$0', (string) $key ) ),
		};
		$out[] = array( $property, (string) preg_replace_callback( '/var:([\w|-]+)/', static fn( $m ) => 'var(--wp--' . str_replace( '|', '--', $m[1] ) . ')', (string) $value ) );
	}
	return $out;
}
/** What finds the names of these fonts in text. A name of one word can be an ordinary word too, so it counts only shortly after "font" or "typography". */
function font_names( array $families ) {
	$names = array_filter( array_column( $families, 'name' ) );
	return implode( '|', array_map( static fn( $name ) => ( str_contains( $name, ' ' ) ? '' : '(?i:font|typograph)[^\n<>]{0,80}?\K(?<![\w-])' ) . preg_quote( $name, '/' ), $names ) ) ?: '(?!)';
}
/** Every design value that a file types itself: kind and place. */
function typed_in( $ext, $text, $fonts = '(?!)' ) {
	$pairs = array(); $found = array();
	if ( 'json' === $ext ) { $pairs = of_block( json_decode( $text, true ) ?? array() ); }
	$text  = (string) preg_replace_callback( '/<!-- wp:[\w\/-]+ (\{.*?\}) \/?-->/s', static function ( $m ) use ( &$pairs ) {
		$pairs = array_merge( $pairs, of_block( json_decode( $m[1], true ) ?? array( 'style' => array( 'font-family' => 'a block that cannot be read' ) ) ) );
		return '';
	}, readable( $ext, $text ) );
	$text = (string) preg_replace( '/\b(border|outline)["\']?\s*:[\s{]*(?:var\(--php\)\s*)?["\']?width\b/', '$1-width', $text ); // The width of a line in a list of settings.
	$text = (string) preg_replace_callback( '/(?<![\w-])(' . PROPERTY . ')["\']?\s*[:=,]\s*["\']?((?:[^;,"\'}\n()<>]|\((?:[^()]|(?2))*\)|, )+)/i', static function ( $m ) use ( &$pairs ) {
		$property = strtolower( (string) preg_replace( '/(?<=[a-z])[A-Z]/', '-$0', $m[1] ) );
		if ( 'font' !== $property || preg_match( '/\d(px|r?em|pt|%)/', $m[2] ) ) { $pairs[] = array( $property, trim( $m[2] ) ); }
		return '';
	}, $text );
	foreach ( $pairs as list( $property, $value ) ) {
		$kind = 'stroke-width' === $property ? ( (float) $value > 0 ? 'line' : '' ) : typed_kind( $property, $value );
		if ( '' !== $kind ) { $found[] = array( $kind, "$property: $value" ); }
	}
	foreach ( array( 'color' => '/(?<![&\w])#(?:[0-9a-f]{3,4}){1,2}(?![\w-])|\b(?:rgb|hsl|hwb|lab|lch|oklab|oklch)a?\([\s\d.]/i', 'font' => "/(?<![\w-])(?:$fonts)(?![\w-])|[\w-]+\.(?:woff2?|ttf|otf)\b/" ) as $kind => $alone ) {
		preg_match_all( $alone, $text, $m );
		foreach ( $m[0] as $value ) { $found[] = array( $kind, $value ); }
	}
	return $found;
}

$root  = dirname( __DIR__ );
$names = font_names( json_decode( (string) file_get_contents( "$root/theme.json" ), true )['settings']['typography']['fontFamilies'] );
$typed = array(); $used = array_fill( 0, count( ALLOWED ), array() );
foreach ( array( 'templates' => 15, 'parts' => 3, 'patterns' => 8, 'blocks' => 30, 'inc' => 120, 'assets/js' => 10 ) as $dir => $least ) {
	$read = 0;
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/$dir", FilesystemIterator::SKIP_DOTS ) ) as $file ) {
		$ext = $file->getExtension();
		if ( ! in_array( $ext, array( 'html', 'php', 'js', 'json' ), true ) ) { continue; }
		++$read;
		$place = substr( (string) $file, strlen( $root ) + 1 );
		foreach ( typed_in( $ext, (string) file_get_contents( (string) $file ), $names ) as list( $kind, $what ) ) {
			foreach ( ALLOWED as $i => $one ) {
				if ( $kind === $one[0] && preg_match( $one[1], $place ) ) { $used[ $i ][] = "$place: $what"; continue 2; }
			}
			$typed[ $kind ][] = "$place: $what";
		}
	}
	ok( $read >= $least, "$read files of $dir are read" );
}
foreach ( array( 'color', 'font', 'size', 'capitals', 'weight', 'line', 'corner', 'shadow', 'time' ) as $kind ) {
	$bad = $typed[ $kind ] ?? array();
	ok( ! $bad, "no file types a value of the kind $kind" . ( $bad ? ', not here:' . "\n  " . implode( "\n  ", $bad ) : '' ) );
}
foreach ( ALLOWED as $i => list( $kind, $where, $count, $why ) ) {
	ok( count( $used[ $i ] ) === $count, "$count typed ($kind): $why" . ( count( $used[ $i ] ) === $count ? '' : ', but ' . count( $used[ $i ] ) . " match $where:\n  " . implode( "\n  ", $used[ $i ] ) ) );
}

/** The same value as a declaration and as an attribute of a block. */
$planted = array(
	'color'    => array( 'color:#123', '{"color":{"text":"rgb(1 2 3)"}}' ),
	'font'     => array( 'font-family:Georgia', '{"typography":{"fontFamily":"Georgia"}}' ),
	'size'     => array( 'font-size:13px', '{"typography":{"fontSize":"13px"}}' ),
	'capitals' => array( 'text-transform:uppercase', '{"typography":{"textTransform":"uppercase"}}' ),
	'weight'   => array( 'font-weight:700', '{"typography":{"fontWeight":"700"}}' ),
	'line'     => array( 'border-top:1px solid', '{"border":{"width":"1px"}}' ),
	'corner'   => array( 'border-radius:4px', '{"border":{"radius":"4px"}}' ),
	'shadow'   => array( 'box-shadow:0 1px 3px var(--x)', '{"shadow":"0 1px 3px var(--x)"}' ),
	'time'     => array( 'transition:color 0.2s', '{"transition":"color 0.2s"}' ),
	''         => array( 'transition:color var(--x);color:var(--x);font-family:var(--y);font-size:0.9em;border:0 solid;box-shadow:none', '{"border":{"width":"var(--x)","radius":"var(--y)"},"color":{"text":"var:preset|color|bone"},"typography":{"fontWeight":"var(--z)"},"layout":{"width":"55%"}}' ),
);
$written = array(
	'html' => array( '<p style="%1$s">x</p>', '<!-- wp:group {"style":%2$s} -->', '<!-- wp:post-date {"textColor":"white","style":%2$s} /-->' ),
	'php'  => array( '<?php echo \'<p style="\' . $a . \';%1$s">x</p>\';', '<?php $a = "%1$s";', '<?php ?><!-- wp:group {"style":%2$s} -->', '<?php $a = \'<!-- wp:group {"style":%2$s} -->\';' ),
	'json' => array( '{"example":{"attributes":{"style":%2$s}}}', '{"attributes":{"style":{"type":"object","default":%2$s}}}' ),
	'js'   => array( 'el.style.cssText = \'%1$s\';', 'x = { style: %2$s };', "/* it's */ el.innerHTML = '<p style=\"%1\$s\">';" ),
);
foreach ( $written as $ext => $shapes ) {
	$wrong = array();
	foreach ( $planted as $kind => $two ) {
		foreach ( $shapes as $shape ) {
			$text = sprintf( $shape, ...$two );
			$seen = array_unique( array_column( typed_in( $ext, $text ), 0 ) );
			if ( array_filter( array( $kind ) ) !== $seen ) { $wrong[] = "$text: " . ( implode( ', ', $seen ) ?: 'nothing' ); }
		}
	}
	ok( ! $wrong, count( $shapes ) . " ways to write each kind in a .$ext file are seen, and names are not" . ( $wrong ? ', not here:' . "\n  " . implode( "\n  ", $wrong ) : '' ) );
}
$alone = array( 'color' => array( 'html' => '<path fill="red">', 'json' => '{"example":{"attributes":{"customGradient":"linear-gradient(90deg,#123,#456)"}}}', 'js' => "x = on ? '#fff' : '';", 'php' => '<?php $a = array( "borderColor" => "#abcdef" );' ), 'weight' => array( 'php' => '<?php $a = array( "font-weight" => 700 );', 'html' => '<!-- wp:group {"style":{"typography":{"fontWeight":700}}} -->', 'js' => 'x.style.fontWeight = 700;' ), 'line' => array( 'html' => '<path stroke-width="2">', 'php' => '<?php $a = array( "border" => array( "width" => "1px" ) );', 'js' => "x.style.borderWidth = '2px';" ), 'font' => array( 'php' => '<?php $a = "Fonts: Inter";', 'html' => '<p>Set in DM Mono</p>', 'js' => "load( 'a/b.woff2' );" ), '' => array( 'js' => "// color: #fff\n/* font-weight: 700 */ go( '/#top', '&#8599;' );", 'php' => "<?php /* color: #fff */ // border: 1px\n# x\n\$a = '&#8470; Inter';", 'html' => '<a href="#add-to">x</a>', 'json' => '{"description":"A font for International, DM Monograph"}' ) );
$wrong = array();
foreach ( $alone as $kind => $texts ) { foreach ( $texts as $ext => $text ) { if ( array_filter( array( $kind ) ) !== array_unique( array_column( typed_in( $ext, $text, font_names( array( array( 'name' => 'Inter' ), array( 'name' => 'DM Mono' ), array( 'slug' => 'x' ) ) ) ), 0 ) ) ) { $wrong[] = $text; } } }
ok( ! $wrong, 'values in a drawing, in a list of settings and in a script are seen, and comments, places, characters, an ordinary word and a longer word are not' . ( $wrong ? ', not here: ' . implode( '; ', $wrong ) : '' ) );
ok( '(?!)' === font_names( array( array( 'slug' => 'x' ) ) ), 'font rows without a name look for nothing' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
