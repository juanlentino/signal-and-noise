<?php
/**
 * Entries with a password: named at their own address, left out of the lists
 * the main query makes (home, archives, search, feeds), of the query block and
 * of previous/next.
 *
 * @package signal-and-noise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sticky entries with a password. Core puts stickies back on top of a list with
 * a query of its own, which honors post__not_in.
 *
 * @return int[]
 */
function sn_password_entries_sticky_ids() {
	return array_values(
		array_filter(
			array_map( 'intval', (array) get_option( 'sticky_posts' ) ),
			static function ( $id ) {
				return '' !== (string) get_post_field( 'post_password', $id );
			}
		)
	);
}

/**
 * Leave entries with a password out of the main query when it makes a list.
 *
 * A has_password that is already set wins. The posts page is a list also when
 * the request names an entry, where core calls the query singular.
 *
 * @param WP_Query $query The query about to run.
 */
function sn_password_entries_leave_lists( $query ) {
	if ( is_admin() || ! $query->is_main_query() || null !== $query->get( 'has_password', null ) ) {
		return;
	}
	if ( $query->is_singular() && ! $query->is_posts_page ) {
		return;
	}
	$query->set( 'has_password', false );
	if ( $query->is_home() ) {
		$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in', array() ), sn_password_entries_sticky_ids() ) );
	}
}
add_action( 'pre_get_posts', 'sn_password_entries_leave_lists' );

/**
 * The query block with a query of its own leaves them out as well.
 *
 * @param array $vars WP_Query arguments core built for the block.
 * @return array
 */
function sn_password_entries_leave_query_block( $vars ) {
	if ( isset( $vars['has_password'] ) ) {
		return $vars;
	}
	$vars['has_password'] = false;
	$vars['post__not_in'] = array_merge( (array) ( $vars['post__not_in'] ?? array() ), sn_password_entries_sticky_ids() );
	return $vars;
}
add_filter( 'query_loop_block_query_vars', 'sn_password_entries_leave_query_block' );

/**
 * Previous and next skip entries with a password.
 *
 * @param string $where Core's WHERE clause; `p` is the posts table.
 * @return string
 */
function sn_password_entries_leave_adjacent( $where ) {
	return $where . " AND p.post_password = ''";
}
add_filter( 'get_previous_post_where', 'sn_password_entries_leave_adjacent' );
add_filter( 'get_next_post_where', 'sn_password_entries_leave_adjacent' );
