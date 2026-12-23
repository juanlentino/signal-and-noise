<?php
/**
 * Signal & Noise — WP-native update integration.
 *
 * Hooks into WordPress's standard update system so this theme appears
 * in wp-admin/update-core.php and Appearance → Themes alongside other
 * themes. Polls the GitHub Tags API every 12h (cached in a site
 * transient) to compare local version against the latest tagged release,
 * and offers it through core's Update URI hook (`update_themes_github.com`).
 *
 * Two install paths coexist, and both install the archive of a tag:
 *   - **WP UI:** wp-admin, Updates, Update Now. WP downloads the GitHub tag
 *     ZIP, the upgrader_source_selection rename drops the version suffix, and
 *     WP replaces the theme folder with it.
 *   - **Workflow:** `gh workflow run deploy.yml --ref vX.Y.Z --repo juanlentino/signal-and-noise`
 *     builds the archive of that tag and syncs it into the theme folder.
 *
 * A release archive has no .git folder, so an update sets none aside.
 *
 * What this file provides:
 *   - Version visibility in wp-admin (badge + "Up to date" / "Update
 *     Available" on update-core.php and Appearance → Themes).
 *   - Health signal — local Version != GitHub latest means no update
 *     has landed yet via either path.
 *   - GitHub tag → install via upgrader_source_selection rename so WP
 *     installs to the correct stylesheet slug.
 *
 * Added in v8.5.0 (2026-05-16). Reworked in v8.5.1 (2026-05-16) to
 * remove the WP_Error gate.
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The parts, in the original top-to-bottom order.
require_once __DIR__ . '/wp-update-integration-constants.php';
require_once __DIR__ . '/wp-update-integration-failures.php';
require_once __DIR__ . '/wp-update-integration-failure-report.php';
require_once __DIR__ . '/wp-update-integration-tag-fetch.php';
require_once __DIR__ . '/wp-update-integration-download.php';
require_once __DIR__ . '/wp-update-integration-update-transient.php';
require_once __DIR__ . '/wp-update-integration-source-selection.php';
require_once __DIR__ . '/wp-update-integration-watchdog.php';
