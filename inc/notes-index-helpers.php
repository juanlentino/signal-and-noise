<?php
/**
 * Signal & Noise — /notes index PURE helpers.
 *
 * The functions that the /notes renderer calls. They are kept out of
 * inc/page-notes-render.php because including that file prints the whole page.
 * They live in the inc/notes-index-helpers-*.php files that this one requires.
 *
 * Consumed by inc/page-notes-render.php (the template_redirect short-circuit
 * render path) and by the standalone fixtures
 * (tests/notes-pagination.php, tests/notes-search.php,
 * tests/notes-topic-reframe.php, tests/notes-index-helpers.php).
 *
 * @package SignalNoise
 * @since 10.49.0 (function bodies from 9.6.0 onward — see each docblock)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The parts, in the original top-to-bottom order.
require_once __DIR__ . '/notes-index-helpers-display.php';
require_once __DIR__ . '/notes-index-helpers-query.php';
require_once __DIR__ . '/notes-index-helpers-paging.php';
require_once __DIR__ . '/notes-index-helpers-hero.php';
require_once __DIR__ . '/notes-index-helpers-search.php';
require_once __DIR__ . '/notes-index-helpers-manifest.php';
require_once __DIR__ . '/notes-index-helpers-catalog.php';
