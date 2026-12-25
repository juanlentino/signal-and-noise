<?php
/** A value of theme.json as WordPress prints it: var:preset|color|bone is var(--wp--preset--color--bone). */
function sn_css_var( $value ) {
	return str_starts_with( $value, 'var:' ) ? 'var(--wp--' . str_replace( '|', '--', substr( $value, 4 ) ) . ')' : $value;
}

/**
 * The colors of settings.custom.color, for the suites that measure contrast.
 *
 * A look's own value stands over theme.json's, as in WordPress. A value that
 * reads the palette becomes the color of the palette it is measured with.
 * Any other spelling than #rgb, #rrggbb or a palette color stops the suite:
 * its contrast functions read hex only.
 *
 * @param string               $look    A file with settings: theme.json, styles/high-contrast.json.
 * @param array<string,string> $palette slug => color.
 * @return array<string,string> accent-fill => color, accent-fill-text => color.
 */
function sn_custom_colors( $look, array $palette ) {
	$out = array();
	foreach ( array( 'theme.json', $look ) as $file ) {
		$set = json_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . "/$file" ), true )['settings'];
		foreach ( $set['custom']['color'] ?? array() as $key => $value ) {
			$name         = strtolower( (string) preg_replace( '/(?<=[a-z0-9])[A-Z]/', '-$0', $key ) );
			$out[ $name ] = preg_match( '/^var\(--wp--preset--color--([\w-]+)\)$/', sn_css_var( $value ), $m ) ? ( $palette[ $m[1] ] ?? '' ) : $value;
			if ( ! preg_match( '/^#(?:[0-9a-f]{3}){1,2}$/i', $out[ $name ] ) ) {
				echo "FAIL: settings.custom.color.$key in $file is \"$value\". Write it as #rgb, as #rrggbb or as var(--wp--preset--color--...) with a color of the palette.\n";
				exit( 1 );
			}
		}
	}
	return $out;
}
