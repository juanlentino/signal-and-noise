<?php
/** A value of theme.json as WordPress prints it: var:preset|color|bone is var(--wp--preset--color--bone). */
function sn_css_var( $value ) {
	return str_starts_with( $value, 'var:' ) ? 'var(--wp--' . str_replace( '|', '--', substr( $value, 4 ) ) . ')' : $value;
}

/**
 * The colors of settings.custom.color, for the suites that measure contrast.
 * The dark palette stands there too: sn_looks() reads it. A name with -share in
 * it is a part of a mix, 0% to 100%, and stays as written.
 *
 * A look's own value stands over theme.json's, as in WordPress. A value that
 * reads the palette becomes the color of the palette it is measured with.
 * Any other spelling than #rgb, #rrggbb or a palette color stops the suite:
 * its contrast functions read hex only. The line of a resting link can also be
 * transparent, which is no line.
 *
 * @param string               $look    A file with settings: theme.json, styles/high-contrast.json.
 * @param array<string,string> $palette slug => color.
 * @return array<string,string> accent-fill => color, panel-quiet-share => percentage ...
 */
function sn_custom_colors( $look, array $palette ) {
	$out = array();
	foreach ( array( 'theme.json', $look ) as $file ) {
		$set = json_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . "/$file" ), true )['settings'];
		foreach ( array_diff_key( $set['custom']['color'] ?? array(), array( 'dark' => 0 ) ) as $key => $value ) {
			$name         = strtolower( (string) preg_replace( '/(?<=[a-z0-9])[A-Z]/', '-$0', $key ) );
			if ( str_contains( $name, '-share' ) ) {
				if ( ! preg_match( '/^(?:100|\d{1,2}(?:\.\d+)?)%$/', $value ) ) {
					echo "FAIL: settings.custom.color.$key in $file is \"$value\". Write it as a percentage from 0% to 100%.\n";
					exit( 1 );
				}
				$out[ $name ] = $value;
				continue;
			}
			$out[ $name ] = preg_match( '/^var\(--wp--preset--color--([\w-]+)\)$/', sn_css_var( $value ), $m ) ? ( $palette[ $m[1] ] ?? '' ) : $value;
			if ( ! preg_match( '/^#(?:[0-9a-f]{3}){1,2}$/i', $out[ $name ] ) && array( 'link-line', 'transparent' ) !== array( $name, $value ) ) {
				echo "FAIL: settings.custom.color.$key in $file is \"$value\". Write it as #rgb, as #rrggbb or as var(--wp--preset--color--...) with a color of the palette.\n";
				exit( 1 );
			}
		}
	}
	return $out;
}

/**
 * Every look the theme ships that sets a color, on its light and on its dark side.
 *
 * A look is theme.json or a file in styles/. What it leaves out comes from
 * theme.json. The dark side has the seven colors of settings.custom.color.dark
 * in the place of the light ones, as assets/css/critical.css puts them there.
 *
 * @return array<string, array{file:string,dark:bool,colors:array<string,string>}>
 *         "root light", "root dark", "high-contrast light" ... => slug => #rrggbb.
 */
function sn_looks() {
	$root  = dirname( __DIR__, 2 );
	$read  = static fn( $file ) => json_decode( (string) file_get_contents( "$root/$file" ), true )['settings'] ?? array();
	$light = static fn( $set ) => array_column( $set['color']['palette'] ?? array(), 'color', 'slug' );
	$dark  = static fn( $set ) => $set['custom']['color']['dark'] ?? array();
	$base  = $read( 'theme.json' );
	$looks = array();
	foreach ( array( 'theme.json', ...array_map( static fn( $f ) => 'styles/' . basename( $f ), glob( "$root/styles/*.json" ) ) ) as $file ) {
		$set = $read( $file );
		if ( ! $light( $set ) && ! isset( $set['custom']['color'] ) ) { continue; }
		foreach ( array( 'color.palette, slug ' => $light( $set ), 'custom.color.dark.' => $dark( $set ) ) as $key => $colors ) {
			foreach ( preg_grep( '/^#(?:[0-9a-f]{3}){1,2}$/i', $colors, PREG_GREP_INVERT ) as $slug => $value ) {
				echo "FAIL: settings.$key$slug in $file is \"$value\". Write it as #rgb or as #rrggbb.\n";
				exit( 1 );
			}
		}
		$id    = 'theme.json' === $file ? 'root' : basename( $file, '.json' );
		$sides = array( 'light' => array_merge( $light( $base ), $light( $set ) ) );
		$sides['dark'] = array_merge( $sides['light'], $dark( $base ), $dark( $set ) );
		foreach ( $sides as $side => $colors ) {
			$looks[ "$id $side" ] = array( 'file' => $file, 'dark' => 'dark' === $side, 'colors' => array_map( 'strtolower', $colors + sn_custom_colors( $file, $colors ) ) );
		}
	}
	return $looks;
}
