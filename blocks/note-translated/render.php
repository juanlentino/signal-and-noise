<?php
/**
 * Dynamic render for signal-noise/note-translated (inc/notes-es-note.php;
 * tests/notes-es-note.php pins it).
 *
 * @package SignalNoise
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sn_note_translated_html() escapes the address, the one value it prints.
echo sn_php_block_output( sn_note_translated_html( (int) get_queried_object_id() ), __( 'Translated note', 'signal-and-noise' ) );
