<?php
/**
 * Dynamic render for signal-noise/note-es-tags (inc/notes-es-tags.php;
 * tests/notes-es-tags.php pins it).
 *
 * @package SignalNoise
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sn_note_es_tags_html() escapes every name and address.
echo sn_php_block_output( sn_note_es_tags_html( (int) get_queried_object_id() ), __( 'Tags of a Spanish note', 'signal-and-noise' ) );
