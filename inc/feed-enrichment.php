<?php
/**
 * Signal & Noise — RSS item enrichment.
 *
 * Adds the Media RSS namespace + <media:content> (featured image) and a
 * reading-time element to RSS2 items. Reading time is plugin-owned
 * (sn_get_reading_time) — function_exists-guarded so the feed degrades when
 * the plugin is absent. Core already emits <category> tags; we do not.
 *
 * The namespaces go through core's `wp_feed_namespaces` filter (WordPress
 * 7.2, wp-includes/feed.php), which keys them by prefix so none can be declared
 * twice. On a core without it (the theme supports 7.0) the `rss2_ns` action
 * prints them, as it always did. `rss2_item` is a core do_action() hook (see
 * wp-includes/feed-rss2.php): we echo directly.
 *
 * @package SignalNoise
 * @since 9.11.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * wp_feed_namespaces filter: declare the namespaces our items reference. The
 * Media RSS namespace backs <media:content>; the sn: namespace backs the
 * reading-time and note-uid elements so the feed stays well-formed XML. Only
 * the two feeds whose templates fire `rss2_ns` (posts and comments) carried
 * them, so only those two get them; Atom and RDF pass through.
 *
 * @param array<string,string> $namespaces Namespace URIs keyed by prefix.
 * @param string               $type       Feed type.
 * @return array<string,string>
 */
function sn_feed_namespaces( $namespaces, $type = '' ) {
	if ( ! is_array( $namespaces ) || ! in_array( $type, array( 'rss2', 'rss2-comments' ), true ) ) {
		return $namespaces;
	}
	$namespaces['media'] = 'http://search.yahoo.com/mrss/';
	$namespaces['sn']    = 'https://juanlentino.com/ns/feed';
	return $namespaces;
}

/**
 * rss2_ns action: the same declarations for a core older than 7.2, which has
 * no filter. Where core prints the filtered set itself this prints nothing: a
 * second copy of an xmlns attribute is a well-formedness error.
 */
function sn_rss_media_ns() {
	if ( function_exists( 'wp_feed_namespaces' ) ) {
		return;
	}
	foreach ( sn_feed_namespaces( array(), 'rss2' ) as $prefix => $uri ) {
		echo 'xmlns:' . $prefix . '="' . $uri . '"' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- two constants from sn_feed_namespaces().
	}
}

/**
 * rss2_item action: emit per-item enrichment for the current loop post —
 * the featured image as <media:content> and (plugin-permitting) reading time.
 */
function sn_rss_item_enrich() {
	$id    = get_the_ID();
	$thumb = get_post_thumbnail_id( $id );
	if ( $thumb ) {
		$url = wp_get_attachment_image_url( $thumb, 'full' );
		if ( $url ) {
			echo '<media:content url="' . esc_url( $url ) . '" medium="image" />' . "\n";
		}
	}
	if ( function_exists( 'sn_get_reading_time' ) ) {
		$mins = (int) sn_get_reading_time( $id );
		if ( $mins >= 1 ) {
			echo '<sn:readingTimeMinutes>' . esc_html( (string) $mins ) . '</sn:readingTimeMinutes>' . "\n";
		}
	}
	// v10.48.0: mirror the Note uid under the sn: namespace sn_feed_namespaces()
	// already declares, so RSS subscribers can resolve the /verify docket
	// without a second fetch. No uid, no element. v10.49.0: read via the
	// canonical normalized helper (inc/note-uid.php).
	$uid = function_exists( 'sn_theme_note_uid' ) ? sn_theme_note_uid( $id ) : '';
	if ( '' !== $uid ) {
		echo '<sn:noteUid>' . esc_html( $uid ) . '</sn:noteUid>' . "\n";
	}
}

if ( ! defined( 'SN_FEED_ENRICH_TEST' ) || ! SN_FEED_ENRICH_TEST ) {
	add_filter( 'wp_feed_namespaces', 'sn_feed_namespaces', 10, 2 );
	add_action( 'rss2_ns', 'sn_rss_media_ns' );
	add_action( 'rss2_item', 'sn_rss_item_enrich' );
}
