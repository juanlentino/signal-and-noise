<?php
/**
 * Signal & Noise: a paper on a Spanish page.
 *
 * The English Pages hold the series: the flag, the number and the order. A
 * Spanish paper takes its place from its English one, and every link to a paper
 * leads to its Spanish Page when that is published. The papers keep their
 * English titles, so on a Spanish page a title says that it is English.
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Page that holds a paper's place in the series: the English one.
 *
 * @param int $page_id The paper being viewed, in either language.
 * @return int
 */
function sn_essay_series_page_id( $page_id ) {
	$en = function_exists( 'sn_lang_en_counterpart' ) ? (int) sn_lang_en_counterpart( (int) $page_id ) : 0;
	return $en ? $en : (int) $page_id;
}

/**
 * A paper as the page being drawn shows it. The three attributes are printed as
 * they are: each is '' or one of two literals.
 *
 * @param array $paper A row of sn_theme_pillar_descriptors().
 * @return array{slug:string,title:string,dek:string,url:string,hreflang:string,title_lang:string,dek_lang:string}
 */
function sn_essay_shown( $paper ) {
	$slug  = (string) ( $paper['slug'] ?? '' );
	$title = (string) ( $paper['title'] ?? '' );
	$dek   = (string) ( $paper['dek'] ?? '' );
	$url   = home_url( '/' . $slug . '/' );
	if ( ! sn_theme_is_spanish() ) {
		return array( 'slug' => $slug, 'title' => $title, 'dek' => $dek, 'url' => $url, 'hreflang' => '', 'title_lang' => '', 'dek_lang' => '' );
	}
	$es = sn_lang_spanish_page_id( $slug );
	if ( ! $es ) {
		return array( 'slug' => $slug, 'title' => $title, 'dek' => $dek, 'url' => $url, 'hreflang' => ' hreflang="en"', 'title_lang' => ' lang="en"', 'dek_lang' => ' lang="en"' );
	}
	$es_title = (string) get_post_field( 'post_title', $es );
	$es_dek   = trim( (string) get_post_field( 'post_excerpt', $es ) );
	return array(
		'slug'       => (string) get_page_uri( $es ),
		'title'      => $es_title,
		'dek'        => '' !== $es_dek ? $es_dek : $dek,
		'url'        => (string) get_permalink( $es ),
		'hreflang'   => '',
		'title_lang' => $es_title === $title ? ' lang="en"' : '',
		'dek_lang'   => '' !== $es_dek ? '' : ' lang="en"',
	);
}
