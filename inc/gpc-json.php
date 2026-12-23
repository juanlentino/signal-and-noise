<?php
/**
 * Signal & Noise — /.well-known/gpc.json (Global Privacy Control support).
 *
 * Serves the GPC support resource per the spec
 * (https://globalprivacycontrol.github.io/gpc-spec/): {"gpc":true,"lastUpdate":"…"}.
 * This is the server-side DECLARATION that the site honors GPC — the counterpart
 * to the analytics beacon's client-side GPC bail (assets/js/sn-beacon.js). The
 * site sets no cookies on readers and sets no cross-site tracking, so the declaration is honest.
 *
 * Same mechanism as /.well-known/security.txt: a rewrite rule and the
 * sn_machine query var (inc/machine-routes.php), answered at template_redirect
 * priority 0. lastUpdate is a FIXED date (not request-time) so the resource is
 * byte-stable and edge-cacheable.
 *
 * @package SignalNoise
 * @since 10.19.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'SN_GPC_LAST_UPDATE' ) ) {
	// Date the GPC-honoring posture was last affirmed. Bump only when the
	// privacy posture materially changes — keeps the JSON cache-stable.
	define( 'SN_GPC_LAST_UPDATE', '2026-06-30' );
}

/**
 * Build the GPC support JSON. Static scalars only.
 *
 * @return string
 */
function sn_gpc_json_body() {
	return (string) wp_json_encode(
		array(
			'gpc'        => true,
			'lastUpdate' => SN_GPC_LAST_UPDATE,
		)
	);
}

/**
 * Emit the application/json header + body.
 */
function sn_gpc_json_send() {
	header( 'Content-Type: application/json; charset=utf-8' );
	// The shared-cache lifetime (inc/cache-headers.php); anonymous only.
	if ( function_exists( 'sn_edge_cache_send_machine' ) ) {
		sn_edge_cache_send_machine();
	}
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- application/json document from wp_json_encode of static scalars; HTML escaping would corrupt the JSON.
	echo sn_gpc_json_body();
}

/**
 * template_redirect handler: serve the GPC resource, then exit.
 */
function sn_gpc_json_maybe_serve() {
	if ( 'gpc' !== get_query_var( 'sn_machine' ) ) {
		return;
	}
	sn_gpc_json_send();
	exit;
}

if ( ! defined( 'SN_GPC_JSON_TEST' ) || ! SN_GPC_JSON_TEST ) {
	add_action( 'template_redirect', 'sn_gpc_json_maybe_serve', 0 );
}
