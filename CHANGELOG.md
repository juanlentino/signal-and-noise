# Changelog

All notable changes to the Signal & Noise theme are documented here.

This file holds two things only: **`## [Unreleased]`**, the working log that
accumulates across pull requests, and the **current release**. Everything older
lives in [docs/changelog/](docs/changelog/).

A pull request does not bump `Version` and does not tag — it closes an issue and
adds a bullet below. A release is a separate, deliberate act:
`tools/cut-release.sh`, which stamps `style.css` **and** `readme.txt` together.

## [Unreleased]

### Fixed
- **White labels in a note's drawings can be read in the light theme.** In the royalty statement of the note on provenance at every layer, the word "verified" had the color of its badge. White text in a drawing now takes the color of the page ground, in every palette (`assets/css/components-17-dark-figures.css`). Test: `tests/svg-figure-dark-remap.php`.
- **A note's drawings print in their light colors** when the reader chose dark, like the rest of the page.

## [2026.12.8] - 2026-12-24 — A lighter theme: each thing is said once, and its pages print in light colors

### Fixed
- **Every page that the theme prints comes out in the theme's light palette.** A reader who chose dark and printed a page got some text in white or pale gray on white paper. The palette of the dark switch now applies on screen only, in `assets/css/critical.css`, and the copy of the light colors in `assets/css/print.css` is removed. Test: `tests/print-styles.php`.
- **Back between two filters on the music page keeps the page.** The browser reloaded it before, which stopped a playing preview. `assets/js/discography.js`. Test: `tests/js/discography.test.cjs`.
- **With the search window open over the shortcut sheet, each Escape closes one window and a `?` is typed in the search field.** Before, one Escape closed both and a `?` closed the sheet. The two windows use the state and the focus return of the browser's own `<dialog>`, and the scripts no longer keep a flag, a remembered element and a close listener for that. `assets/js/command-palette.js`, `assets/js/keyboard-nav.js`. Tests: `tests/js/native-dialog.test.cjs`, `tests/js/keyboard-composition.test.cjs`.
- **A month on the notes list opens without its fade for readers who ask for less motion.** The fade is declared only for the others. `assets/css/notes.css`. Test: `tests/motion-pairing.php`.
- **The brand check gives the AI the palette's color names.** The prompt of `ai-validate-brand-alignment` lists the colors that `theme.json` declares, where it listed the names of the token groups. `inc/abilities-ai-generation-validate-brand-alignment.php`. Test: `tests/abilities-registration.php`.
- **The `/notes` route asks that the queried entry is a page.** WordPress numbers pages, categories and authors separately, so a category can have the number of the Notes page. Such an address shows WordPress's own answer. `inc/page-notes-template.php`. Test: `tests/notes-redirect.php`.

### Changed
- **The theme requires WordPress 7.2.** `style.css`, `readme.txt`, `README.md` and `phpcs.xml.dist` say so. The theme's abilities leave an exception to WordPress, which answers with the code `ability_callback_exception`, and the theme no longer writes a log line of its own for it. `ai-validate-brand-alignment` answers with the token error when `theme.json` gives no palette. The feed's namespaces go through the `wp_feed_namespaces` filter alone. Tests: `tests/manifest-floor.php`, `tests/abilities-registration.php`, `tests/brand-check-no-palette.php`, `tests/feed-namespaces.php`.
- **`/.well-known/gpc.json` and `/.well-known/agents.json` answer through WordPress's rewrite rules, like the other five machine files.** What they say is unchanged. The first request after the update refreshes the rules once. `gpc.json` gets the same short edge lifetime as the others. On a site with plain permalinks both addresses lead to the home page, as the other five do. `?sn_machine=gpc` and `?sn_machine=agents` answer wherever the names of the other five do. `inc/machine-routes.php`. Tests: `tests/machine-routes.php`, `tests/gpc-json.php`, `tests/agents-manifest.php`.
- **`/notes` and `/index` are printed in one place.** Both routes print their page at `template_redirect` and exit. The second pair of hooks, on `template_include`, is removed because `template_redirect` always runs first. `inc/page-notes-template.php`, `inc/page-index-template.php`. Test: `tests/notes-feed-guard.php`.
- **`templates/single.html` alone places a note's closing part.** The Block Hooks rule that added the part to a `single` template without it is removed. Test: `tests/patterns-registry.php`.
- **`signal-noise/site-field` is the one Block Bindings source.** `signal-noise/post-field` is removed because nothing uses it. A template that still names it shows the paragraph's own text. `inc/block-bindings.php`. Tests: `tests/block-bindings.php`, `tests/block-bindings-templates.php`.
- **The contact script loads where an address is printed.** `[sn_email]` enqueues `assets/js/contact-aliases.js` where it renders and the note-reply block names it. The page check that also loaded it on `/contact` is removed. `inc/contact-email.php`. Tests: `tests/contact-email.php`, `tests/block-view-scripts.php`.
- **The beacon's settings hold the endpoint and the site token.** The entry's id is no longer printed there, because nothing reads it. `inc/beacon.php`. Test: `tests/beacon.php`.
- **The search window's recent notes are the start of the list of all notes.** One query per page instead of two. With the recent count at 0 the window lists none; before, it listed WordPress's posts per page. `inc/command-palette.php`. Test: `tests/command-palette.php`.
- **Six deferred scripts start directly, and copying uses the Clipboard API.** Without that API (a page over plain http) a copy button says that the copy failed. `assets/js/sn-copy.js` and six scripts. Tests: `tests/js/note-share.test.cjs`, `tests/js/contact-aliases.test.cjs`.
- **The header, menu and opening-screen styles have one copy.** They are in `critical.css`, which is printed inside each page that loads the shared styles. The same rules in `base.css`, `layout.css`, `responsive.css` and `resume.css` never decided anything and are removed. Test: `tests/critical-deferred-parity.php`.
- **The rule that turns CSS animations and transitions off for readers who ask for less motion is in `critical.css`.** That file is printed inside each page that loads the shared styles, so the rule also holds when a stylesheet does not load. Sixteen blocks in eleven stylesheets that set the same thing again are removed. Test: `tests/reduced-motion-important.php`.
- **Each hint label's box is declared once.** The footer icons, Notas on Spanish pages and the unavailable ES switch show their label on keyboard focus and on hover, as before. `assets/css/layout.css`, `assets/css/components-18-chrome-icons-lang.css`. Tests: `tests/house-detail.php`, `tests/lang-chrome.php`.
- **The discography and the theme toggle use the shared language helpers.** `sn_disco_is_es()`, `sn_disco_t()` and `sn_dark_mode_t()` are removed; their callers use `sn_theme_is_spanish()` and `sn_theme_t()`. `inc/discography-render.php`, `inc/dark-mode.php`. Test: `tests/lang-toggle.php`.
- **The provenance badge's filter and its eyebrow check are each written once.** `inc/provenance-title-badge.php`. Test: `tests/provenance-brow-badge.php`.
- **The stylesheets of five pages come from one list.** `/now`, `/about/uses`, `/accessibility`, `/workflow` and `/resume` load the same files as before. `inc/cms-page-styles.php`. Test: `tests/cms-page-styles.php`.
- **A page prints its opening styles without the notes of their file.** `critical.css` goes through the same function as the combined stylesheet, so a page that has them is about 22 KB smaller (9 KB with gzip). `inc/assets-frontend.php`. Test: `tests/head-sweep.php`.
- **Notes in the code say what the code does now.** `functions.php` opens with a short header instead of a list of its modules, release-by-release history is cut from six large files, and notes that named routes, files or callers of an older version are corrected. `README.md` gives the current number of blocks and the widths at which the theme switch moves.

### Removed
- **The "No releases with that credit." line on the music page.** Each filter button names a credit that at least one release has, so nothing showed it. `assets/js/discography.js`, `inc/discography-render.php`. Test: `tests/js/discography.test.cjs`.
- **The `[sn_build]` shortcode.** No public page uses it. The colophon page prints its facts with the plugin's own shortcode.
- **The updater's step that set a `.git` folder aside.** A release archive has none. A `.git` folder inside the installed theme folder no longer survives an update from wp-admin. `inc/wp-update-git-preservation.php` and its check on every admin page are removed.
- **The search for a saved copy of the notes template on every admin page.** WordPress does not use that template while Notes is the Posts page, and opening the dashboard no longer deletes a copy saved in the Site Editor. `inc/page-notes-template.php`.
- **About 150 checks for functions and classes that are always there.** WordPress 7.2 and `functions.php` load them on every request, so a missing file now stops with an error instead of leaving something out. A check stays where a test suite runs the code without the function, and for functions of the plugins. `inc/`, `blocks/pillar-essays/render.php`.
- **Styles that nothing uses or that never win.** Two old card designs that no page of the site uses, the credibility strip, the old note meta row, two animations, and rules that a later or stronger one always overruled. Pages look the same. `assets/css/`.

