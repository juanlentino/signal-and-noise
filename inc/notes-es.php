<?php
/**
 * Signal & Noise: the notes in Spanish.
 *
 * The companion plugin keeps the Spanish notes: a post type of their own,
 * `sn_note_es`, one per English note. The theme draws them: the list at
 * /notas/ (inc/notes-es-list.php, printed by the /notes renderer) and the page
 * of one note (templates/single-sn_note_es.html, inc/notes-es-note.php). Their
 * tags are in inc/notes-es-tags.php, and the addresses around the list in
 * inc/notes-es-addresses.php.
 *
 * This file and that one are where the plugin is asked. Without it every answer
 * is "none", and the theme shows the English notes as always.
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The post types whose own page is a note: the English one and the Spanish one. */
const SN_THEME_NOTE_TYPES = array( 'post', 'sn_note_es' );

/**
 * The published Spanish note of an English one, or 0.
 *
 * @param int $en_id English note id.
 * @return int
 */
function sn_notes_es_for( $en_id ) {
	return function_exists( 'sn_note_es_for' ) ? (int) sn_note_es_for( (int) $en_id ) : 0;
}

/**
 * The English note a Spanish one was made from, or 0.
 *
 * @param int $es_id Spanish note id.
 * @return int
 */
function sn_notes_es_original( $es_id ) {
	return function_exists( 'sn_note_es_original' ) ? (int) sn_note_es_original( (int) $es_id ) : 0;
}

/**
 * Has the owner marked this Spanish note as read? Until then it stays out of
 * search engines, and its Markdown address is not named.
 *
 * @param int $es_id Spanish note id.
 * @return bool
 */
function sn_notes_es_is_read( $es_id ) {
	return function_exists( 'sn_note_es_is_read' ) && sn_note_es_is_read( (int) $es_id );
}

/**
 * The Spanish summary the plugin carries for an English note, or ''. The notes
 * that were out before the translations have one.
 *
 * @param WP_Post $note The English note.
 * @return string
 */
function sn_notes_es_known_summary( $note ) {
	return function_exists( 'sn_note_es_known_excerpt' ) ? (string) sn_note_es_known_excerpt( $note->post_name ) : '';
}

/**
 * A tag's name in Spanish; its own name when it has no other.
 *
 * @param WP_Term $tag The tag.
 * @return string
 */
function sn_notes_es_tag_label( $tag ) {
	return function_exists( 'sn_note_es_tag_label' ) ? (string) sn_note_es_tag_label( $tag ) : (string) $tag->name;
}

/**
 * Is this request the Spanish list: the Page paired with the Notes Page?
 *
 * @return bool
 */
function sn_notes_es_is_list() {
	if ( ! is_page() || ! function_exists( 'sn_lang_en_counterpart' ) ) {
		return false;
	}
	$en    = (int) sn_lang_en_counterpart( get_queried_object_id() );
	$notes = $en > 0 ? get_page_by_path( 'notes' ) : null;
	return $notes && (int) $notes->ID === $en;
}

/**
 * The words asked of the Spanish list (?buscar=), or ''. Its own name, because
 * WordPress reads ?s= itself, on any address.
 *
 * @return string
 */
function sn_notes_es_search_term() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only search.
	return isset( $_GET['buscar'] ) && sn_notes_es_is_list() ? trim( sanitize_text_field( wp_unslash( $_GET['buscar'] ) ) ) : '';
}

/**
 * The finished list with its links as on every Spanish page: to the Spanish
 * page when there is one, and one to an English page says so to a screen
 * reader. The companion plugin does it. It waits for a template to load, and
 * the list is printed before that.
 *
 * @param string $html The page.
 * @return string
 */
function sn_notes_es_links( $html ) {
	return function_exists( 'sn_lang_links_in_spanish' ) ? sn_lang_links_in_spanish( $html ) : $html;
}

require_once __DIR__ . '/notes-es-tags.php';
require_once __DIR__ . '/notes-es-list.php';
require_once __DIR__ . '/notes-es-addresses.php';
require_once __DIR__ . '/notes-es-note.php';
