<?php
/**
 * Guard: a stylesheet never names a font. It reads a role from theme.json
 * (heading, body or another row of fontFamilies), so a change there reaches
 * every rule. The styles of theme.json and of every look read the same roles.
 *
 * Two places stand apart. The name in the header keeps a font of its own
 * (docs/BRAND.md) and is the only reader of `brand`. The printed resume is
 * set in Helvetica Neue / Arial (docs/RESUME-PDF.md).
 *
 * Run: php tests/css-font-roles.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

/** Every font value of a stylesheet that is not simply inherited. */
function font_values( $css ) {
	$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	preg_match_all( '/(?<![\w-])font(?:-family)?\s*:\s*([^;}]+)/', $css, $m );
	$values = array_map( static fn( $v ) => trim( str_replace( '!important', '', $v ) ), $m[1] );
	return array_values( array_diff( $values, array( 'inherit' ) ) );
}

$root  = dirname( __DIR__ );
$theme = json_decode( (string) file_get_contents( "$root/theme.json" ), true )['settings'];
$slugs = array_column( $theme['typography']['fontFamilies'], 'slug' );
$role  = '(?:' . implode( '|', $slugs ) . ')';
ok( array() === array_diff( array( 'heading', 'body' ), $slugs ) && ! empty( $theme['custom']['fontFamily']['brand'] ), 'theme.json sets the heading, body and brand fonts' );

$files = glob( "$root/{,assets/css/,assets/css/blocks/,blocks/*/}*.css", GLOB_BRACE );
ok( count( $files ) > 30, count( $files ) . ' stylesheets read' );

$roles = 0; $brand = array(); $typed = array();
foreach ( $files as $file ) {
	$name = substr( $file, strlen( $root ) + 1 );
	foreach ( font_values( (string) file_get_contents( $file ) ) as $value ) {
		if ( preg_match( '/^(?:[\d.]+pt )?var\(--wp--preset--font-family--' . $role . '\)(?:, (?:sans-serif|monospace))?$/', $value ) ) {
			++$roles;
		} elseif ( 'var(--wp--custom--font-family--brand)' === $value ) {
			$brand[] = $name;
		} elseif ( 'assets/css/print.css' !== $name || '"Helvetica Neue", Helvetica, Arial, sans-serif' !== $value ) {
			$typed[] = "$name: $value";
		}
	}
}
ok( $roles > 100, "$roles font values read a role: " . implode( ', ', $slugs ) );
ok( array() === $typed, 'no stylesheet names a font itself' . ( $typed ? ' (' . count( $typed ) . "):\n  " . implode( "\n  ", array_slice( $typed, 0, 12 ) ) : '' ) );
$set = 0; $named = array();
foreach ( array( "$root/theme.json", ...glob( "$root/styles/{,*/}*.json", GLOB_BRACE ) ) as $file ) {
	$styles = json_decode( (string) file_get_contents( $file ), true )['styles'] ?? array();
	array_walk_recursive( $styles, static function ( $value, $key ) use ( $file, $role, &$set, &$named ) {
		if ( 'fontFamily' !== $key ) { return; }
		++$set;
		if ( ! preg_match( '/^var(?:\(--wp--preset--font-family--' . $role . '\)|:preset\|font-family\|' . $role . ')$/', $value ) ) { $named[] = basename( $file ) . ": $value"; }
	} );
}
ok( $set > 0 && array() === $named, "$set fonts in the styles of theme.json and the looks read a role" . ( $named ? ', not: ' . implode( ' | ', $named ) : '' ) );
ok( array( 'assets/css/critical.css' ) === $brand, 'one rule reads the brand font: the name in the header (tests/brand-mark.php)' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
