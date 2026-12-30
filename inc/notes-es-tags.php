<?php
/**
 * Signal & Noise: the tags in Spanish.
 *
 * Two addresses, /notas/etiquetas/ and /notas/etiqueta/<slug>/. The companion
 * plugin says which of the two a request is; the renderers of /notes/tags/ and
 * of a tag's page print them, with the words of this file. The list of a tag is
 * the one of its English notes, so every tag has a page here.
 *
 * Loaded by inc/notes-es.php.
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Does the companion plugin serve the Spanish addresses of this release: the
 * tags, the feed and the pages under /notas/?
 *
 * @return bool
 */
function sn_notes_es_pages_ready() {
	return function_exists( 'sn_lang_pages_ready' ) && sn_lang_pages_ready();
}

/**
 * Is this request /notas/etiquetas/? A note that has that address keeps it.
 *
 * @return bool
 */
function sn_notes_es_is_tags_request() {
	return function_exists( 'sn_lang_route' ) && 'tags' === sn_lang_route() && sn_route_holds_own_query( 'etiquetas' );
}

/**
 * Is this request /notas/etiqueta/<slug>/, for a tag that exists?
 *
 * @return bool
 */
function sn_notes_es_is_tag_request() {
	return function_exists( 'sn_lang_route' ) && 'tag' === sn_lang_route() && sn_notes_is_tag_request();
}

/**
 * Is this request a list of notes in Spanish: /notas/, or one of its tags?
 *
 * @return bool
 */
function sn_notes_es_is_view() {
	return sn_notes_es_is_list() || sn_notes_es_is_tag_request();
}

/**
 * The document title of a Spanish tag address, or ''.
 *
 * @return string
 */
function sn_notes_es_tags_title() {
	if ( sn_notes_es_is_tags_request() ) {
		$title = 'Etiquetas';
	} elseif ( sn_notes_es_is_tag_request() ) {
		$title = 'Notas: ' . sn_notes_es_tag_label( get_queried_object() );
	} else {
		return '';
	}
	$site = get_bloginfo( 'name' );
	return $site ? $title . ' — ' . $site : $title;
}

/**
 * The address of a tag's Spanish page, or ''.
 *
 * @param WP_Term $tag The tag.
 * @return string
 */
function sn_notes_es_tag_url( $tag ) {
	return sn_notes_es_pages_ready() && function_exists( 'sn_lang_tag_url' ) ? (string) sn_lang_tag_url( $tag ) : '';
}

/**
 * A tag's name for a Spanish page, escaped; marked as English when it has no
 * Spanish one.
 *
 * @param WP_Term $tag The tag.
 * @return string
 */
function sn_notes_es_tag_html( $tag ) {
	$label = sn_notes_es_tag_label( $tag );
	return $label === (string) $tag->name ? '<span lang="en">' . esc_html( $label ) . '</span>' : esc_html( $label );
}

/**
 * A stored English sentence for a Spanish page, as plain text, escaped: its
 * Spanish, or the English marked as English. It is looked up as it is stored,
 * markup included, and the markup goes after that.
 *
 * @param string $en The sentence, as it is stored.
 * @return string
 */
function sn_notes_es_text_html( $en ) {
	$es   = function_exists( 'sn_es_text' ) ? (string) sn_es_text( (string) $en ) : '';
	$text = esc_html( wp_strip_all_tags( '' !== $es ? $es : (string) $en ) );
	return '' !== $es || '' === $text ? $text : '<span lang="en">' . $text . '</span>';
}

/**
 * The groups of the tag index in Spanish, by the id each has in
 * sn_notes_tag_groups(); '' is the group of the tags that are in none.
 *
 * @return array<string,array{title:string,dek:string}>
 */
function sn_notes_es_tag_groups() {
	return array(
		'practical' => array( 'title' => 'Qué hacer al respecto', 'dek' => 'Procedimientos para cuando te llega al correo una liquidación, una oferta o los créditos de un tema.' ),
		'record'    => array( 'title' => 'El registro', 'dek' => 'Las piezas con las que se arma un registro y los estándares que permiten que cualquiera lo lea.' ),
		'settles'   => array( 'title' => 'Qué resuelve', 'dek' => 'Quién hizo qué, cómo se podría saber y hasta dónde llega cada respuesta.' ),
		'built'     => array( 'title' => 'Por qué todavía no se construyó', 'dek' => 'El dinero, los incentivos y las instituciones que tendrían que dar el primer paso.' ),
		'work'      => array( 'title' => 'El trabajo', 'dek' => 'De dónde sale el argumento: del estudio, del negocio y de la escritura.' ),
		''          => array( 'title' => 'Sin clasificar', 'dek' => 'Etiquetas nuevas que todavía no tienen grupo.' ),
	);
}

/**
 * The tags of a Spanish note: those of its English one, after a separator, as
 * core prints them on an English note. The block signal-noise/note-es-tags
 * prints it.
 *
 * @param int $es_id The Spanish note.
 * @return string '' when there are none.
 */
function sn_note_es_tags_html( $es_id ) {
	$original = sn_notes_es_original( $es_id );
	$links    = array();
	foreach ( $original ? sn_notes_row_tags( $original, PHP_INT_MAX, true ) : array() as $tag ) {
		$lang    = 'en' === $tag['lang'] ? ' lang="en"' : '';
		$name    = $lang . '>' . esc_html( $tag['name'] );
		$links[] = '' !== $tag['url'] ? '<a href="' . esc_url( $tag['url'] ) . '" rel="tag"' . $name . '</a>' : '<span' . $name . '</span>';
	}
	return $links ? '<p class="sn-post-frontmatter__divider has-rust-color has-text-color has-body-font-family" style="margin-top:0;margin-bottom:0">·</p>'
		. '<div class="sn-post-frontmatter__tags wp-block-post-terms has-text-color has-rust-color has-body-font-family">' . implode( ' · ', $links ) . '</div>' : '';
}
