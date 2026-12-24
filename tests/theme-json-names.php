<?php
/**
 * Guard: the names of theme.json and the rules that read them belong together.
 *
 * A rule that reads a name theme.json does not set has no value. A name under
 * settings.custom that no rule reads changes nothing. Text that stands on the
 * accent reads the two names made for it, so a look can set that pair.
 *
 * Run: php tests/theme-json-names.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

/** Every name below settings.custom as WordPress prints it: displayTight is display-tight. */
function custom_names( array $set, $prefix = 'custom' ) {
	$names = array();
	foreach ( $set as $key => $value ) {
		$name  = $prefix . '--' . strtolower( (string) preg_replace( '/(?<=[a-z0-9])[A-Z]/', '-$0', $key ) );
		$names = array_merge( $names, is_array( $value ) ? custom_names( $value, $name ) : array( $name ) );
	}
	return $names;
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

$read = array(); $on_accent = array();
foreach ( $files as $file ) {
	$text = (string) file_get_contents( $file );
	if ( str_ends_with( $file, '.css' ) ) { $text = (string) preg_replace( '#/\*.*?\*/#s', '', $text ); }
	// Both spellings: var(--wp--custom--air--lg), and "var:custom|air|lg" in the saved settings of a block.
	preg_match_all( '/(?:--wp--|var:)((?:preset|custom)(?:--|\|)[\w|-]*\w)/', $text, $m );
	foreach ( $m[1] as $name ) { $read[ str_replace( '|', '--', $name ) ][] = substr( $file, strlen( $root ) + 1 ); }

	preg_match_all( '/([^{};]+)\{([^{}]*)\}/', $text, $rules, PREG_SET_ORDER );
	foreach ( str_ends_with( $file, '.css' ) ? $rules : array() as $rule ) {
		if ( preg_match( '/background(-color)?:\s*var\(--wp--preset--color--blood\)/', $rule[2] ) && preg_match( '/(?<![\w-])color:/', $rule[2] ) ) {
			$on_accent[] = basename( $file ) . ' ' . trim( $rule[1] );
		}
	}
}
$read = array_filter( $read, static fn( $name ) => 1 === preg_match( '/^(custom|preset--(color|font-family|font-size|spacing))--/', $name ), ARRAY_FILTER_USE_KEY );
ok( count( $files ) > 150 && count( $read ) > 50, count( $files ) . ' files read ' . count( $read ) . ' names' );

$unset = array_diff_key( $read, array_flip( $names ) );
ok( array() === $unset, 'theme.json sets every name that is read' . implode( '', array_map( static fn( $name, $in ) => "\n  $name in $in[0]", array_keys( $unset ), $unset ) ) );
$unread = array_diff( $custom, array_keys( $read ) );
ok( array() === $unread, 'every name of settings.custom is read' . ( $unread ? ': not ' . implode( ', ', $unread ) : '' ) );
ok( array() === preg_grep( '/[A-Z]/', array_keys( $set['custom']['color'] ) ), 'colors of settings.custom are spelled as in the variable, so the Styles screen can show which palette color they are' );
ok( array() === $on_accent, 'text on the accent reads custom--color--accent-fill and custom--color--accent-fill-text' . ( $on_accent ? ', not here:' . "\n  " . implode( "\n  ", $on_accent ) : '' ) );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
