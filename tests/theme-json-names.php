<?php
/**
 * Guard: the names of theme.json and the rules that read them belong together.
 *
 * A rule that reads a name theme.json does not set has no value. A name under
 * settings.custom that no rule reads changes nothing. The same goes for a misspelled
 * name in a look. Eight names are for the plugin, four for its public pages and four for
 * the share images it draws: theme.json or a look may set them, and no rule here reads them. Text that stands on the
 * accent reads the two names made for it, so a look can set that pair. The two
 * names go together: one of them beside another color is a pair nobody set, and
 * so is a fill that names no text color. The play button carries a drawn mark.
 * Where the fill is the only sign of focus it is the accent itself, with the
 * color of the page on it: contrast-baseline measures that pair in every look.
 * A hover fill never covers it: it stands before the focus rule or leaves focus
 * out. A rule that gives the drawings a palette of their own sets the colors of
 * settings.custom that a drawing reads as well, with two different accents.
 * Words, lines and focus rings read the accent itself: a look may set a pale fill.
 *
 * Run: php tests/theme-json-names.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

require_once __DIR__ . '/lib/custom-colors.php';

/** Every name below settings.custom as WordPress prints it: displayTight is display-tight. */
function custom_names( array $set, $prefix = 'custom' ) {
	$names = array();
	foreach ( $set as $key => $value ) {
		$name  = $prefix . '--' . strtolower( (string) preg_replace( '/(?<=[a-z0-9])[A-Z]/', '-$0', $key ) );
		$names = array_merge( $names, is_array( $value ) ? custom_names( $value, $name ) : array( $name ) );
	}
	return $names;
}

/** The color a value reads: custom--color--accent-fill. A plain color stays as written. */
function color_name( $value ) {
	$value = sn_css_var( trim( (string) $value ) );
	return preg_match( '/^var\(\s*--wp--([\w-]+)/', $value, $m ) ? $m[1] : $value;
}

const ON_ACCENT = array( 'custom--color--accent-fill', 'custom--color--accent-fill-text' );
const ACCENT    = 'preset--color--blood';

/** What only the plugin reads: its public pages, and the share images it draws. docs/REDESIGN.md. */
const FOR_PLUGIN = array( 'custom--shadow--block', 'custom--shadow--block-hover', 'custom--font-weight--label', 'custom--motion--plugin', 'custom--share-image--ground', 'custom--share-image--text', 'custom--share-image--quiet', 'custom--share-image--accent' );

/** The one ring that stands on a panel: a look keeps the fill at 3 to 1 there, tests/front-end-css-contrast.php measures it. */
const RING_ON_PANEL = '.sn-kbdn-toggle input:focus-visible';

/** True where a fill and its text touch the accent and are not the two names made for that. */
function wrong_pair( $fill, $text ) {
	$pair = array( color_name( $fill ), color_name( $text ) );
	return ON_ACCENT !== $pair && ( ACCENT === $pair[0] || array_intersect( ON_ACCENT, $pair ) );
}

/** Every place in the styles of theme.json or of a look that fills with one color and writes on it. */
function wrong_pairs_of_json( array $node, $path ) {
	$bad = isset( $node['color']['background'] ) && wrong_pair( $node['color']['background'], $node['color']['text'] ?? '' ) ? array( $path ) : array();
	foreach ( array_filter( $node, 'is_array' ) as $key => $child ) { $bad = array_merge( $bad, wrong_pairs_of_json( $child, "$path $key" ) ); }
	return $bad;
}

/** Every place in the styles of theme.json or of a look that writes or outlines with the fill. */
function fill_as_ink( array $node, $path ) {
	$inks = array_map( 'color_name', array( $node['color']['text'] ?? '', $node['outline']['color'] ?? '' ) );
	$bad  = in_array( ON_ACCENT[0], $inks, true ) ? array( $path ) : array();
	foreach ( array_filter( $node, 'is_array' ) as $key => $child ) { $bad = array_merge( $bad, fill_as_ink( $child, "$path $key" ) ); }
	return $bad;
}

$root   = dirname( __DIR__ );
$set    = json_decode( (string) file_get_contents( "$root/theme.json" ), true )['settings'];
$custom = custom_names( $set['custom'] );
$names  = $custom;
foreach ( array( 'color' => $set['color']['palette'], 'font-family' => $set['typography']['fontFamilies'], 'font-size' => $set['typography']['fontSizes'], 'spacing' => $set['spacing']['spacingSizes'] ) as $kind => $rows ) {
	foreach ( $rows as $row ) { $names[] = "preset--$kind--{$row['slug']}"; }
}

$files = array( "$root/theme.json" );
foreach ( array( 'assets', 'blocks', 'inc', 'parts', 'patterns', 'styles', 'templates' ) as $dir ) {
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/$dir", FilesystemIterator::SKIP_DOTS ) ) as $file ) {
		if ( preg_match( '/\.(css|html|js|json|php)$/', (string) $file ) ) { $files[] = (string) $file; }
	}
}

$read = array(); $on_accent = array(); $as_ink = array(); $bare = 0; $bad_focus = array(); $marks = array(); $bad_marks = array(); $scopes = array(); $bad_scopes = array(); $drawn = array();
foreach ( $files as $file ) {
	$text = str_ends_with( $file, '.php' ) ? php_strip_whitespace( $file ) : (string) file_get_contents( $file );
	if ( preg_match( '/\.(css|js)$/', $file ) ) { $text = (string) preg_replace( '#/\*.*?\*/|(?<=\s)//\s[^\n]*#s', '', $text ); } // A name in a comment is not read.
	// Both spellings: var(--wp--custom--air--lg), and "var:custom|air|lg" in the saved settings of a block.
	// A rule that sets a name (--wp--custom--air--lg: 1rem) does not read it.
	preg_match_all( '/(?:--wp--|var:)((?:preset|custom)(?:--|\|)[\w|-]*\w)(?![\w-]|\s*:)/', $text, $m );
	foreach ( $m[1] as $name ) { $read[ str_replace( '|', '--', $name ) ][] = substr( $file, strlen( $root ) + 1 ); }

	preg_match_all( '/([^{};]+)\{([^{}]*)\}/', $text, $rules, PREG_SET_ORDER );
	foreach ( str_ends_with( $file, '.css' ) ? $rules : array() as $rule ) {
		$where = basename( $file ) . ' ' . trim( $rule[1] );
		$fills = preg_match( '/background(?:-color)?:([^;]+)/', $rule[2], $fill ) && ( ACCENT === color_name( $fill[1] ) || in_array( color_name( $fill[1] ), ON_ACCENT, true ) );
		$ink   = preg_match( '/(?<![\w-])color:([^;]+)/', $rule[2], $ink ) ? $ink[1] : '';
		$mark  = preg_match( '/sn-disco-play-circle|sn-disco-track__play(:hover|:focus-visible|\.is-playing)/', $rule[1] );
		if ( RING_ON_PANEL !== trim( $rule[1] ) && preg_match( '/(?<![\w-])(?:color|outline(?:-color)?|text-decoration(?:-color)?|fill|stroke):[^;]*--accent-fill(?![\w-])/', $rule[2] ) ) { $as_ink[] = $where; }
		$focus = (string) current( preg_grep( '/:focus-visible$/', array_map( 'trim', explode( ',', $rule[1] ) ) ) );
		if ( $fills && '' !== $focus && preg_match( '/outline:\s*(none|0)/', $rule[2] ) && ! preg_match( '/' . preg_quote( $focus, '/' ) . '\s*\{[^}]*outline:\s*(?:[1-9]|var\()/', $text ) ) {
			++$bare;
			if ( array( ACCENT, 'preset--color--void' ) !== array( color_name( $fill[1] ), color_name( $ink ) ) ) { $bad_focus[] = $where; }
			$hover = str_replace( ':focus-visible', ':hover', $focus );
			foreach ( $rules as $other ) {
				$over = trim( $other[1] );
				if ( str_contains( $over, $hover ) && ( $over !== $hover || strpos( $text, $other[0] ) > strpos( $text, $rule[0] ) ) && ! str_contains( $over, ':not(:focus-visible)' ) && str_contains( $other[2], 'background' ) ) { $bad_focus[] = basename( $file ) . " $over"; }
			}
		} elseif ( isset( $fill[1] ) && ( '' !== $ink || ( ! $mark && ACCENT !== color_name( $fill[1] ) ) ) && wrong_pair( $fill[1], $ink ) ) {
			$on_accent[] = $where;
		}
		// What a drawing reads: its own rules, and those for any element, such as ::selection.
		if ( preg_match( '/content svg|provenance-svg|(?:^|,)\s*(?:\*|:(?!root|where|is\())/', $rule[1] ) ) {
			preg_match_all( '/var\(\s*(--wp--custom--color--[\w-]+)/', $rule[2], $colors );
			$drawn = array_merge( $drawn, $colors[1] );
		}
		if ( preg_match( '/--wp--preset--color--\w+:/', $rule[2] ) && ! str_starts_with( trim( $rule[1] ), ':root' ) ) {
			$scopes[ $where ] = $rule[2];
			preg_match_all( '/--wp--custom--color--accent-fill(?:-text)?:\s*([^;]+)/', $rule[2], $two );
			if ( count( $two[1] ) !== count( array_unique( $two[1] ) ) ) { $bad_scopes[] = "$where: the fill and its text have one color"; }
		}
		// The play and pause marks are drawn with borders, so they have no text color to read.
		if ( $mark && str_contains( $rule[2], 'color--' ) && ! str_contains( $rule[2], 'outline: var(' ) ) {
			$marks[] = $where;
			$want    = ON_ACCENT[ (int) (bool) preg_match( '/::after|__icon/', $rule[1] ) ];
			preg_match_all( '/--wp--([a-z]+--color--[\w-]+)/', $rule[2], $colors );
			if ( array( $want ) !== array_values( array_unique( $colors[1] ) ) ) { $bad_marks[] = $where; }
		}
	}
	if ( 'theme.json' === basename( $file ) || str_starts_with( $file, "$root/styles/" ) ) {
		$styles    = json_decode( $text, true )['styles'] ?? array();
		$on_accent = array_merge( $on_accent, wrong_pairs_of_json( $styles, basename( $file ) ) );
		$as_ink    = array_merge( $as_ink, fill_as_ink( $styles, basename( $file ) ) );
	}
}
foreach ( $scopes as $where => $sets ) {
	foreach ( array_unique( $drawn ) as $name ) { if ( ! str_contains( $sets, "$name:" ) ) { $bad_scopes[] = "$where: $name"; } }
}
$read = array_filter( $read, static fn( $name ) => 1 === preg_match( '/^(custom|preset--(color|font-family|font-size|spacing))--/', $name ), ARRAY_FILTER_USE_KEY );
ok( count( $files ) > 150 && count( $read ) > 50, count( $files ) . ' files read ' . count( $read ) . ' names' );

$unset = array_diff_key( $read, array_flip( $names ) );
ok( array() === $unset, 'theme.json sets every name that is read' . implode( '', array_map( static fn( $name, $in ) => "\n  $name in $in[0]", array_keys( $unset ), $unset ) ) );
$unread = array_diff( $custom, array_keys( $read ), FOR_PLUGIN );
ok( array() === $unread, 'every name of settings.custom is read, here or by the plugin' . ( $unread ? ': not ' . implode( ', ', $unread ) : '' ) );
foreach ( array( 'line-strong' => 18, 'panel' => 2, 'panel-text' => 2 ) as $name => $least ) {
	$count = count( preg_grep( '/\.css$/', $read[ "custom--color--$name" ] ?? array() ) );
	ok( $count >= $least, "$count places in the stylesheets read color.$name" . ( $count >= $least ? '' : ", not $least: a line or a panel reads another color again" ) );
}
$unknown = array();
foreach ( glob( "$root/styles/{,*/}*.json", GLOB_BRACE ) as $file ) {
	foreach ( array_diff( custom_names( json_decode( (string) file_get_contents( $file ), true )['settings']['custom'] ?? array() ), $custom, FOR_PLUGIN ) as $name ) { $unknown[] = basename( $file ) . ": $name"; }
}
ok( array() === $unknown, 'a look sets only names of settings.custom that theme.json sets, or that the plugin reads' . ( $unknown ? ', not ' . implode( ', ', $unknown ) : '' ) );
ok( array() === preg_grep( '/[A-Z]/', array_keys( $set['custom']['color'] ) ), 'colors of settings.custom are spelled as in the variable, so the Styles screen can show which palette color they are' );
ok( array() === $on_accent, 'text on the accent reads custom--color--accent-fill and custom--color--accent-fill-text' . ( $on_accent ? ', not here:' . "\n  " . implode( "\n  ", $on_accent ) : '' ) );
ok( array() === $as_ink, 'words, lines and focus rings read the accent itself (blood), not its fill, but for the ring on a panel' . ( $as_ink ? ', not here:' . "\n  " . implode( "\n  ", $as_ink ) : '' ) );
ok( $bare > 0 && array() === $bad_focus, "$bare controls show focus by their fill alone, and it is the accent itself" . ( $bad_focus ? ', not here:' . "\n  " . implode( "\n  ", $bad_focus ) : '' ) );
ok( 1 === count( $scopes ) && count( $drawn ) > 1 && array() === $bad_scopes, count( $scopes ) . ' rule gives the drawings a palette of their own, and the colors of settings.custom that they read' . ( $bad_scopes ? ', not here:' . "\n  " . implode( "\n  ", $bad_scopes ) : '' ) );
ok( 7 === count( $marks ) && array() === $bad_marks, count( $marks ) . ' rules draw the play and pause marks, each in the fill or in the text made for it' . ( $bad_marks ? ', not here:' . "\n  " . implode( "\n  ", $bad_marks ) : '' ) );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
