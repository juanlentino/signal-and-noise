<?php
/**
 * Signal & Noise — /notes page, PHP-authoritative full render.
 *
 * WHY /notes IS PRINTED BY PHP: WordPress can answer a block template from a
 * saved database copy or from a cache, and more than once this page showed old
 * content while the theme's own file was right. So a `template_redirect` hook
 * here prints a render file and exits, and WordPress picks no template:
 *   - /notes, its search, the tag archives, the Spanish list, /notas/, and its
 *     tags (inc/notes-es.php): inc/page-notes-render.php
 *   - /notes/tags/ and /notas/etiquetas/: inc/page-notes-tags-render.php
 *
 * If the render file is missing, the hook does not exit, and WordPress picks
 * the template itself (templates/home.html while Notes is the Posts page).
 *
 * The cost: the Site Editor does not change the layout of these pages.
 *
 * @package SignalNoise
 * @since 7.0.x
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Is the queried object this route's own page, or nothing at all?
 *
 * WordPress picks the entry to show from the path and from the query variables
 * together, so a theme-rendered path asks for the queried object before it
 * answers. When that is another entry, or there is none and the query asked for
 * another slug, the request is WordPress's to answer, as at any address. An
 * upload whose slug is the route's leaves the address to the route.
 *
 * @param string $slug    The route's own slug.
 * @param int    $page_id The route's own page, 0 when it has none.
 * @return bool
 */
function sn_route_holds_own_query( $slug, $page_id = 0 ) {
	$held  = (int) get_queried_object_id();
	$entry = get_queried_object();
	if ( 0 === $held || ( 'attachment' === ( $entry->post_type ?? '' ) && $slug === ( $entry->post_name ?? '' ) ) ) {
		return in_array( get_query_var( 'name' ), array( '', $slug ), true );
	}
	return $held === (int) $page_id && 'page' === ( $entry->post_type ?? '' );
}

/**
 * sn_route_holds_own_query() for /notes, whose own page is the one at that path.
 *
 * @return bool
 */
function sn_notes_holds_own_query() {
	$page = get_page_by_path( 'notes' );
	return sn_route_holds_own_query( 'notes', $page ? $page->ID : 0 );
}

/**
 * Detect whether the current request is the /notes index page.
 *
 * Two-layer detection because incidents have shown is_page('notes')
 * to be unreliable in this codebase's setup (the page coexists with
 * a `notes` category and a `/notes/%postname%/` permalink structure
 * — WP's resolver sometimes routes through query paths where
 * is_page() returns false despite the URL clearly being the page):
 *
 *   1. is_page('notes') / is_page() with the seed slug — the
 *      idiomatic check, fast.
 *   2. URL-path equality on REQUEST_URI — fires regardless of how
 *      WP parsed the request. Last-resort match.
 *
 * Returns true if EITHER layer matches and no other entry is the
 * queried object (sn_notes_holds_own_query()).
 */
function sn_notes_is_index_request() {
	if ( is_page( 'notes' ) ) {
		return sn_notes_holds_own_query();
	}
	// URL-path fallback. Strip query string + trailing slash, compare
	// against the canonical bare path. WP will not have resolved a
	// single-post URL like /notes/some-slug/ to this branch — those
	// have a longer path.
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- path-compared against a fixed string, never echoed. Unsanitized: sanitize_text_field() removes percent-encoded characters.
	$req  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path = strtok( $req, '?' );
	$path = '/' . trim( (string) $path, '/' );
	return '/notes' === $path && sn_notes_holds_own_query();
}

/**
 * Detect a tag-archive request (/tag/{slug}/).
 *
 * is_tag() alone is not enough: the request must resolve to a REAL term. An
 * unknown slug resolves to none, so WordPress keeps its 404.
 *
 * When true, the `template_redirect` hook that prints /notes prints the same
 * page with a tag filter (inc/page-notes-render.php).
 */
function sn_notes_is_tag_request() {
	if ( ! function_exists( 'is_tag' ) || ! is_tag() ) {
		return false;
	}
	$obj = get_queried_object();
	return (bool) ( $obj && isset( $obj->term_id ) && (int) $obj->term_id > 0 );
}

/**
 * Does this request belong to the /notes renderer?
 *
 * ONE gate, called by both the template_redirect short-circuit below and
 * sn_notes_enqueue(). They must fire on exactly the same requests: a view the
 * renderer claims but the enqueue does not would render with no stylesheet at
 * all — the silent-unstyled failure /notes/subscribe/ shipped with from
 * v11.9.4 to v12.2.1. Sharing the predicate makes that drift impossible rather
 * than merely detectable, and a third route added later reaches both.
 *
 * @since 12.4.1
 * @return bool
 */
function sn_notes_owns_request() {
	return sn_notes_is_index_request() || sn_notes_is_tag_request() || sn_notes_is_tags_request() || sn_notes_es_is_view() || sn_notes_es_is_tags_request();
}

/**
 * Detect the /notes/tags/ glossary request.
 *
 * Path-matched, because nothing in WordPress resolves this URL: there is no
 * page and no post with that slug, so WP sets a 404 and the dispatcher has to
 * clear it. Matching the path is therefore not a fallback here (as it is for
 * /notes, which IS a real page): it is the signal, and it counts while no
 * other entry is the queried object (sn_route_holds_own_query()).
 *
 * `/notes` and `/notes/tags` cannot collide: sn_notes_is_index_request()
 * compares against the exact bare path.
 *
 * @since 12.15.0
 * @return bool
 */
function sn_notes_is_tags_request() {
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- path-compared against a fixed string, never echoed. Unsanitized: sanitize_text_field() removes percent-encoded characters.
	$req  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path = strtok( $req, '?' );
	$path = '/' . trim( (string) $path, '/' );
	return '/notes/tags' === $path && sn_route_holds_own_query( 'tags' );
}

/**
 * Which render file owns this request.
 *
 * @since 12.15.0
 * @return string Absolute path, or '' when no file exists.
 */
function sn_notes_render_file() {
	$file   = sn_notes_is_tags_request() || sn_notes_es_is_tags_request() ? 'inc/page-notes-tags-render.php' : 'inc/page-notes-render.php';
	$render = get_theme_file_path( $file );
	return file_exists( $render ) ? $render : '';
}

/**
 * Enqueue the /notes stylesheet on the /notes routes only. Mirrors
 * sn_index_enqueue() in inc/page-index-template.php: fired during the render
 * file's wp_head() (which triggers wp_enqueue_scripts), gated by the route so
 * it never loads elsewhere.
 *
 * The `sn-components` dependency is load-bearing, not decorative.
 * WP_Dependencies silently drops any handle whose dependency is unregistered
 * (no <link>, only a _doing_it_wrong). In combined mode inc/assets-frontend.php
 * registers `sn-components` as an alias resolving to `sn-styles`; declaring the
 * dependency is what opts this stylesheet into that.
 *
 * @since 12.4.1
 * @return void
 */
function sn_notes_enqueue() {
	if ( ! sn_notes_owns_request() ) {
		return;
	}
	wp_enqueue_style(
		'sn-notes',
		get_theme_file_uri( 'assets/css/notes.css' ),
		array( 'sn-components' ),
		sn_asset_ver( 'assets/css/notes.css' )
	);
}
add_action( 'wp_enqueue_scripts', 'sn_notes_enqueue', 30 );

/**
 * PURE: where a paginated tag URL should go, or '' to leave it alone. Its own
 * function, not part of the hook below, so that tests/notes-redirect.php can
 * call it.
 *
 * @param bool   $is_tag    Whether this is a tag archive request.
 * @param string $term      The active search term ('' when not searching).
 * @param int    $paged     The requested page number.
 * @param string $term_link Permalink of the tag archive ('' when unresolvable).
 * @return string Redirect target, or '' for "serve the request".
 */
function sn_notes_paged_tag_target( $is_tag, $term, $paged, $term_link ) {
	if ( ! $is_tag ) {
		return '';
	}
	// A searched tag still paginates (sn_notes_query_posts keeps
	// sn_notes_per_page() whenever a term is present), so redirecting it would
	// strand a reader on page 1 of their own search.
	if ( '' !== (string) $term ) {
		return '';
	}
	if ( (int) $paged < 2 ) {
		return '';
	}
	// No target we can name: serve the page rather than guess one.
	return is_string( $term_link ) && '' !== $term_link ? $term_link : '';
}

/**
 * PURE: where a paginated /notes index URL should go, or '' to leave it.
 *
 * The index prints every note on one page, so it has no page 2: /notes/?paged=2
 * and /notes/page/2/ both go to /notes/. A search still has pages, so a search
 * term leaves the URL alone.
 *
 * @param string $path  Request path (no query string).
 * @param string $term  The active search term ('' when not searching).
 * @param int    $paged The ?paged= page number.
 * @return string '/notes/' or ''.
 */
function sn_notes_paged_index_target( $path, $term, $paged ) {
	if ( '' !== (string) $term ) {
		return '';
	}
	$path = '/' . trim( (string) $path, '/' );
	if ( 1 === preg_match( '#^/notes/page/[0-9]+$#', $path ) ) {
		return '/notes/';
	}
	return ( '/notes' === $path && (int) $paged >= 2 ) ? '/notes/' : '';
}

/**
 * Send page 2 and later of the index and of a tag archive to page 1 (301): each
 * prints its whole list on one page. A search still has pages, so a request
 * with a search term is left alone. A tag's page number past the end is already
 * WordPress's 404 and stays one.
 *
 * Priority 0, and BEFORE the hook below, which exits.
 */
add_action( 'template_redirect', function() {
	if ( is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	// The address first: a tag's Spanish page has no page number in its query.
	$sn_paged = isset( $_GET['paged'] ) ? (int) $_GET['paged'] : (int) get_query_var( 'paged' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only.
	if ( isset( $_SERVER['REQUEST_URI'] ) ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- path-compared against a fixed pattern, never echoed.
		$sn_path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH );
		$sn_idx  = sn_notes_paged_index_target(
			$sn_path,
			function_exists( 'sn_notes_search_term' ) ? sn_notes_search_term() : '',
			$sn_paged
		);
		if ( '' !== $sn_idx && sn_notes_holds_own_query() ) {
			wp_safe_redirect( home_url( $sn_idx ), 301 );
			exit;
		}
	}
	// Retired tags are redirected by the plugin's one map
	// (signal-and-noise-tools inc/tag-retired-map.php, priority 9).
	$term_obj  = sn_notes_is_tag_request() ? get_queried_object() : null;
	$term_link = ( $term_obj && isset( $term_obj->term_id ) ) ? get_term_link( (int) $term_obj->term_id, 'post_tag' ) : '';
	$term_link = sn_notes_es_is_tag_request() ? sn_notes_es_tag_url( $term_obj ) : $term_link;
	$target    = sn_notes_paged_tag_target(
		null !== $term_obj,
		function_exists( 'sn_notes_search_term' ) ? sn_notes_search_term() : '',
		$sn_paged,
		is_string( $term_link ) ? $term_link : ''
	);
	if ( '' === $target ) {
		return;
	}
	wp_safe_redirect( $target, 301 );
	exit;
}, 0 );

/**
 * Print the /notes page, its search, a tag archive or the tag index, and exit:
 * without the exit WordPress would load its own template after this hook. The
 * top of this file says why, and what happens when the render file is missing.
 */
add_action( 'template_redirect', function() {
	// #313: /notes/?feed=rss2 resolves to the notes Page; core has already
	// sent the feed Content-Type, so the HTML index must not print under it.
	if ( is_feed() ) {
		return;
	}
	if ( ! sn_notes_owns_request() ) {
		return;
	}
	$render = sn_notes_render_file();
	if ( '' === $render ) {
		return;
	}
	// /notes/tags/, and its Spanish one, resolve to nothing in WP, so the main query has already
	// set 404 by the time we get here. Clearing is_404 is not enough on its
	// own — status_header() is what actually changes the response line, and
	// without it the page renders correctly and still answers 404 to every
	// crawler. Both, or neither is worth doing.
	if ( sn_notes_is_tags_request() || sn_notes_es_is_tags_request() ) {
		global $wp_query;
		if ( $wp_query instanceof WP_Query ) {
			$wp_query->is_404 = false;
		}
		status_header( 200 );
	}
	// This handler exits before priority 100, where the edge cache headers
	// hook; run the same policy here or /notes never carries them.
	sn_edge_cache_template_redirect();
	if ( sn_notes_es_is_view() || sn_notes_es_is_tags_request() ) {
		ob_start( 'sn_notes_es_links' );
	}
	include $render;
	exit;
}, 0 );

/**
 * Build the /notes index document title: "Notes — Site", plus "— Page N" for
 * paginated views (N>1). THIS IS THE SINGLE OWNER of the paged suffix — the
 * plugin's document_title_parts filter never fires for /notes because this
 * pre_get_document_title return short-circuits wp_get_document_title() (verified
 * against WP core). The paged read is inlined here (not via the render file's
 * sn_notes_current_page) so it has no load-order dependency on that file.
 */
function sn_notes_index_title() {
	// The owner's Settings › Identity & SEO › "/notes title" wins when set.
	// Before 14.4.2 it reached only og:title: this return short-circuits the
	// plugin's title filter, so the field never touched the <title> it names.
	$custom = function_exists( 'sn_setting' ) ? trim( (string) sn_setting( 'seo_copy.notes_title', '' ) ) : '';
	$site   = get_bloginfo( 'name' );
	$title  = '' !== $custom ? $custom : ( $site ? 'Notes — ' . $site : 'Notes' );
	$paged = (int) get_query_var( 'paged' );
	if ( $paged < 1 && isset( $_GET['paged'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only pagination index, no state change.
		$paged = (int) $_GET['paged']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	if ( $paged > 1 ) {
		$title .= ' — Page ' . $paged;
	}
	return $title;
}

/**
 * Build the /notes tag-archive document title: "Notes — {Tag} — {Site}".
 * Same single-owner contract as sn_notes_index_title(): the renderer's
 * short-circuit means this pre_get_document_title return is authoritative
 * for the route. Falls back to "Notes" when the term name is unavailable.
 */
function sn_notes_tag_title() {
	$site = get_bloginfo( 'name' );
	$obj  = get_queried_object();
	$name = ( $obj && isset( $obj->name ) ) ? $obj->name : '';
	$base = $name ? 'Notes — ' . $name : 'Notes';
	return $site ? $base . ' — ' . $site : $base;
}

/**
 * Set the document `<title>` of the /notes routes: the page's name, then the
 * site's. `pre_get_document_title` answers before WordPress builds its own.
 */
add_filter( 'pre_get_document_title', function( $title ) {
	if ( sn_notes_is_index_request() ) {
		return sn_notes_index_title();
	}
	// Before the tag branch: a Spanish tag address is a tag archive too.
	$spanish = sn_notes_es_tags_title();
	if ( '' !== $spanish ) {
		return $spanish;
	}
	if ( sn_notes_is_tag_request() ) {
		return sn_notes_tag_title();
	}
	// Ordered AFTER the tag branch on purpose: /notes/tags/ is not a tag
	// archive and get_queried_object() is null there, so sn_notes_tag_title()
	// would fall back to a bare "Notes" and the glossary would be
	// indistinguishable from the index in search results and browser tabs.
	if ( sn_notes_is_tags_request() ) {
		$site = get_bloginfo( 'name' );
		return $site ? 'Tags — ' . $site : 'Tags';
	}
	return $title;
}, 999 );

/**
 * Build the canonical Notes-search URL for a term. Empty term -> /notes/.
 * rawurlencode() the term because WP's add_query_arg() does NOT urlencode
 * values (urlencode=false), so a multi-word term would otherwise produce
 * an invalid URL.
 *
 * @param string $term Raw search term.
 * @return string Absolute /notes/ URL, with ?s= when a term is present.
 */
function sn_notes_search_redirect_target( $term ) {
	$term = trim( sanitize_text_field( (string) $term ) );
	$url  = home_url( '/notes/' );
	if ( '' !== $term ) {
		$url = add_query_arg( 's', rawurlencode( $term ), $url );
	}
	return $url;
}

// Search views are noindexed: sn_notes_search_robots() adds the directive. The
// plugin passes its list of robots directives through this filter and hands the
// result to the robots tag that core prints.
add_filter( 'sn_seo_robots_directives', function( $directives ) {
	$term = sn_notes_es_search_term();
	return sn_notes_search_robots( (array) $directives, '' !== $term ? $term : sn_notes_search_term() );
} );

/**
 * Funnel any site-wide search (?s=) to the single Notes search surface
 * (v9.8.0). There is exactly one search UI on the site — the /notes
 * archive — so a raw ?s= anywhere (old bookmarks, browser search
 * providers, a leftover global-search URL) is redirected there.
 *
 * Priority 1: AFTER the notes-render short-circuit (priority 0, which
 * already exits for the /notes index) and BEFORE redirect_canonical
 * (priority 10). Skips admin, REST, feeds, and the /notes index itself
 * (defensive — that branch has already exited) so there is no loop.
 */
add_action( 'template_redirect', function() {
	if ( is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( ! is_search() ) {
		return;
	}
	if ( sn_notes_is_index_request() ) {
		return; // already the /notes surface; its renderer handles ?s=.
	}
	wp_safe_redirect( sn_notes_search_redirect_target( get_search_query( false ) ), 302 );
	exit;
}, 1 );
