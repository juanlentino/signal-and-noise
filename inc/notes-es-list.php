<?php
/**
 * Signal & Noise: what the /notes renderer needs for the Spanish list, /notas/.
 *
 * inc/page-notes-render.php prints both lists, and inc/notes-index-row.php
 * their rows. A row stands for the English note: its date, its number and its
 * tags. It shows the Spanish note's title, summary, link and reading time.
 * While there is no translation it shows the English title and address, marked
 * as English, over the Spanish summary if there is one, else the English one.
 *
 * Loaded by inc/notes-es.php.
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the row of an English note shows on the Spanish list.
 *
 * @param WP_Post $note The English note.
 * @return WP_Post The Spanish note, or the English one when there is none.
 */
function sn_notes_es_shown( $note ) {
	$es = sn_notes_es_for( $note->ID );
	return ( $es ? get_post( $es ) : null ) ?? $note;
}

/**
 * The summary in that row: the Spanish note's, else the Spanish one known for
 * the English note, else its own.
 *
 * @param WP_Post $note The English note.
 * @return string
 */
function sn_notes_es_summary( $note ) {
	$shown = sn_notes_es_shown( $note );
	$known = $shown === $note ? sn_notes_es_known_summary( $note ) : '';
	return '' !== $known ? $known : (string) get_the_excerpt( $shown );
}

/**
 * Read the Spanish versions of these notes in one go, not one by one.
 *
 * @param WP_Post[] $notes English notes.
 */
function sn_notes_es_prime( $notes ) {
	_prime_post_caches( array_filter( array_map( 'sn_notes_es_for', array_column( $notes, 'ID' ) ) ), false );
}

/**
 * The words of a text, ready to compare: without accents, in lower case.
 *
 * @param string $text Any text.
 * @return string[]
 */
function sn_notes_es_words( $text ) {
	$plain = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	return preg_split( '/[^a-z0-9]+/', strtolower( remove_accents( $plain ) ), -1, PREG_SPLIT_NO_EMPTY );
}

/**
 * The notes of the Spanish list, newest first: all of them, or those that hold
 * every word asked for, or a longer word that starts with it, in the title and
 * summary that the row shows.
 *
 * @param string $term The words, or ''.
 * @return WP_Query
 */
function sn_notes_es_query( $term ) {
	$query = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => -1,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true, // A pinned note stays in its place by date.
			'has_password'        => false,
		)
	);
	sn_notes_es_prime( $query->posts );
	if ( '' === $term ) {
		return $query;
	}
	$words        = sn_notes_es_words( $term );
	$query->posts = ! $words ? array() : array_values(
		array_filter(
			$query->posts,
			static function ( $note ) use ( $words ) {
				$text = ' ' . implode( ' ', sn_notes_es_words( get_the_title( sn_notes_es_shown( $note ) ) . ' ' . sn_notes_es_summary( $note ) ) );
				foreach ( $words as $word ) {
					if ( ! str_contains( $text, ' ' . $word ) ) {
						return false;
					}
				}
				return true;
			}
		)
	);
	$query->post_count  = count( $query->posts );
	$query->found_posts = $query->post_count;
	return $query;
}

/**
 * A month's name in Spanish.
 *
 * @param int $month 1 to 12.
 * @return string
 */
function sn_notes_es_month( $month ) {
	return array( 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre' )[ (int) $month - 1 ] ?? '';
}

/**
 * The page whose body fills the side column of the Spanish list: its own, or
 * the Notes Page's while its own is empty, as on every Spanish page.
 *
 * @param WP_Post|null $notes The Notes Page.
 * @return WP_Post|null
 */
function sn_notes_es_slot_page( $notes ) {
	$own = get_post( get_queried_object_id() );
	return $own && '' !== trim( (string) $own->post_content ) ? $own : $notes;
}

/**
 * The address of the Spanish list being shown.
 *
 * @return string
 */
function sn_notes_es_list_url() {
	return (string) get_permalink( get_queried_object_id() );
}
