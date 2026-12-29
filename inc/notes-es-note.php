<?php
/**
 * Signal & Noise: the page of one Spanish note.
 *
 * templates/single-sn_note_es.html lays it out with the blocks and classes of
 * templates/single.html. Loaded by inc/notes-es.php.
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The line under a Spanish note's title: AI translated it, and here is the
 * original. The block signal-noise/note-translated prints it.
 *
 * @param int $es_id The Spanish note.
 * @return string '' when there is no original.
 */
function sn_note_translated_html( $es_id ) {
	$original = sn_notes_es_original( $es_id );
	if ( ! $original ) {
		return '';
	}
	return '<p class="sn-note-translated has-rust-color has-text-color has-body-font-family has-small-font-size">Traducida con IA del <a href="'
		. esc_url( get_permalink( $original ) ) . '" hreflang="en">original en inglés</a>.</p>';
}

/**
 * The styles of a note's text ask for `single-post`, the class WordPress gives
 * the page of a post. A Spanish note is a note.
 */
add_filter(
	'body_class',
	static function ( $classes ) {
		return is_singular( 'sn_note_es' ) ? array_merge( $classes, array( 'single-post' ) ) : $classes;
	}
);
