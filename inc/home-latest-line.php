<?php
/**
 * The home page's latest line (2026.10): one line naming the newest published
 * note, its catalog number, title and date, set on the hero's pulse. Real data
 * from the same query the notes index numbers by. It is appended after the
 * post-content element, so the home Page's own content is untouched, and
 * critical.css positions it over the hero, so it adds no height: home stays one
 * screen (owner, 2026-10-17).
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The line for the newest published note, or '' when there is none.
 *
 * @return string
 */
function sn_home_latest_line_html() {
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'has_password'   => false, // Never a "Protected: ..." title on home.
			'posts_per_page' => 1,
			'orderby'        => array( 'date' => 'DESC', 'ID' => 'DESC' ),
			'no_found_rows'  => true,
		)
	);
	$note = $posts[0] ?? null;
	if ( ! $note ) {
		return '';
	}
	$no    = (int) sn_notes_catalog_number( $note->ID );
	$es    = sn_theme_is_spanish();
	$label = $es ? 'Lo último' : 'Latest';
	$shown = $es ? sn_notes_es_shown( $note ) : $note;
	// On the Spanish home a note without a Spanish version is the English one: say so (hreflang, lang, and to a screen reader).
	$in_english = $es && $shown === $note;
	return '<a class="sn-home-latest" href="' . esc_url( get_permalink( $shown ) ) . '"' . ( $in_english ? ' hreflang="en"' : '' ) . '>'
		. '<span class="sn-home-latest__k">' . esc_html( $label ) . '</span>'
		. ( $no > 0 ? '<span>&#8470; ' . sprintf( '%03d', $no ) . '</span>' : '' )
		. '<span class="sn-home-latest__t"' . ( $in_english ? ' lang="en"' : '' ) . '>' . esc_html( get_the_title( $shown ) ) . '</span>'
		. ( $in_english ? '<span class="screen-reader-text">(en inglés)</span>' : '' )
		. '<span>' . esc_html( get_post_time( 'Y.m.d', false, $note ) ) . ' <span aria-hidden="true">&rarr;</span></span></a>';
}

/**
 * Reset the once-per-request flag (tests).
 */
function sn_home_latest_line_reset() {
	unset( $GLOBALS['sn_home_latest_emitted'] );
}

/**
 * render_block_core/post-content filter: append the line after the home hero's
 * post content, once, for the queried page only.
 *
 * @param string        $block_content Rendered post content.
 * @param array         $block         Parsed block.
 * @param WP_Block|null $instance      Block instance.
 * @return string
 */
function sn_home_latest_line_filter( $block_content, $block, $instance = null ) {
	if ( ! empty( $GLOBALS['sn_home_latest_emitted'] ) || ! sn_hero_pulse_is_home() ) {
		return $block_content;
	}
	if ( ! is_object( $instance ) || (int) ( $instance->context['postId'] ?? 0 ) !== (int) get_queried_object_id() ) {
		return $block_content;
	}
	$GLOBALS['sn_home_latest_emitted'] = true;
	return (string) $block_content . sn_home_latest_line_html();
}

if ( ! defined( 'SN_HOME_LATEST_TEST' ) || ! SN_HOME_LATEST_TEST ) {
	add_filter( 'render_block_core/post-content', 'sn_home_latest_line_filter', 10, 3 );
}
