<?php
/**
 * The companion plugin's answers about Spanish pages and notes, in a test.
 * They read $GLOBALS['snp'] (tests/lib/notes-page.php).
 */
function sn_lang_en_counterpart( $id ) { return (int) ( $GLOBALS['snp']['pairs'][ (int) $id ] ?? 0 ); }
function sn_lang_es_counterpart( $id ) { return (int) array_search( (int) $id, $GLOBALS['snp']['pairs'], true ); }
function sn_lang_page_url( $id ) { return get_permalink( $id ); }
function sn_lang_current() { $q = get_queried_object_id(); return sn_lang_en_counterpart( $q ) || 'sn_note_es' === get_post_type( $q ) || ( function_exists( 'sn_lang_route' ) && '' !== sn_lang_route() ) ? 'es' : 'en'; }
function sn_note_es_for( int $id ): int { return (int) ( $GLOBALS['snp']['es_notes'][ $id ] ?? 0 ); }
function sn_note_es_original( int $id ): int { return (int) array_search( $id, $GLOBALS['snp']['es_notes'], true ); }
function sn_note_es_tag_label( $tag ): string { return array( 'ai-music' => 'Música con IA' )[ $tag->slug ] ?? $tag->name; }
function sn_note_es_known_excerpt( $slug ) { return array( 'n-1' => 'Quién firma una <em>partitura</em>.', 'n-3' => 'Un resumen que la nota ya reemplaza.' )[ $slug ] ?? ''; }

/** Two paired pages, three English notes, and a Spanish one for the newest. */
function snp_spanish_site() {
	snp_reset();
	snp_add(
		snp_post( 900, 'Notes', '2026-01-01 00:00:00', array( 'post_type' => 'page', 'post_name' => 'notes', 'post_content' => 'ENGLISH SLOT' ) ),
		snp_post( 901, 'Start here', '2026-01-01 00:00:00', array( 'post_type' => 'page', 'path' => 'notes/start-here' ) ),
		snp_post( 950, 'Notas', '2026-01-01 00:00:00', array( 'post_type' => 'page', 'post_name' => 'notas' ) ),
		snp_post( 951, 'Música', '2026-01-01 00:00:00', array( 'post_type' => 'page', 'post_name' => 'musica' ) ),
		snp_post( 1, 'First note', '2026-05-02 10:00:00' ),
		snp_post( 2, 'Second note', '2026-08-03 10:00:00' ),
		snp_post( 3, 'Third note', '2026-12-28 10:00:00' ),
		snp_post( 103, 'La canción <que> quedó', '2026-12-28 10:00:00', array( 'post_type' => 'sn_note_es', 'post_name' => 'la-cancion', 'post_excerpt' => 'Qué pasó con la grabación.' ) )
	);
	$GLOBALS['snp'] = array_merge(
		$GLOBALS['snp'],
		array(
			'queried'  => 950,
			'pairs'    => array( 950 => 900, 951 => 902 ),
			'es_notes' => array( 3 => 103 ),
			'sticky'   => array( 1 ),
			'meta'     => array( 3 => array( '_sn_reading_time_minutes' => 4, '_sn_prov_chain' => array( array( 'version' => 3 ) ) ), 103 => array( '_sn_reading_time_minutes' => 6 ) ),
			'tags'     => array( 3 => array( (object) array( 'term_id' => 5, 'name' => 'AI Music', 'slug' => 'ai-music' ) ) ),
		)
	);
	$_SERVER['REQUEST_URI'] = '/notas/';
}
