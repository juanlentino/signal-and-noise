# Changelog

All notable changes to the Signal & Noise theme are documented here.

This file holds two things only: **`## [Unreleased]`**, the working log that
accumulates across pull requests, and the **current release**. Everything older
lives in [docs/changelog/](docs/changelog/).

A pull request does not bump `Version` and does not tag — it closes an issue and
adds a bullet below. A release is a separate, deliberate act:
`tools/cut-release.sh`, which stamps `style.css` **and** `readme.txt` together.

## [Unreleased]

### Added
- **A new inline script cannot ship unnoticed.** The strict Content-Security-Policy is a Cloudflare rule that allows inline scripts by hash only, and until now only the two scripts the theme already answers for were pinned. `tests/csp-inline-inventory.php` (new) reads every PHP and HTML file the theme ships and fails on an inline-script call (`wp_add_inline_script`, `wp_print_inline_script_tag`, `wp_get_inline_script_tag`, `wp_localize_script`), a literal inline `<script>` or an inline event handler that is not on its list of three: `#sn-theme-init` and the beacon and command palette JSON islands, which run nothing. Nothing a visitor sees changes.
- **`tools/cut-release.sh` refuses a release that changes a pinned CSP hash unless the release notes name the new hash.** It compares the hashes in `inc/dark-mode.php` and `inc/sn-copy.php` with the last tag. A new one must appear in a bullet under Unreleased, and the cut (and its dry run) then prints it with the instruction to add it to the Cloudflare rule's `script-src` before the release is installed. Test: `tests/cut-release-csp-hash.php` (new). `docs/CSP.md` says so under "When a hash changes".

## [2026.11.18] - 2026-11-22 — A restored view sends no arrival referrer; the footer's RSS link and the players are named in Spanish on Spanish pages

### Changed
- **The footer's RSS link reads "Suscribite por RSS" on Spanish pages** (`inc/lang-chrome-footer.php`). The label core prints for the link, and any `aria-label` or `title` that repeats it, is Spanish wherever the theme treats the page as Spanish. English pages keep "Subscribe via RSS" byte for byte, the template part keeps its English label, and the feed URL is the same.
- **Two frame names a screen reader reads are Spanish on Spanish pages.** The featured player's `title` is "Reproductor destacado de Spotify" (`inc/music-featured-render.php`) and a played cover's is "Reproductor de Spotify" (`assets/js/discography.js`, by `<html lang>`, like the command palette). Neither is painted. English is unchanged.
- **The share row and discography scripts are deferred, and the footnotes script is versioned like the rest** (`inc/assets-frontend.php`). Both scripts wait for `DOMContentLoaded` themselves and have no inline dependent. The share row loading as a blocking script made core print its clipboard helper blocking too. The footnotes script takes `sn_asset_ver()`, so its URL changes when the file does.

### Fixed
- **A page restored from the back/forward cache no longer resends the referrer the reader first arrived with** (`assets/js/sn-beacon.js`). The restored view is a new page view, and it carried the original `document.referrer` (a search engine, say), so one arrival could count twice. It now sends the site's own origin, as an in-site navigation does, which the collector files as same-site. Custom events on that view carry the same value. UTM was already first-view only.
- **A page too short to scroll reports its scroll milestones on a restored view too.** The restore reset the milestones and never evaluated them again.
- **`SN_BEACON.event` is a callable no-op when the beacon has no endpoint or token.** The script returned before defining it, so a caller could throw.
- **`[sn_email]` brings its own script** (`inc/contact-email.php`). The alias script loaded on the page with the slug `contact` only, so a Spanish contact page paired by the plugin, or any other page carrying the shortcode, would have shown "[at]/[dot]" text. The shortcode now enqueues the registered handle wherever it renders.
- **A Spotify embed with no query string gets `?theme=0`** (`inc/frontend-filters.php`). `&theme=0` was appended blind, which on such a `src` is part of the path and not a parameter. It goes on with `add_query_arg()` now.
- **The command palette finds accented titles** (`assets/js/command-palette.js`). The word split was ASCII-only, so "música" lost its prefix rank and "musica" matched nothing. Query and titles are compared with accents folded. Rows show the titles as written.

