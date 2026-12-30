<?php
/**
 * Signal & Noise theme bootstrap.
 *
 * Loads the theme's modules from inc/, in this order, and does nothing else.
 * Where a line has a comment, it says what the module adds or why it is here.
 *
 * The theme version is the `Version:` header in style.css. What the companion
 * plugin does is listed in its own README:
 * https://github.com/juanlentino/signal-and-noise-tools
 *
 * @package SignalNoise
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/inc/setup.php';
require_once __DIR__ . '/inc/editor-block-palette.php';
require_once __DIR__ . '/inc/asset-combine.php'; // v10.21.6: combined+minified stylesheet delivery (fail-open to per-file enqueues)
require_once __DIR__ . '/inc/assets-frontend.php';
require_once __DIR__ . '/inc/print-running-head.php';
require_once __DIR__ . '/inc/frontend-filters.php';
require_once __DIR__ . '/inc/table-header-scope.php'; // 2026-10: the comparison table's header cells carry scope="col" on render
require_once __DIR__ . '/inc/front-page-fallback.php';
require_once __DIR__ . '/inc/og-fonts.php';
require_once __DIR__ . '/inc/notes-og-card.php'; // v10.39.0: bespoke 1200x630 /notes-index share card via the plugin's sn_og_image_url seam (plugin-guarded)
require_once __DIR__ . '/inc/wp-update-integration.php';

require_once __DIR__ . '/inc/template-maintenance.php';
require_once __DIR__ . '/inc/purge-verify.php'; // v10.23.0: render-epoch marker, the report of the last purge, and the check of key pages after a manual purge
require_once __DIR__ . '/inc/purge-verify-cron.php'; // v10.25.0: deferred WP-Cron route verify for auto-purges (folds routes/resolved back into the report)
require_once __DIR__ . '/inc/notes-reading-time.php'; // v10.42.2: reading-time helper, extracted from page-notes-render.php so it is available in REST/MCP (the /notes renderer is template-route-only)
require_once __DIR__ . '/inc/notes-index-helpers.php'; // v10.49.0: the /notes index pure helpers, which the /notes router and its renderer call
require_once __DIR__ . '/inc/notes-index-row.php'; // v11.10.0: /notes index row + year-spine rendering, extracted from page-notes-render.php (needs the helpers above).
require_once __DIR__ . '/inc/notes-es.php'; // The notes in Spanish: the list at /notas/ and the page of one note (the companion plugin keeps them)
require_once __DIR__ . '/inc/notes-tags-data.php';
require_once __DIR__ . '/inc/notes-tags-group-meta.php'; // 13.4.0: the Group field on Posts › Tags; the page files by term meta first.
require_once __DIR__ . '/inc/page-notes-template.php';
require_once __DIR__ . '/inc/page-index-template.php'; // C3 (v10.7.0): /index whole-site dossier virtual route (loads inc/page-index-render.php)
require_once __DIR__ . '/inc/cms-page-styles.php'; // v10.36.0: one stylesheet each for /now, /about/uses, /accessibility, /workflow and /resume (with /cv)
require_once __DIR__ . '/inc/patterns.php';
require_once __DIR__ . '/inc/blocks-register.php';
require_once __DIR__ . '/inc/blocks-php-only.php'; // v13.1.0: the template furniture as PHP-only blocks (WP 7.0 autoRegister)
require_once __DIR__ . '/inc/block-styles-enqueue.php'; // block-scoped stylesheets via core's wp_enqueue_block_style (on-demand + inlined), under assets/css/blocks/
require_once __DIR__ . '/inc/template-part-areas.php'; // v13.1.0: declares the "article" template part area (post-frontmatter, post-closing)
require_once __DIR__ . '/inc/speculation.php'; // v13.1.0: speculative loading raised to prerender/moderate unless the plugin's callback is registered on the filter (then its switch decides); core's query-string exclusion already covers search + pagination; /resume prerenders its other lane
require_once __DIR__ . '/inc/blocks-view-transitions.php';
require_once __DIR__ . '/inc/abilities-registration.php';
require_once __DIR__ . '/inc/post-frontmatter.php';
require_once __DIR__ . '/inc/pillar-title-eyebrow.php'; // v10.48.0: designation eyebrow ("№ 1.01 · Pillar Essay" → /provenance/) on the flagged essay Page's own title
require_once __DIR__ . '/inc/pages-es.php'; // The Spanish Pages: the line under a translated one's title.
require_once __DIR__ . '/inc/essay-es.php'; // A paper on a Spanish page: its place in the series, and where a link to it leads.
require_once __DIR__ . '/inc/essay-signal-path.php'; // 2026.10: the pillar series as a signal path under the brow
require_once __DIR__ . '/inc/essay-tracklist.php'; // 2026.10: the essay's sections as a tracklist under the signal path
require_once __DIR__ . '/inc/essay-runout.php'; // 2026.10: the signed record's matrix line after the essay
require_once __DIR__ . '/inc/search-marker-lane.php'; // 2026.10: where a search term occurs across each result
require_once __DIR__ . '/inc/resume-lanes.php'; // 2026.10: résumé roles on one shared timeline
require_once __DIR__ . '/inc/provenance-title-badge.php'; // v11.11.0: the provenance badge joins the BROW on signed Pages (was appended at the content foot by the plugin's the_content filter).
require_once __DIR__ . '/inc/block-bindings.php';
require_once __DIR__ . '/inc/post-time-to-read.php'; // 2026-11-10: core's Time to Read block, worded "N min read" from the plugin's figure
require_once __DIR__ . '/inc/post-updated-date.php';
require_once __DIR__ . '/inc/provenance-surface.php'; // v10.30.0: [sn_prov_chip] byline pill + [sn_prov_panel] record — theme-side placement for the plugin's public provenance rendering (plugin-guarded)
require_once __DIR__ . '/inc/print-colophon.php'; // the printed note's proof: full hash, status, verify address written out
require_once __DIR__ . '/inc/related-notes.php';
require_once __DIR__ . '/inc/cited-by.php'; // v10.21.0: [sn_cited_by] reverse-link footer (complement to deliberately-dead pingbacks)
require_once __DIR__ . '/inc/next-essay.php'; // 14.9.0: the next pillar, at the end of each essay
require_once __DIR__ . '/inc/404-recovery.php';
require_once __DIR__ . '/inc/search-404.php'; // 2026-11-10: the 404 search is core/search, submitting to /notes/
require_once __DIR__ . '/inc/post-share.php';
require_once __DIR__ . '/inc/note-formats.php'; // "Also as Markdown · JSON · Print" under the Cite line (2026-10-31)
require_once __DIR__ . '/inc/note-cite.php'; // Cite this note: the plugin's APA line and DOI under the share row, with APA and BibTeX copy buttons (plugin-guarded)
require_once __DIR__ . '/inc/note-reply.php'; // v12.9.0: [sn_note_reply] reply-by-correspondence row (reuses the contact-alias machinery)
require_once __DIR__ . '/inc/note-link-previews.php'; // v12.10.0: internal note-link hover previews (server-stamped data, no reader-side fetch)
require_once __DIR__ . '/inc/article-toc.php';
require_once __DIR__ . '/inc/feed-json.php';
require_once __DIR__ . '/inc/feed-enrichment.php';
require_once __DIR__ . '/inc/feed-subscribe-page.php';
require_once __DIR__ . '/inc/command-palette.php';
require_once __DIR__ . '/inc/keyboard-nav.php'; // C5 (v10.7.0): single-note j/k prev/next + "?" keyboard cheat-sheet
require_once __DIR__ . '/inc/discography-render.php';
require_once __DIR__ . '/inc/music-featured-render.php'; // v9.15.0: [sn_music_featured] hero player (reads sn_music_featured filter)
require_once __DIR__ . '/inc/beacon.php'; // P1: first-party edge analytics beacon enqueue
require_once __DIR__ . '/inc/identity-rels.php'; // A4 (v10.5.0): <link rel="me"> head links from sn_settings social.same_as
require_once __DIR__ . '/inc/humans-txt.php'; // C4 (v10.5.0): /humans.txt virtual route + rel=author autodiscovery + maker's-mark comment
require_once __DIR__ . '/inc/security-txt.php'; // v10.13.0: /.well-known/security.txt (RFC 9116) virtual route
require_once __DIR__ . '/inc/signed-content-guard.php'; // nothing foreign inside the signed post content: MailPoet's the_content append moves to its own footer path
require_once __DIR__ . '/inc/password-entries.php'; // entries with a password stay out of lists (main query, query block) and of previous/next links
require_once __DIR__ . '/inc/cache-headers.php'; // edge cache lifetimes and the feed list behind `Cache-Control: public, max-age=0` plus Cloudflare-CDN-Cache-Control (stale-while-revalidate, stale-if-error)
require_once __DIR__ . '/inc/cache-headers-rules.php'; // the pure rules: anonymous reads only, listed feeds only, never over a Cache-Control already set
require_once __DIR__ . '/inc/cache-headers-hooks.php'; // sends them: public HTML and feeds at template_redirect 100, the machine files from their send functions; anonymous reads only
require_once __DIR__ . '/inc/llms-txt.php'; // v10.19.0: /llms.txt + /llms-full.txt virtual routes (llmstxt.org AEO discoverability)
require_once __DIR__ . '/inc/gpc-json.php'; // v10.19.0: /.well-known/gpc.json virtual route (Global Privacy Control declaration)
require_once __DIR__ . '/inc/opensearch.php'; // v10.19.0: /opensearch.xml virtual route + rel=search autodiscovery (search provider over /notes/?s=)
require_once __DIR__ . '/inc/machine-routes.php'; // 2026-11-10: rewrite rules + sn_machine query var for the seven machine files, so they resolve as routes, not 404s; flushed once when the rule set changes
require_once __DIR__ . '/inc/agents-manifest.php'; // v10.37.0: /.well-known/agents.json machine-surfaces discovery manifest (machine-readability program, sub-project A)
require_once __DIR__ . '/inc/note-uid.php'; // v10.49.0: canonical lowercase+trim read of the plugin-owned _sn_prov_uid meta (shared by the .json twin + both feeds; closes a trim drift)
require_once __DIR__ . '/inc/content-json-document.php'; // v10.38.0: content-as-data JSON document builder (machine-readability, sub-project C)
require_once __DIR__ . '/inc/content-json.php';          // v10.38.0: /<url>.json virtual route — every Note/Page reachable as JSON (machine-readability, sub-project C)
require_once __DIR__ . '/inc/note-markdown.php';         // A note's Markdown twin, advertised; the edge Worker serves /notes/<slug>.md
require_once __DIR__ . '/inc/disable-smart-quotes.php'; // v10.13.2: straight quotes — disable wptexturize site-wide
require_once __DIR__ . '/inc/seo-route-meta.php'; // v10.13.0: template-driven Page descriptions for the plugin's sn_seo_singular_description filter (today /colophon)
require_once __DIR__ . '/inc/availability.php'; // D5 (v10.9.0): [sn_availability] line in the /contact + /services heroes (reads sn_settings identity.availability)
require_once __DIR__ . '/inc/contact-email.php'; // v10.16.0: [sn_email] scraper-resistant /contact aliases (client-side assembly, no plaintext/mailto in source)
require_once __DIR__ . '/inc/feed-websub.php'; // D4 (v10.9.0): WebSub <atom:link rel="hub"> advertisement in the RSS2 + Atom feeds
require_once __DIR__ . '/inc/palettes.php'; // v12.0.0: every palette the site can present (root + variations + dark), read from the files that define them
require_once __DIR__ . '/inc/nav-current.php'; // 2026.10: aria-current="page" on the header nav link for the page being viewed (custom links get none from core)
require_once __DIR__ . '/inc/hero-pulse.php'; // 2026.10: the home hero's pulse, the last 24 hours of traffic as a waveform (plugin-guarded, shape only)
require_once __DIR__ . '/inc/home-latest-line.php'; // 2026.10: the home hero's latest line, the newest note on the pulse
require_once __DIR__ . '/inc/dark-mode.php'; // v11.13.0: dark palette plumbing — pre-paint data-theme stamp, per-scheme theme-color, the brand icon set (assets/brand/), [sn_theme_toggle]
require_once __DIR__ . '/inc/lang-toggle.php'; // The EN / ES link on the bilingual storefront pages (pairing lives in the companion plugin's inc/bilingual.php)
require_once __DIR__ . '/inc/header-lang-menu.php'; // EN | ES inside the menu dialog below 375px
require_once __DIR__ . '/inc/lang-chrome.php'; // The header and footer in Spanish on the Spanish pages, and the site-wide Español link
require_once __DIR__ . '/inc/site-title-logo.php'; // The header logo: core/site-title, with the wordmark class, its label, and the Spanish home
