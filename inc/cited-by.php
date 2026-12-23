<?php
/**
 * Signal & Noise — Cited-by footer.
 *
 * Registers [sn_cited_by] — the REVERSE of related-notes: up to N published
 * Notes whose post_content links to the current Note at /notes/<post_name>
 * (absolute or site-relative href). Placed in the single.html footer beside
 * related-notes by the signal-noise/cited-by PHP-only block (13.1.0).
 *
 * WordPress pingbacks would be the native answer but are deliberately dead
 * here (the plugin's security-headers module kills XML-RPC + pings_open;
 * comments are unsurfaced) — this bounded reverse-content query is the
 * complement, not a duplicate.
 *
 * Query shape: one SQL LIKE prefilter (bounded LIMIT 50) + a PHP boundary
 * regex, because LIKE '%/notes/craft%' would also match /notes/craft-two.
 * Empty result renders '' — no chrome on uncited notes.
 *
 * @package SignalNoise
 * @since 10.21.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boundary-aware pattern for "links to /notes/$post_name". After the slug we
 * require a path / quote / query / fragment terminator or end-of-string, so
 * slug prefixes never collide. Mirrors the plugin's
 * sn_health_contains_note_link() so the two surfaces agree.
 *
 * @param string $post_name Note slug.
 * @return string PCRE pattern.
 */
function sn_cited_by_link_pattern( $post_name ) {
	return '#/notes/' . preg_quote( (string) $post_name, '#' ) . '(?=[/"\'?\#]|$)#i';
}

/**
 * IDs of published Notes citing $post_id, recency DESC, capped at $limit.
 *
 * @param int $post_id The cited note.
 * @param int $limit   Max citers.
 * @return int[]
 */
function sn_cited_by_query( $post_id, $limit = 5 ) {
	$post_id = (int) $post_id;
	$limit   = max( 1, (int) $limit );
	// 15.0.1 (Codex on #468): related notes (14.9.0) asks the same question
	// on the same render, and this is a leading-wildcard LIKE scan. Once per
	// request per post and limit. A global so the tests can clear it.
	$key = $post_id . '|' . $limit;
	if ( isset( $GLOBALS['sn_cited_by_memo'][ $key ] ) ) {
		return $GLOBALS['sn_cited_by_memo'][ $key ];
	}
	$GLOBALS['sn_cited_by_memo'][ $key ] = sn_cited_by_query_uncached( $post_id, $limit );
	return $GLOBALS['sn_cited_by_memo'][ $key ];
}

/**
 * The uncached scan behind sn_cited_by_query().
 *
 * @param int $post_id The cited note.
 * @param int $limit   Max citers.
 * @return int[]
 */
function sn_cited_by_query_uncached( $post_id, $limit ) {
	global $wpdb;
	$post = get_post( $post_id );
	if ( ! $post || '' === (string) $post->post_name ) {
		return array();
	}

	$needle = '/notes/' . $post->post_name;
	// A citer with a password is left out: its title is gated content.
	// LIKE prefilter is broad (prefix collisions included) — LIMIT 50 bounds
	// the PHP pass; the boundary regex below is the precise filter.
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT ID, post_content FROM {$wpdb->posts}
		 WHERE post_status = 'publish'
		   AND post_type = 'post'
		   AND post_password = ''
		   AND ID != %d
		   AND post_content LIKE %s
		 ORDER BY post_date DESC
		 LIMIT 50",
		$post_id,
		'%' . $wpdb->esc_like( $needle ) . '%'
	), ARRAY_A );
	if ( ! is_array( $rows ) ) {
		return array();
	}

	$pattern = sn_cited_by_link_pattern( (string) $post->post_name );
	$ids     = array();
	foreach ( $rows as $row ) {
		if ( preg_match( $pattern, sn_visible_content( $row['post_content'] ) ) ) {
			$ids[] = (int) $row['ID'];
			if ( count( $ids ) >= $limit ) {
				break;
			}
		}
	}
	return $ids;
}

/**
 * [sn_cited_by] — render the Cited-by footer for the queried Note.
 * Mirrors the related-notes .sn-notes-row vocabulary (date spec column +
 * linked title). Empty result renders '' (no chrome).
 *
 * @return string
 */
function sn_cited_by_shortcode() {
	$post_id = (int) get_queried_object_id();
	if ( $post_id < 1 ) {
		return '';
	}

	$citers = sn_cited_by_query( $post_id, (int) apply_filters( 'sn_cited_by_count', 5 ) );
	if ( empty( $citers ) ) {
		return '';
	}

	$rows = '';
	foreach ( $citers as $id ) {
		$rows .= sprintf(
			'<li class="sn-notes-row"><div class="sn-notes-row-spec"><time class="sn-notes-row-date" datetime="%1$s">%2$s</time></div><div class="sn-notes-row-content"><h3 class="sn-notes-row-title"><a href="%3$s">%4$s</a></h3></div></li>',
			esc_attr( get_the_date( 'c', $id ) ),
			esc_html( get_the_date( 'Y.m.d', $id ) ),
			esc_url( get_permalink( $id ) ),
			esc_html( get_the_title( $id ) )
		);
	}

	return '<footer class="sn-cited-by" aria-label="Cited by">'
		. '<h2 class="sn-cited-by__label">Cited by</h2>'
		. '<ul class="sn-cited-by__list">' . $rows . '</ul>'
		. '</footer>';
}

// Placed by the signal-noise/cited-by PHP-only block since 13.1.0; the
// shortcode stays registered for post content. The global render_block
// bridge went in #389 (no template carries the token).
// Skip WP registration under the standalone test harness (add_shortcode
// isn't stubbed there; the helpers are exercised directly).
if ( ! defined( 'SN_CITED_BY_TEST' ) || ! SN_CITED_BY_TEST ) {
	add_shortcode( 'sn_cited_by', 'sn_cited_by_shortcode' );
}
