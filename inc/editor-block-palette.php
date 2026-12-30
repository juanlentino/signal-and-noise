<?php
/**
 * Signal & Noise — Curated editor block palette (v9.10.0).
 *
 * Narrows the post/page inserter to the blocks this theme actually renders,
 * plus the core authoring primitives a writer reaches for, plus the site's
 * contact-form block. A smaller inserter = less noise, fewer "why is this
 * here" blocks that the brutalist cascade never styled.
 *
 * THE FIREWALL (why this is safe): the curated list is applied ONLY in the
 * post/page CONTENT editor. Two firewall checks, BOTH required:
 *
 *   1. Site Editor by NAME (`$context->name === 'core/edit-site'`) — editing a
 *      PAGE in the Site Editor sets `$context->post` to that page object, so an
 *      `empty($context->post)` check alone is NOT enough: the curated list
 *      would wrongly starve the Site Editor (which needs every block for
 *      templates). The name check is the real Site-Editor firewall.
 *   2. Post-less contexts (`empty($context->post)`) — the post-list-screen
 *      context, widgets, etc.
 *
 * Verified vs WordPress/WordPress trunk (class-wp-block-editor-context.php:
 * `public $name = 'core/edit-post'; public $post = null;` — documented $name
 * values: core/edit-post, core/edit-site, core/edit-widgets,
 * core/customize-widgets).
 *
 * We also bail when `$allowed` is already an array — never clobber a peer
 * plugin that has already narrowed the inserter.
 *
 * CONSERVATIVE BY DESIGN: missing a block the theme uses would break editing
 * of a template-derived page. The `$used` list below is the enumerated union
 * of every block in templates/*.html, parts/*.html, and patterns/*.php.
 *
 * @package SignalNoise
 * @since   theme v9.10.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Curate the allowed block types for the post/page editor.
 *
 * @param bool|string[]           $allowed Array of block slugs, or boolean to
 *                                         enable/disable all (default true).
 * @param WP_Block_Editor_Context $context The current block editor context.
 * @return bool|string[] The curated allowlist in the post editor; $allowed
 *                       unchanged everywhere else.
 */
function sn_theme_allowed_blocks( $allowed, $context ) {
	// Firewall 1: the Site Editor (core/edit-site) keeps the full registered
	// palette so template editing is never starved. Checked by NAME because
	// editing a PAGE in the Site Editor sets $context->post — an empty($post)
	// check alone would wrongly curate it. (WP_Block_Editor_Context->name,
	// verified vs trunk; default 'core/edit-post'.)
	if ( isset( $context->name ) && 'core/edit-site' === $context->name ) {
		return $allowed;
	}

	// Firewall 2: post-less contexts (widgets, customizer-widgets, the
	// post-list screen) keep the full registered palette too.
	if ( empty( $context->post ) ) {
		return $allowed;
	}

	// Never clobber a peer plugin that already curated the inserter.
	if ( is_array( $allowed ) ) {
		return $allowed;
	}

	// Firewall 3 (v12.19.1): the Notes Page's body is a SLOT, not a page body.
	//
	// /notes renders entirely from inc/page-notes-render.php (hero, search,
	// rows, folds, pagination): the route prints it at template_redirect and
	// exits. v12.19.0 made the Page's post_content render into ONE place
	// inside that: the hero's right column, a ~577px rail beside the masthead.
	//
	// So this editor is NOT the /now, /uses, /resume situation, where the body
	// IS the page and what you see is what you get. Here the body is a narrow
	// column of a page you cannot otherwise edit, and the editor gives no hint
	// of that: a Cover block or a gallery inserted here renders inside the
	// rail. Narrowing the palette to the one block the slot exists for is the
	// only thing on this screen that can say so.
	//
	// Resolved by ID through the same get_page_by_path('notes') the slot uses,
	// never by comparing post_name here — two independent resolutions of "the
	// Notes page" is exactly how the editor restriction and the slot end up
	// pointing at different posts after a slug change.
	if ( 'page' === ( $context->post->post_type ?? '' ) ) {
		$sn_notes_page = get_page_by_path( 'notes' );
		if ( $sn_notes_page && (int) $sn_notes_page->ID === (int) ( $context->post->ID ?? 0 ) ) {
			return array( 'signal-noise/pillar-essays' );
		}
	}

	// Every block the theme's templates / parts / patterns actually render.
	// Enumerated from templates/*.html, parts/*.html, patterns/*.php — keep in
	// sync when those gain a new block, or that block vanishes from the inserter.
	$used = array(
		'core/paragraph',
		'core/heading',
		'core/list',
		'core/list-item',
		'core/image',
		'core/html',
		'core/group',
		'core/columns',
		'core/column',
		'core/buttons',
		'core/button',
		'core/separator',
		'core/spacer',
		'core/shortcode',
		'core/social-links',
		'core/social-link',
		'core/navigation',
		'core/navigation-link',
		'core/template-part',
		'core/post-content',
		'core/post-title',
		'core/post-date',
		'core/post-excerpt',
		'core/post-terms',
		'core/post-template',
		'core/post-navigation-link',
		'core/query',
		'core/query-no-results',
		'core/query-pagination',
		'core/query-pagination-next',
		'core/query-pagination-previous',
	);

	// Core authoring primitives a writer reasonably reaches for in post content
	// even though no template hard-codes them — quotes, code, tables, media.
	$authoring = array(
		'core/quote',
		'core/pullquote',
		'core/code',
		'core/preformatted',
		'core/verse',
		'core/table',
		'core/details',
		'core/footnotes',
		'core/media-text',
		'core/cover',
		'core/gallery',
		'core/video',
		'core/audio',
		'core/file',
		'core/embed',
		'core/more',
		'core/nextpage',
		'core/page-list',
		'core/site-logo',
		// Reusable / synced Patterns block — without it, synced patterns the
		// author has created would silently vanish from the inserter.
		'core/block',
	);

	// The site's contact-form block (Fluent Forms). Verified from its source:
	// app/Services/Blocks/GutenbergBlock.php → register_block_type('fluentfom/guten-block', ...).
	// (The "fluentfom" spelling is Fluent Forms' own namespace, not a typo here.)
	$contact = array( 'fluentfom/guten-block' );

	// The companion plugin's blocks (signal-and-noise-tools). Right now that's the
	// 'signal-noise/scheduled' date-window content gate shipped in plugin v6.40.0.
	// Without it the block is curated out of the page/post inserter AND flagged
	// not-allowed on paste, making the scheduled-content subsystem unusable on
	// this site. Keep in sync if the companion plugin ships more author-facing blocks.
	$companion = array( 'signal-noise/scheduled' );

	// The theme's OWN blocks (inc/blocks-register.php). pillar-essays is
	// owner-placeable on the /provenance/ hub Page, a DB CMS page edited in
	// this curated post editor: curating it out would make the rail
	// uninsertable (v10.47.0). sidenote + pull-quote were a pre-existing gap
	// in the $used enumeration; they appear in patterns/sidenote.php and
	// patterns/pull-quote.php, so the "union of every block in patterns"
	// mandate above already owed them a seat.
	$theme_blocks = array(
		'signal-noise/sidenote',
		'signal-noise/pull-quote',
		'signal-noise/pillar-essays',
		'signal-noise/prov-chip',
		'signal-noise/prov-panel',
		'signal-noise/related-notes',
		'signal-noise/cited-by',
		'signal-noise/note-share',
		'signal-noise/note-reply',
		'signal-noise/updated-date',
		'signal-noise/post-pillar',
		'signal-noise/theme-toggle',
		'signal-noise/suggestions-404',
		'signal-noise/meta-nav',
		'signal-noise/next-essay',
		'signal-noise/lang-toggle',
		// The key-term reading aid: a dynamic block, inserted directly.
		'signal-noise/term',
		'signal-noise/print-colophon',
		'signal-noise/note-cite',
		'signal-noise/note-translated',
		'signal-noise/note-es-tags',
	);

	return array_values( array_unique( array_merge( $used, $authoring, $contact, $companion, $theme_blocks ) ) );
}
add_filter( 'allowed_block_types_all', 'sn_theme_allowed_blocks', 10, 2 );
