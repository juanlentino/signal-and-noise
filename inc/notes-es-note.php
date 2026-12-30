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
 * A line under a title whose last words lead to the English original.
 *
 * @param string $start       The words before the link.
 * @param string $words       The words of the link, which say that it is English.
 * @param int    $original_id The English note or Page.
 * @return string
 */
function sn_translated_line( $start, $words, $original_id ) {
	return '<p class="sn-note-translated has-rust-color has-text-color has-body-font-family has-small-font-size">' . esc_html( $start ) . ' <a href="'
		. esc_url( get_permalink( $original_id ) ) . '" hreflang="en">' . esc_html( $words ) . '</a>.</p>';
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
	return $original ? sn_translated_line( 'Traducida con IA del', 'original en inglés', $original ) : '';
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
