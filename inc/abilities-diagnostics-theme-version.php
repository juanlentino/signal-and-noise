<?php
/**
 * Abilities API: the get-theme-version callback.
 *
 * Moved verbatim out of inc/abilities-diagnostics.php, which loads it.
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Execute callback: signal-and-noise/get-theme-version.
 *
 * @since 9.1.0
 */
function sn_theme_ability_theme_version() {
	$theme         = wp_get_theme();
	$theme_version = (string) $theme->get( 'Version' );
	$theme_name    = (string) $theme->get( 'Name' );
	$template      = (string) $theme->get_template();

	$is_block = (bool) wp_is_block_theme();

	$wp_version = (string) wp_get_wp_version();

	return array(
		'theme_version'  => $theme_version,
		'theme_name'     => $theme_name,
		'theme_template' => $template,
		'is_block_theme' => $is_block,
		'supports_fse'   => $is_block,
		'wp_version'     => $wp_version,
	);
}
