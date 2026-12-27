<?php
/**
 * What inc/palettes.php reads, for a suite without WordPress: the settings of
 * theme.json, as a site serves them that has no saved copy of a look.
 */
function wp_get_global_settings( $path = array() ) {
	$node = json_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . '/theme.json' ), true )['settings'];
	foreach ( $path as $key ) { $node = $node[ $key ]; }
	return $node;
}
require_once __DIR__ . '/../../inc/abilities-diagnostics-design-tokens-helpers.php';
require_once __DIR__ . '/../../inc/palettes.php';
