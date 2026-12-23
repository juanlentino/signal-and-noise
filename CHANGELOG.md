# Changelog

All notable changes to the Signal & Noise theme are documented here.

This file holds two things only: **`## [Unreleased]`**, the working log that
accumulates across pull requests, and the **current release**. Everything older
lives in [docs/changelog/](docs/changelog/).

A pull request does not bump `Version` and does not tag — it closes an issue and
adds a bullet below. A release is a separate, deliberate act:
`tools/cut-release.sh`, which stamps `style.css` **and** `readme.txt` together.

## [Unreleased]

### Changed
- **The `security` job and its helper files are removed from the workflows.** Every other check runs as before. CI only: nothing that ships changes.
- **The CI comments and lane names call PHP 8.6 a stable release.** The 8.6 lane reads "newest stable, non-blocking" and the 8.5 lane "readiness". What each lane runs is unchanged.
- **`/notes`, `/notes/tags` and `/index` answer while WordPress's queried object is the route's own page, or there is none.** When it is another entry, or the query asks for another slug, WordPress answers as it does at any address. An upload whose slug is the route's leaves the address to the route. Titles, body classes, stylesheets and redirects that ask the same functions follow. `sn_route_holds_own_query()` in `inc/page-notes-template.php`. Tests: `tests/notes-redirect.php`, `tests/page-index.php`.
- **The `/notes`, `/notes/tags` and `/index` routes compare the request path as it was sent.** Percent-encoded characters stay in the path, so a note whose slug is in Japanese or Cyrillic shows its own page. `inc/page-notes-template.php`, `inc/page-index-template.php`. Tests: `tests/notes-redirect.php`, `tests/page-index.php`.
- **The JSON copy of a note or page sends its own no-store headers.** The answer carries them whatever the query string is. `sn_content_json_send()` in `inc/content-json.php`. Test: `tests/content-json.php`.
- **The JSON copy is looked up by the path as it was sent.** A note whose slug is in Japanese or Cyrillic has a `.json` copy like any other. `sn_content_json_maybe_serve()` in `inc/content-json.php`. Test: `tests/content-json.php`.
- **The Notes page's own body prints in the hero while that page is published and has no password.** The page is found by its path. `inc/page-notes-render.php`. Test: `tests/notes-hero-structure.php`.
- **A page with a password has no tracklist.** `sn_essay_tracklist_html()` in `inc/essay-tracklist.php`. Test: `tests/essay-tracklist.php`.
- **The breadcrumb in a page's JSON copy names ancestors that are published and have no password.** `sn_content_json_breadcrumb()` in `inc/content-json-document.php`. Test: `tests/content-json-document.php`.
- **The reading-time ability answers 0 minutes for an entry with a password, as for an unknown slug.** `inc/abilities-content.php`. Test: `tests/abilities-integration.php`.
- **The pinned row on `/notes` picks a published note without a password.** `sn_notes_is_published_post()` in `inc/notes-index-helpers-hero.php`. Test: `tests/notes-index-helpers.php`.
- **An entry with a password stays out of the main query's lists, of the query block and of the previous and next links.** Home, archives, search, post feeds and a query block list the entries that have none; the entry's own address shows its title and the password form. New file `inc/password-entries.php`. Test: `tests/password-entries.php`.
- **The beacon and the command palette read their settings from a script element only.** `assets/js/sn-beacon.js` and `assets/js/command-palette.js` look for `script#sn-beacon-data` and `script#sn-cmdk-data`. Test: `tests/js/data-islands.test.cjs`.
- **J and K go to the neighbors that a note's head names.** WordPress's own `adjacent_posts_rel_link_wp_head()` prints them as `rel="prev"` and `rel="next"` on a note, and `assets/js/keyboard-nav.js` follows those two. Tests: `tests/js/single-key-shortcuts.test.cjs`, `tests/keyboard-nav.php`.
- **A preview on /music/ plays only from an https address.** `inc/discography-render.php` prints the play button for such an address, and `assets/js/discography.js` checks it before it plays. Tests: `tests/discography-render.php`, `tests/js/discography.test.cjs`.
- **Each entry of `/llms.txt` and `/llms-full.txt` is one line.** `sn_llms_txt_body()` in `inc/llms-txt.php` turns every run of white space in a title, search title, designation, dek, tag name, description or summary into one space. Test: `tests/llms-txt.php`.
- **The three AI abilities that log a malformed model reply quote its start as one JSON string.** `inc/abilities-ai-generation-rewrite-in-brand-voice.php`, `inc/abilities-ai-generation-suggest-block-pattern.php` and `inc/abilities-ai-generation-validate-brand-alignment.php` encode it, so an entry is one line of the log. Test: `tests/abilities-registration.php`.
- **Five readers of a stored body use the part its page shows now.** The note-link summary, the search marker lane, the essay tracklist, Cited by and the linked notes in More on this pass the body through `sn_visible_content()` in `inc/notes-index-helpers-display.php`, which asks the plugin to leave out hidden blocks and closed Scheduled blocks. Without the plugin the body is used as stored. Tests: `tests/note-link-previews.php`, `tests/notes-search-query.php`, `tests/essay-tracklist.php`, `tests/cited-by.php`, `tests/related-notes.php`.
- **Core alone resolves the reading path in `templates/single.html`.** `inc/reading-path-slot.php` is removed, and no global `render_block` filter is in `inc/`. Without the plugin, `inc/setup.php` registers an empty `[sn_reading_path]`, so the slot prints nothing. Test: `tests/render-block-bridges.php`.

## [2026.12.6] - 2026-12-21 — The README and humans.txt say what the theme is

### Fixed
- **CI installs its dev tools again.** `composer install` had started failing in the PHPStan and coding-standards jobs on every pull request. The Composer platform pin in `composer.json` was raised so the dev tools install again. Dev tooling only: nothing the theme ships changes.

### Documentation
- **Internal operations notes are no longer part of the public repository.** Comments and links that pointed at them were updated. Nothing a visitor sees changes.
- **The README says how the theme builds on core.** A new "Built on core" section lists the core pieces the theme is assembled from (`theme.json`, block templates and patterns, PHP-only blocks, Block Bindings, Block Hooks, the Time to Read block, the HTML API, Speculation Rules, feed namespaces, the Abilities API), what it adds where core has nothing, and the four core behaviors it turns off, each with the file to open. README only: nothing a visitor sees changes.
- **The README and two archived changelog entries describe the theme in general terms.** The README's Stack and Install sections give the minimum requirements (WordPress 7.0+, PHP 8.3+), the tested-up-to version and how the theme is distributed. The archived 2026.12.4 and 2026.12.3 entries say what each release changed. Documentation only.

### Changed
- **`/humans.txt`: the theme's own lines list the standards and name the theme.** Its Standards line lists HTML5, CSS3 and WordPress Full Site Editing, its THEME section names the theme, and without the companion plugin its Hosting line reads "a managed server, with Cloudflare for the CDN and DNS." With the plugin, the stack lines stay the colophon's own. Test: `tests/humans-txt.php`.

