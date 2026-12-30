<?php
/**
 * Signal & Noise: the Pages and addresses around the Spanish list, /notas/: its
 * own Page, the one that fills its side column, the page for a first visit and
 * the feed.
 *
 * Loaded by inc/notes-es.php.
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Page of the Spanish list, /notas/, or 0. A tag's page asks for it too.
 *
 * @return int
 */
function sn_notes_es_page_id() {
	if ( sn_notes_es_is_list() ) {
		return (int) get_queried_object_id();
	}
	$notes = get_page_by_path( 'notes' );
	return $notes && function_exists( 'sn_lang_es_counterpart' ) ? (int) sn_lang_es_counterpart( $notes->ID ) : 0;
}

/**
 * The page whose body fills the side column of the Spanish list: its own, or
 * the Notes Page's while its own is empty, as on every Spanish page.
 *
 * @param WP_Post|null $notes The Notes Page.
 * @return WP_Post|null
 */
function sn_notes_es_slot_page( $notes ) {
	$id  = sn_notes_es_page_id();
	$own = $id ? get_post( $id ) : null;
	return $own && '' !== trim( (string) $own->post_content ) ? $own : $notes;
}

/**
 * The address of the Spanish list.
 *
 * @return string
 */
function sn_notes_es_list_url() {
	$id = sn_notes_es_page_id();
	return $id ? (string) get_permalink( $id ) : home_url( '/notes/' );
}

/**
 * The Page "Start here" in Spanish, or 0 while it is not published.
 *
 * @return int
 */
function sn_notes_es_start_here_page_id() {
	$en = sn_notes_start_here_page_id();
	return $en && function_exists( 'sn_lang_es_counterpart' ) ? (int) sn_lang_es_counterpart( $en ) : 0;
}

/**
 * The address of the feed of the Spanish notes, or ''.
 *
 * @return string
 */
function sn_notes_es_feed_url() {
	return sn_notes_es_pages_ready() ? home_url( '/notas/feed/' ) : '';
}
