<?php
/**
 * Signal & Noise: verified purge.
 *
 *   1. A render epoch in every page <head>: a number that goes up at the start
 *      of every edge-affecting purge. A page that carries an older number was
 *      rendered before the last purge.
 *   2. A report of the last purge (the option sn_last_purge_report): whether
 *      Breeze and its page cache are on, and what Cloudflare answered when the
 *      purge waited for it. The companion plugin shows it.
 *   3. A check of the cache-critical routes: in the same request after a manual
 *      purge, from WP-Cron after an automatic one (inc/purge-verify-cron.php).
 *
 * @package SignalNoise
 * @since 10.23.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SN_RENDER_EPOCH_OPT     = 'sn_render_epoch';
const SN_LAST_PURGE_REPORT_OPT = 'sn_last_purge_report';

/**
 * Current render epoch (>= 1). Seeds at 1 so a never-purged site still emits a
 * stable, comparable marker.
 *
 * @return int
 */
function sn_render_epoch() {
	return max( 1, (int) get_option( SN_RENDER_EPOCH_OPT, 1 ) );
}

/**
 * Increment the render epoch and persist it NON-autoloaded. It IS read on every
 * front-end render (emitted in wp_head via sn_render_epoch_meta) plus during a
 * purge, but kept off autoload deliberately: autoloading would pull it into
 * `alloptions` on every admin/AJAX/cron/REST request where it is never read, to
 * save a single cheap query on the front end (where most renders are edge-cached
 * anyway). The trade favors the many non-front-end requests.
 *
 * @return int The new epoch.
 */
function sn_bump_render_epoch() {
	$next = sn_render_epoch() + 1;
	update_option( SN_RENDER_EPOCH_OPT, $next, false );
	return $next;
}

/**
 * Emit the render-epoch marker into the document head. Part of the cached HTML,
 * so a stale cache carries the old N and a fresh origin render carries the new N.
 *
 * @return void
 */
function sn_render_epoch_meta() {
	echo '<meta name="sn-render-epoch" content="' . esc_attr( (string) sn_render_epoch() ) . '">' . "\n";
}
add_action( 'wp_head', 'sn_render_epoch_meta' );

/**
 * Whether a purge touches the public edge (origin HTML caches or the CDN). Only
 * these bump the epoch + write a report — a pure object-cache flush changes
 * nothing a visitor's cached page would carry.
 *
 * @param array $args Parsed sn_purge_all_caches() args.
 * @return bool
 */
function sn_purge_is_edge_affecting( $args ) {
	return ! empty( $args['origin_html'] ) || ! empty( $args['cloudflare'] );
}

/**
 * Bump the render epoch at the START of an edge-affecting purge, so the
 * post-purge origin re-render emits N+1 while a still-stale edge keeps serving N.
 *
 * @param array $args Parsed purge args (from sn_before_cache_flush).
 * @return void
 */
function sn_before_cache_flush_bump_epoch( $args ) {
	if ( sn_purge_is_edge_affecting( (array) $args ) ) {
		sn_bump_render_epoch();
	}
}
add_action( 'sn_before_cache_flush', 'sn_before_cache_flush_bump_epoch' );

/**
 * Introspect the origin-HTML legs (without firing anything), for the report's
 * Breeze columns. Breeze registers breeze_clear_all_cache.
 *
 * 2026.10 cache batch: breeze_page_cache says whether Breeze's page cache is on,
 * read from Breeze's own setting (breeze_basic_settings, key breeze-active, the
 * value Breeze checks before it writes advanced-cache.php). A Breeze hit is
 * answered before WordPress loads, so it leaves without the CDN header and
 * Cache-Tag (inc/cache-headers-hooks.php); a copy the edge stores from one is
 * out of reach of every tag purge. null when Breeze is not loaded or has no
 * setting to read: not known is not off.
 *
 * @return array{breeze_file:bool,breeze_page_cache:?bool}
 */
function sn_purge_leg_state() {
	// Deactivating Breeze leaves its settings behind, so read them only while
	// Breeze is loaded (the class the purge chain itself calls).
	$breeze = class_exists( 'Breeze_PurgeCache' ) ? get_option( 'breeze_basic_settings', null ) : null;
	return array(
		'breeze_file'       => (bool) has_action( 'breeze_clear_all_cache' ),
		'breeze_page_cache' => is_array( $breeze ) ? filter_var( $breeze['breeze-active'] ?? false, FILTER_VALIDATE_BOOLEAN ) : null,
	);
}

/**
 * Write the durable per-leg purge report after an edge-affecting purge.
 *
 * MUST be an OPTION, never a transient: the purge itself deletes every
 * _transient_sn_% row, so a transient report would erase itself.
 *
 * Per-leg truth: the CF leg is a confirmed {accepted,http,cf_success} on a
 * verified purge (the manual button, which ran the blocking CF variant and
 * stashed its result) or a plain dispatched-but-unconfirmed record on a fast
 * auto-purge.
 *
 * @param array $args    Parsed purge args (from sn_after_full_cache_flush).
 * @param int   $cleared Template overrides cleared (the flush's int return).
 * @return void
 */
function sn_write_purge_report( $args, $cleared = 0 ) {
	$args = (array) $args;
	if ( ! sn_purge_is_edge_affecting( $args ) ) {
		return; // don't overwrite the last real report with an empty object-cache flush.
	}

	$verified = ! empty( $args['verified'] );
	$state    = sn_purge_leg_state();

	// CF leg — confirmed on a verified purge, else dispatched-but-unconfirmed.
	$cf_result = isset( $GLOBALS['sn_cf_verified_result'] ) ? $GLOBALS['sn_cf_verified_result'] : null;
	if ( $verified && is_array( $cf_result ) ) {
		$cf = array(
			'accepted'   => ! empty( $cf_result['accepted'] ),
			'http'       => isset( $cf_result['http'] ) ? (int) $cf_result['http'] : 0,
			'cf_success' => ! empty( $cf_result['cf_success'] ),
		);
	} else {
		$cf = array( 'dispatched' => true, 'confirmed' => null );
	}
	unset( $GLOBALS['sn_cf_verified_result'] ); // one report per stashed result.

	$report = array(
		'time'               => time(),
		'mode'               => $verified ? 'verified' : 'auto',
		'epoch'              => sn_render_epoch(),
		'legs'               => array(
			'breeze_file'       => $state['breeze_file'],
			'breeze_page_cache' => $state['breeze_page_cache'],
			'cf'                => $cf,
		),
		'template_overrides' => (int) $cleared,
	);

	// A verified (manual) purge requests each cache-critical route and records
	// what came back, so the report shows what the edge serves and does not
	// assume it. An automatic purge skips this to stay fast, and
	// inc/purge-verify-cron.php checks the same routes later.
	if ( $verified ) {
		$verify             = sn_purge_verify_routes( sn_render_epoch() );
		$report['routes']   = $verify['routes'];
		$report['resolved'] = $verify['resolved'];
	}

	update_option( SN_LAST_PURGE_REPORT_OPT, $report, false );
}
add_action( 'sn_after_full_cache_flush', 'sn_write_purge_report', 10, 2 );

/**
 * Cache-critical routes the verified purge probes + reports on. Filterable so the
 * set grows without a code edit; root-relative paths with a leading slash.
 *
 * @return string[]
 */
function sn_verified_purge_routes() {
	$routes = (array) apply_filters( 'sn_verified_purge_routes', array( '/', '/notes/', '/provenance/' ) );
	$routes = array_filter( $routes, static function ( $r ) {
		return is_string( $r ) && '' !== $r;
	} );
	return array_values( array_unique( $routes ) );
}

/**
 * Request one route at its public URL, as a visitor does (an anonymous GET, no
 * cookies), and compare the render epoch in the HTML with the epoch this purge
 * bumped to: a stale page carries an older number. It follows at most one
 * redirect (`redirection => 1`): a trailing slash or http to https needs one,
 * and a longer chain would end on a page this check is not about.
 *
 * @param string $url          Absolute URL on our host.
 * @param int    $expect_epoch The epoch the current purge bumped to.
 * @return array{url:string,http:int,epoch_seen:?int,fresh:?bool,cf_cache_status:string}
 *   fresh = true|false when the epoch is readable, null (unknown) on transport error
 *   or a missing marker — never coerced to a pass.
 */
function sn_purge_probe( $url, $expect_epoch ) {
	$res = wp_remote_get( $url, array( 'timeout' => 5, 'sslverify' => true, 'redirection' => 1 ) );
	if ( is_wp_error( $res ) ) {
		return array( 'url' => $url, 'http' => 0, 'epoch_seen' => null, 'fresh' => null, 'cf_cache_status' => '' );
	}
	$http = (int) wp_remote_retrieve_response_code( $res );
	$body = (string) wp_remote_retrieve_body( $res );
	$cf   = (string) wp_remote_retrieve_header( $res, 'cf-cache-status' );

	$epoch_seen = null;
	// The HTML API, not a regex: attribute order and quoting do not matter.
	$tags = new WP_HTML_Tag_Processor( $body );
	while ( $tags->next_tag( 'META' ) ) {
		if ( 'sn-render-epoch' === $tags->get_attribute( 'name' ) ) {
			$content    = $tags->get_attribute( 'content' );
			$epoch_seen = is_string( $content ) && ctype_digit( $content ) ? (int) $content : null;
			break;
		}
	}
	$fresh = ( null === $epoch_seen ) ? null : ( $epoch_seen >= (int) $expect_epoch );

	return array(
		'url'             => $url,
		'http'            => $http,
		'epoch_seen'      => $epoch_seen,
		'fresh'           => $fresh,
		'cf_cache_status' => $cf,
	);
}

/**
 * How long to wait before retry attempt $i, in microseconds.
 *
 * GROWS with the attempt, because a zone purge does not reach every Cloudflare
 * location in a fixed time. With the default three attempts, the first retry
 * waits one interval for the purge that already went out, and the second sends a
 * new purge first and then waits two.
 *
 * Its own function so that a test can check it.
 *
 * @param int $attempt Zero-based attempt index; 0 never waits.
 * @param int $base    Base interval in microseconds.
 * @return int Microseconds to sleep.
 */
function sn_purge_verify_backoff_for( $attempt, $base ) {
	$attempt = (int) $attempt;
	$base    = (int) $base;
	if ( $attempt < 1 || $base <= 0 ) {
		return 0;
	}
	return $base * $attempt;
}

/**
 * Probe every verified route. A route that reads stale is tried again after a
 * wait, up to $attempts tries, and the last try purges Cloudflare again first.
 * Returns the per-route probe results and a `resolved` verdict: false only when
 * a route is DEFINITIVELY stale. An unreachable route, or one with no marker,
 * is reported as unknown and never flips it.
 *
 * Runs in the request of a manual purge, and from WP-Cron after an automatic
 * one (inc/purge-verify-cron.php). By default a stale route waits 1.5 s, then 3 s.
 *
 * @param int      $expect_epoch The epoch the current purge bumped to.
 * @param int      $attempts     Max probes per route (>=1).
 * @param int|null $backoff_us   Microseconds between attempts; null = the filterable
 *                               default (1.5s). Tests pass 0.
 * @return array{routes:array<int,array>,resolved:bool}
 */
function sn_purge_verify_routes( $expect_epoch, $attempts = 3, $backoff_us = null ) {
	if ( null === $backoff_us ) {
		$backoff_us = (int) apply_filters( 'sn_purge_verify_backoff_us', 1500000 );
	}
	$attempts = max( 1, (int) $attempts );
	$results  = array();
	$resolved = true;

	foreach ( sn_verified_purge_routes() as $route ) {
		$url   = home_url( $route );
		$probe = null;
		for ( $i = 0; $i < $attempts; $i++ ) {
			if ( $i > 0 ) {
				// WAIT FIRST, purge again only on the last attempt. A purge already
				// went out before this function ran, and another one would empty the
				// copy this loop is waiting for. The last attempt is for an inner
				// cache that gave Cloudflare an old page, which no wait resolves.
				$is_last = ( $i === $attempts - 1 );
				if ( $is_last ) {
					if ( function_exists( 'sn_cf_purge_everything_verified' ) ) {
						sn_cf_purge_everything_verified();
					} elseif ( function_exists( 'sn_cf_purge_everything' ) ) {
						sn_cf_purge_everything();
					}
				}
				$wait = sn_purge_verify_backoff_for( $i, $backoff_us );
				if ( $wait > 0 ) {
					usleep( $wait ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- bounded; runs in a manual purge or in WP-Cron
				}
			}
			$probe = sn_purge_probe( $url, $expect_epoch );
			// Fresh, or unknown (re-purging can't resolve an unreachable / marker-less
			// route) — stop escalating either way.
			if ( true === $probe['fresh'] || null === $probe['fresh'] ) {
				break;
			}
		}
		$results[] = $probe;
		if ( false === $probe['fresh'] ) {
			$resolved = false;
		}
	}

	return array( 'routes' => $results, 'resolved' => $resolved );
}
