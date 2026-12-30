<?php
/**
 * Signal & Noise — per-Page bespoke stylesheets (v10.36.0).
 *
 * /now and /about/uses are CMS Pages whose post_content reproduces the theme's
 * "dossier" markup (sn-now-* / sn-uses-* classes; the companion plugin's
 * content-migrations.php generates it from the Content text boxes). /accessibility
 * is a CMS Page whose seeded block content carries the sn-a11y-* classes.
 * These bespoke stylesheets style that markup and are loaded only on their Pages.
 *
 * Pre-flip these were enqueued by the virtual-route templates
 * (page-now-template.php / page-uses-template.php / page-accessibility-template.php);
 * those routes are gone, so the enqueue moved here, keyed on the real Pages.
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue now.css on /now, uses.css on /about/uses, accessibility.css on
 * /accessibility, workflow.css on /workflow, and resume.css on /resume. All depend on the shared
 * sn-components stylesheet, as the old route enqueues did. The Spanish page of
 * each has the same sheet: /cv/ is the one of /resume.
 */
function sn_enqueue_cms_page_styles() {
	$sheets = array(
		'now'           => array( 'sn-now', 'assets/css/now.css' ),
		'about/uses'    => array( 'sn-uses', 'assets/css/uses.css' ),
		'accessibility' => array( 'sn-a11y', 'assets/css/accessibility.css' ),
		'workflow'      => array( 'sn-workflow', 'assets/css/workflow.css' ),
		'resume'        => array( 'sn-resume', 'assets/css/resume.css' ),
	);
	$english = is_page() ? sn_pages_es_original( get_queried_object_id() ) : 0;
	$english = $english ? get_page_uri( $english ) : '';
	foreach ( $sheets as $page => list( $handle, $css ) ) {
		if ( is_page( $page ) || $page === $english ) {
			wp_enqueue_style( $handle, get_theme_file_uri( $css ), array( 'sn-components' ), sn_asset_ver( $css ) );
			return;
		}
	}
}
add_action( 'wp_enqueue_scripts', 'sn_enqueue_cms_page_styles', 30 );
