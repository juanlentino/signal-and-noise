<?php
/**
 * Signal & Noise: the Spanish Pages.
 *
 * The companion plugin says what a Spanish Page is (sn_lang_page_kind()):
 * translated by AI, printed by code, or written by the owner. This file holds
 * what the theme does with the answer: the line under a translated Page's
 * title, and the two lists that follow the English Page, the site index and
 * the stylesheets of the pages. Without the plugin there is nothing to do.
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The kind of a Page: '', 'written', 'translated' or 'coded'.
 *
 * @param int $page_id Either Page of a pair.
 * @return string
 */
function sn_pages_es_kind( $page_id ) {
	return function_exists( 'sn_lang_page_kind' ) ? (string) sn_lang_page_kind( (int) $page_id ) : '';
}

/**
 * The English Page of a Spanish one, or 0.
 *
 * @param int $page_id A Page.
 * @return int
 */
function sn_pages_es_original( $page_id ) {
	return function_exists( 'sn_lang_en_counterpart' ) ? (int) sn_lang_en_counterpart( (int) $page_id ) : 0;
}

/**
 * The line under the title of a Page that AI translated, or ''. The privacy
 * page has a second one: the English text is the one that counts.
 *
 * @param int $page_id The Spanish Page.
 * @return string
 */
function sn_pages_es_line_html( $page_id ) {
	$original = 'translated' === sn_pages_es_kind( $page_id ) ? sn_pages_es_original( $page_id ) : 0;
	if ( ! $original ) {
		return '';
	}
	return sn_translated_line( 'Traducida con IA del', 'original en inglés', $original )
		. ( 'privacy-policy' === get_page_uri( $original ) ? sn_translated_line( 'Esta es una traducción. Ante cualquier diferencia, vale el', 'texto en inglés', $original ) : '' );
}

/**
 * Put it on the page once: under the title that the template prints, or after
 * the first one of the text when the stored text has it or the template has none.
 *
 * @param string        $html     The block's markup.
 * @param array         $block    Parsed block.
 * @param WP_Block|null $instance Block instance.
 * @return string
 */
function sn_pages_es_line_filter( $html, $block, $instance = null ) {
	$page_id = sn_pillar_eyebrow_page_id( $block, $instance );
	$line    = $page_id ? sn_pages_es_line_html( $page_id ) : '';
	if ( '' === $line ) {
		return $html;
	}
	if ( 'core/post-title' === $block['blockName'] ) {
		if ( false !== stripos( (string) get_post_field( 'post_content', $page_id ), '</h1>' ) ) {
			return $html;
		}
		$GLOBALS['sn_pages_es_line_done'] = true;
		return $html . $line;
	}
	if ( ! empty( $GLOBALS['sn_pages_es_line_done'] ) ) {
		return $html;
	}
	$at = stripos( (string) $html, '</h1>' );
	return false === $at ? $line . $html : substr_replace( $html, $line, $at + strlen( '</h1>' ), 0 );
}
// After the brow of a paper (inc/pillar-title-eyebrow.php, 10), which goes over the title.
add_filter( 'render_block_core/post-title', 'sn_pages_es_line_filter', 11, 3 );
add_filter( 'render_block_core/post-content', 'sn_pages_es_line_filter', 11, 3 );
