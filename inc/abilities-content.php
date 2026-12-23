<?php
/**
 * Signal & Noise — Abilities API: content-facing abilities.
 *
 * 3 read abilities in the 'content' category:
 *   - signal-and-noise/list-block-patterns
 *   - signal-and-noise/get-page-notes-pillars
 *   - signal-and-noise/get-reading-time-for-slug
 *
 * Extracted from inc/abilities-registration.php by the v9.1.7 split (B-11
 * theme-side, companion to plugin v4.1.3). The 3 impl functions are
 * co-located with their registrations.
 *
 * @package SignalNoise
 * @since 9.1.7 (content from 9.1.0)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sn_theme_register_content_abilities() {
	if ( ! function_exists( 'wp_register_ability' ) ) {
		return;
	}

	wp_register_ability( 'signal-and-noise/list-block-patterns', array(
		'label'               => 'List block patterns',
		'description'         => 'Enumerates all registered block patterns with category + keywords + viewport hints. Optional `category` input filters to a single pattern category.',
		'category'            => 'content',
		'permission_callback' => 'sn_theme_perm_read',
		'execute_callback'    => 'sn_theme_ability_list_block_patterns',
		'input_schema'        => array(
			'type'                 => 'object',
			'properties'           => array(
				'category' => array(
					'type'        => 'string',
					'description' => 'Optional filter to a single pattern category slug.',
				),
			),
			'additionalProperties' => false,
		),
		'output_schema'       => array(
			'type'     => 'object',
			'required' => array( 'patterns', 'categories' ),
			'properties' => array(
				'patterns'   => array(
					'type'        => 'array',
					'description' => 'Registered block patterns with metadata.',
					'items'       => array(
						'type'       => 'object',
						'properties' => array(
							'name'           => array( 'type' => 'string', 'description' => 'Unique pattern identifier (namespace/slug).' ),
							'title'          => array( 'type' => 'string', 'description' => 'Human-readable pattern title.' ),
							'description'    => array( 'type' => 'string', 'description' => 'Pattern description.' ),
							'categories'     => array( 'type' => 'array', 'description' => 'Pattern category slugs.', 'items' => array( 'type' => 'string' ) ),
							'keywords'       => array( 'type' => 'array', 'description' => 'Search keywords for the pattern.', 'items' => array( 'type' => 'string' ) ),
							'viewport_width' => array( 'type' => 'integer', 'description' => 'Pattern viewport width in pixels; 0 if unset.' ),
						),
					),
				),
				'categories' => array(
					'type'        => 'array',
					'description' => 'Registered block pattern categories.',
					'items'       => array(
						'type'       => 'object',
						'properties' => array(
							'name'  => array( 'type' => 'string', 'description' => 'Category slug.' ),
							'label' => array( 'type' => 'string', 'description' => 'Human-readable category label.' ),
						),
					),
				),
			),
		),
		'meta'                => array(
			'show_in_rest' => true,
			'annotations'  => array(
				'idempotent'      => true,
				'open_world_hint' => false,
				'readonly'        => true,
			),
		),
	) );

	wp_register_ability( 'signal-and-noise/get-page-notes-pillars', array(
		'label'               => 'List /notes pillar essays',
		'description'         => "Returns metadata for the SN pillar essays — slug, title, URL, summary dek, reading time, last modified, editorial designation. Pillars derive from published Pages the plugin flags with '_sn_pillar' meta (hub-children fallback) and render via the signal-noise/pillar-essays block.",
		'category'            => 'content',
		'permission_callback' => 'sn_theme_perm_read',
		'execute_callback'    => 'sn_theme_ability_page_notes_pillars',
		'input_schema'        => array(
			'type'                 => 'object',
			'properties'           => array(),
			'additionalProperties' => false,
		),
		'output_schema'       => array(
			'type'     => 'object',
			'required' => array( 'pillars' ),
			'properties' => array(
				'pillars' => array(
					'type'        => 'array',
					'description' => 'Curated /notes pillar essays with computed reading time + last-modified.',
					'items'       => array(
						'type'       => 'object',
						'properties' => array(
							'slug'                 => array( 'type' => 'string', 'description' => 'Pillar essay path slug (e.g., "provenance/over-detection").' ),
							'title'                => array( 'type' => 'string', 'description' => 'Pillar essay title.' ),
							'url'                  => array( 'type' => 'string', 'format' => 'uri', 'description' => 'Absolute URL to the pillar essay.' ),
							'summary'              => array( 'type' => 'string', 'description' => 'Editorial dek summarizing the pillar.' ),
							'reading_time_minutes' => array( 'type' => 'integer', 'description' => 'Estimated reading time in minutes; 0 if the slug does not resolve to a post.', 'minimum' => 0 ),
							'last_modified'        => array( 'type' => 'string', 'description' => 'YYYY-MM-DD of the resolved post\'s last modification; empty string if no matching post was found.' ),
							'designation'          => array( 'type' => 'string', 'description' => 'Owner editorial numbering from the _sn_pillar_designation Page meta (e.g. "1.01"); empty string when unset.' ),
						),
					),
				),
			),
		),
		'meta'                => array(
			'show_in_rest' => true,
			'annotations'  => array(
				'idempotent'      => true,
				'open_world_hint' => false,
				'readonly'        => true,
			),
		),
	) );

	wp_register_ability( 'signal-and-noise/get-reading-time-for-slug', array(
		'label'               => 'Get reading time for slug',
		'description'         => 'Returns the computed reading-time minutes for a page or post identified by slug (pages are tried first, then posts). Minutes come directly from sn_get_reading_time() — the plugin\'s 225-wpm reading-time source of truth, the same basis as the [sn_reading_time] shortcode. Returns minutes=0 if the slug does not resolve to publicly-viewable content (so it cannot be used to probe for non-public pages or posts).',
		'category'            => 'content',
		'permission_callback' => 'sn_theme_perm_read',
		'execute_callback'    => 'sn_theme_ability_reading_time_for_slug',
		'input_schema'        => array(
			'type'       => 'object',
			'required'   => array( 'slug' ),
			'properties' => array(
				'slug' => array(
					'type'      => 'string',
					'minLength' => 1,
					'examples'  => array( 'notes-pillar-audio-engineering-101', 'mastering-loudness-targets' ),
				),
			),
			'additionalProperties' => false,
		),
		'output_schema'       => array(
			'type'     => 'object',
			'required' => array( 'slug', 'minutes' ),
			'properties' => array(
				'slug'      => array( 'type' => 'string' ),
				'minutes'   => array( 'type' => 'integer', 'minimum' => 0 ),
				'wpm_basis' => array( 'type' => 'integer' ),
			),
		),
		'meta'                => array(
			'show_in_rest' => true,
			'annotations'  => array(
				'idempotent'      => true,
				'open_world_hint' => false,
				'readonly'        => true,
			),
		),
	) );
}
add_action( 'wp_abilities_api_init', 'sn_theme_register_content_abilities' );

/**
 * Execute callback: signal-and-noise/list-block-patterns.
 *
 * Enumerates the block-pattern + pattern-category registries. Optional
 * input.category filters to a single category slug.
 *
 * @since 9.1.0
 * @param array|null $input { category?: string }
 * @return array|WP_Error { patterns: array, categories: array }
 */
function sn_theme_ability_list_block_patterns( $input = array() ) {
	try {
		if ( ! class_exists( 'WP_Block_Patterns_Registry' )
			|| ! class_exists( 'WP_Block_Pattern_Categories_Registry' ) ) {
			return new WP_Error(
				'theme_dependency_missing',
				'WP_Block_Patterns_Registry not available — requires WP 5.5+.',
				array( 'status' => 503 )
			);
		}

		$filter_cat = '';
		if ( is_array( $input ) && isset( $input['category'] ) ) {
			$filter_cat = (string) $input['category'];
		}

		$raw_patterns = WP_Block_Patterns_Registry::get_instance()->get_all_registered();
		$patterns     = array();
		foreach ( (array) $raw_patterns as $p ) {
			$p_cats = isset( $p['categories'] ) ? (array) $p['categories'] : array();
			if ( '' !== $filter_cat && ! in_array( $filter_cat, $p_cats, true ) ) {
				continue;
			}
			$patterns[] = array(
				'name'           => isset( $p['name'] )           ? (string) $p['name']           : '',
				'title'          => isset( $p['title'] )          ? (string) $p['title']          : '',
				'description'    => isset( $p['description'] )    ? (string) $p['description']    : '',
				'categories'     => $p_cats,
				'keywords'       => isset( $p['keywords'] )       ? (array) $p['keywords']        : array(),
				'viewport_width' => isset( $p['viewport_width'] ) ? (int) $p['viewport_width']    : 0,
			);
		}

		$raw_cats = WP_Block_Pattern_Categories_Registry::get_instance()->get_all_registered();
		$categories = array();
		foreach ( (array) $raw_cats as $c ) {
			$categories[] = array(
				'name'  => isset( $c['name'] )  ? (string) $c['name']  : '',
				'label' => isset( $c['label'] ) ? (string) $c['label'] : '',
			);
		}

		return array(
			'patterns'   => $patterns,
			'categories' => $categories,
		);
	} catch ( \Throwable $e ) {
		error_log( 'SN theme ability error in list-block-patterns: ' . $e->getMessage() );
		return new WP_Error(
			'theme_ability_error',
			sprintf( 'Theme ability failed: %s', $e->getMessage() ),
			array( 'status' => 500 )
		);
	}
}

/**
 * Execute callback: signal-and-noise/get-page-notes-pillars.
 *
 * Returns pillar metadata enriched with reading_time_minutes (computed
 * by sn_notes_reading_time_for_slug) and last_modified (read from the
 * resolved post if it exists).
 *
 * @since 9.1.0
 * @return array|WP_Error { pillars: array }
 */
function sn_theme_ability_page_notes_pillars() {
	try {
		$pillars = array();
		foreach ( sn_theme_pillar_descriptors() as $p ) {
			$reading_str = function_exists( 'sn_notes_reading_time_for_slug' )
				? (string) sn_notes_reading_time_for_slug( $p['slug'] )
				: '5 min';
			// Parse "N min" into integer minutes.
			$minutes = 0;
			if ( preg_match( '/(\d+)/', $reading_str, $m ) ) {
				$minutes = (int) $m[1];
			}

			// Last-modified is best-effort: pillars are short essays
			// stored at a path slug under /provenance/. Looked up by the
			// FULL path (#314): get_page_by_path() with a single segment
			// requires post_parent 0, and every pillar is a child of the hub,
			// so the last-segment lookup was null for all of them.
			$last_modified = '';
			if ( function_exists( 'get_page_by_path' ) ) {
				// PAGE, not 'post'. Pillars are Pages — sn_theme_pillar_descriptors()
				// selects on post_type => 'page' (_sn_pillar meta, hub-children
				// fallback). Core matches post_type IN ($post_type, 'attachment'),
				// so the old 'post' lookup could never resolve.
				$post = get_page_by_path( $p['slug'], OBJECT, 'page' );
				// Only surface the mtime of a PUBLICLY-VIEWABLE post — defense in
				// depth so a draft/private pillar never leaks its modification date
				// over the read-gated /wp-abilities run-path (parity with v9.15.x).
				if ( $post && isset( $post->post_modified )
					&& ( ! function_exists( 'is_post_publicly_viewable' ) || is_post_publicly_viewable( $post ) ) ) {
					$last_modified = substr( (string) $post->post_modified, 0, 10 );
				}
			}

			$pillars[] = array(
				'slug'                 => $p['slug'],
				'title'                => $p['title'],
				'url'                  => function_exists( 'home_url' ) ? home_url( '/' . $p['slug'] . '/' ) : '/' . $p['slug'] . '/',
				'summary'              => $p['dek'],
				'reading_time_minutes' => $minutes,
				'last_modified'        => $last_modified,
				'designation'          => isset( $p['designation'] ) ? (string) $p['designation'] : '',
			);
		}

		return array( 'pillars' => $pillars );
	} catch ( \Throwable $e ) {
		error_log( 'SN theme ability error in get-page-notes-pillars: ' . $e->getMessage() );
		return new WP_Error(
			'theme_ability_error',
			sprintf( 'Theme ability failed: %s', $e->getMessage() ),
			array( 'status' => 500 )
		);
	}
}

/**
 * Execute callback: signal-and-noise/get-reading-time-for-slug.
 *
 * v11.2.2: computes minutes DIRECTLY via the plugin's sn_get_reading_time()
 * (225-wpm source of truth, post-meta cached) instead of rendering and
 * string-parsing the [sn_reading_time] shortcode, and resolves POSTS as
 * well as pages (page lookup first, post fallback). The old page-only
 * get_page_by_path() gate meant every published post returned the uniform
 * minutes=0 over REST/MCP. wpm_basis stays 225 — the project default baked
 * into sn_get_reading_time().
 *
 * v9.15.5: gated on page viewability so it cannot double as an existence/
 * length oracle (sibling of the v9.15.4 get-active-template-structure fix).
 * v9.15.6: public-only — a non-public page (draft/private/scheduled) returns
 * a uniform minutes=0 (identical to a non-resolving slug) regardless of the
 * caller's caps, matching the plugin v4.14.5 [sn_reading_time] resolver.
 *
 * @since 9.1.0
 * @param array $input { slug: string }
 * @return array|WP_Error
 */
function sn_theme_ability_reading_time_for_slug( $input ) {
	try {
		$slug = isset( $input['slug'] ) ? (string) $input['slug'] : '';
		if ( '' === $slug ) {
			return new WP_Error(
				'invalid_input',
				'slug is required.',
				array( 'status' => 400 )
			);
		}

		// v11.2.2: minutes come straight from the plugin's sn_get_reading_time()
		// (the 225-wpm single source of truth with its post-meta cache) instead
		// of rendering + string-parsing the [sn_reading_time] shortcode. The
		// shortcode path stays untouched for front-end use.
		if ( ! function_exists( 'sn_get_reading_time' ) ) {
			return new WP_Error(
				'plugin_dependency_missing',
				'sn_get_reading_time() unavailable — the Signal & Noise Tools plugin reading-time module is not loaded.',
				array( 'status' => 503 )
			);
		}

		// v9.15.5/v9.15.6: gate so this ability cannot be used as an existence/
		// length oracle for non-public pages — the sibling of the v9.15.4
		// get-active-template-structure fix. The ability carries only the bare
		// `read` cap (any logged-in user). Without this a subscriber could
		// enumerate slugs and distinguish "a draft/private page with this slug
		// exists" (a real reading time) from "no such slug" (the 5-min fallback),
		// leaking the existence — and a coarse length proxy — of non-public
		// content. Resolve the same page the [sn_reading_time] resolver would
		// (post_type 'page', any status) and return a uniform minutes=0 unless it
		// is publicly viewable — so "exists but private" is indistinguishable from
		// "doesn't exist".
		//
		// v9.15.6: PUBLIC-ONLY, matching the plugin v4.14.5 [sn_reading_time]
		// resolver, which returns empty for any non-public post regardless of cap.
		// A read_post allowance here would be dead (the resolver blocks it
		// downstream) and would make the two layers' policies diverge. (Contrast
		// get-active-template-structure, which computes in-theme and can honor
		// read_post.) Only the integer minutes is ever returned, never content.
		// v11.2.2: resolve PAGES first (the original surface), then POSTS.
		// get_page_by_path() filters by post_type, so the page-only lookup
		// never resolved a published post — live over MCP every real post
		// returned the uniform minutes=0 (found on
		// provenance-signs-the-claim-not-the-truth, 556 words).
		$post = null;
		if ( function_exists( 'get_page_by_path' ) ) {
			$post = get_page_by_path( $slug, OBJECT, 'page' );
			if ( ! $post ) {
				$post = get_page_by_path( $slug, OBJECT, 'post' );
			}
		}
		// An entry with a password gets the minutes = 0 answer of an unknown slug.
		$is_viewable = $post
			&& '' === (string) ( $post->post_password ?? '' )
			&& function_exists( 'is_post_publicly_viewable' )
			&& is_post_publicly_viewable( $post );
		if ( ! $is_viewable ) {
			return array(
				'slug'      => $slug,
				'minutes'   => 0,
				'wpm_basis' => 225,
			);
		}

		return array(
			'slug'      => $slug,
			'minutes'   => max( 0, (int) sn_get_reading_time( $post ) ),
			'wpm_basis' => 225,
		);
	} catch ( \Throwable $e ) {
		error_log( 'SN theme ability error in get-reading-time-for-slug: ' . $e->getMessage() );
		return new WP_Error(
			'theme_ability_error',
			sprintf( 'Theme ability failed: %s', $e->getMessage() ),
			array( 'status' => 500 )
		);
	}
}
