<?php
/**
 * Signal & Noise — content-as-data: the JSON document builder. Assembles a
 * per-URL JSON representation of a Note or Page (machine-readability sub-project
 * C). Testable via stubbed WP functions (mirrors inc/feed-json.php's builder).
 *
 * @package SignalNoise
 * @since 10.38.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Breadcrumb trail as an array of { name, url }. Notes: Home → Notes → self.
 * Pages: Home → (ancestors, root-first) → self. An ancestor is named while it
 * is published and has no password.
 *
 * @param WP_Post|object $post
 * @return array<int,array{name:string,url:string}>
 */
function sn_content_json_breadcrumb( $post ) {
	$crumbs = array(
		array( 'name' => 'Home', 'url' => home_url( '/' ) ),
	);
	if ( 'post' === get_post_type( $post ) ) {
		$crumbs[] = array( 'name' => 'Notes', 'url' => home_url( '/notes/' ) );
	} else {
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor_id ) {
			$ancestor = get_post( $ancestor_id );
			if ( ! $ancestor || 'publish' !== $ancestor->post_status || '' !== (string) ( $ancestor->post_password ?? '' ) ) {
				continue;
			}
			$crumbs[] = array(
				// html_entity_decode() BEFORE stripping tags: get_the_title()
				// returns entity-encoded text (WordPress stores "&" as
				// "&#038;"), and this document is read programmatically (#335).
				'name' => wp_strip_all_tags( html_entity_decode( get_the_title( $ancestor_id ), ENT_QUOTES, 'UTF-8' ) ),
				'url'  => get_permalink( $ancestor_id ),
			);
		}
	}
	$crumbs[] = array(
		'name' => wp_strip_all_tags( html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) ),
		'url'  => get_permalink( $post ),
	);
	return $crumbs;
}

/**
 * Build the full content-as-data document for a singular post/page. The caller
 * sets up the post (setup_postdata) so the_content renders blocks/shortcodes.
 *
 * @param WP_Post|object $post
 * @return array<string,mixed>
 */
function sn_content_json_document( $post ) {
	$is_post   = ( 'post' === get_post_type( $post ) );
	$permalink = get_permalink( $post );
	$html      = (string) apply_filters( 'the_content', $post->post_content );
	$text      = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( $html ) ) );
	// The plugin's dateModified (the provenance commit), the clock the JSON-LD
	// and the sitemap lastmod read. post_modified alone disagreed with them: a
	// scheduled publish does not touch it, so a Note read as modified before it
	// was published. Without the plugin, or when it has no time, post_modified.
	$modified  = function_exists( 'sn_schema_date_modified' ) ? (string) sn_schema_date_modified( $post ) : '';

	$doc = array(
		'url'            => $permalink,
		'type'           => $is_post ? 'note' : 'page',
		'title'          => wp_strip_all_tags( html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) ),
		'date_published' => get_the_date( 'c', $post ),
		'date_modified'  => '' !== $modified ? $modified : get_the_modified_date( 'c', $post ),
		'author'         => array(
			'name' => 'Juan Lentino',
			'url'  => home_url( '/about/' ),
		),
		'breadcrumb'     => sn_content_json_breadcrumb( $post ),
		'content_html'   => $html,
		'content_text'   => $text,
		'schema'         => array(
			'type'        => $is_post ? 'Article' : 'WebPage',
			'embedded_in' => 'the page <head> as a schema.org @graph (JSON-LD)',
			'page_url'    => $permalink,
		),
	);

	// Provenance: Notes always carry the reference (their proof is the
	// program); a Page carries it only once it has an anchored version, the
	// plugin's own manifest predicate (the one /resume/json-resume.json uses).
	// A uid alone is not enough: older plugins minted uids for pages that never
	// opted in, and /resume.json claimed a proof /verify could not find
	// (2026-10-18). No plugin, no anchored version: no proof claim.
	$uid = function_exists( 'sn_theme_note_uid' ) ? sn_theme_note_uid( $post->ID ) : '';
	if ( ! $is_post && ! ( function_exists( 'sn_prov_machine_pointers_manifest' ) && null !== sn_prov_machine_pointers_manifest( (int) $post->ID ) ) ) {
		$uid = '';
	}
	if ( $is_post || '' !== $uid ) {
		$doc['provenance'] = array(
			// v11.5.1: was '/provenance/verify/', which 404s live. This is the
			// fallback a Note without a uid publishes in its machine-readable
			// twin; the uid-ful branch below already upgrades to the real docket.
			// Both now point at /verify, and the test asserts they agree rather
			// than pinning a literal — the old literal pin asserted the 404 was
			// correct, which is why this survived.
			'verify_url' => home_url( '/verify/' ),
			'note'       => $is_post
				? 'This Note carries a Bitcoin-anchored authorship proof.'
				: 'This page carries a Bitcoin-anchored authorship proof.',
		);
		// Republish the subject's uid via the canonical normalized read
		// (inc/note-uid.php — v10.49.0: this call site previously inlined
		// strtolower WITHOUT the trim the other readers had, so a uid stored
		// with stray whitespace republished whitespace into the twin). It is
		// the key the /verify docket needs to fetch this subject's credential:
		// the verifier resolves a pasted URL by probing provenance.note_uid,
		// so without it paste-a-URL can never work (caught live 2026-07-21).
		// The key stays `note_uid` for every subject kind: it is the docket's
		// query parameter, not a claim about the kind.
		if ( '' !== $uid ) {
			$doc['provenance']['note_uid']   = $uid;
			$doc['provenance']['verify_url'] = home_url( '/verify?note=' . rawurlencode( $uid ) );
		}
	}

	// The plugin adds what only it can compute (v13.3.0: `content_signed`,
	// the prose exactly as the signing normalization sees it, so the
	// integrity sweep and /verify compare like with like instead of the
	// rendered content_text against raw-normalized prose — rendered
	// shortcodes and dynamic blocks made every signed Page read as drifted).
	return apply_filters( 'sn_content_json_document', $doc, $post );
}
