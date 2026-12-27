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
- **A guide for a new design.** `docs/REDESIGN.md` says which files hold the design, how to choose the colors, the limits, how to check a new look, and which pages are edited in WordPress.
- **Checks for the design files.** The tests refuse a typed font, color, capital, line, corner, weight, shadow or transition time in the theme's stylesheets, with a short list of exceptions and their reasons. Contrast is tested as a rule for every look, light and dark. Today's values stand in `tests/look-of-today.php`.
- **A text size named Reading text** (0.9rem) in the editor's list of sizes.

### Changed
- **The design lives in the design files.** Fonts, title sizes, the scale of small text, line heights, letter spacing, capitals, weights, lines, corners, shadows, motion, focus ring, grain, spacing, the room for the header and the footer, and the dark colors have names in `theme.json`, each with the value it had. The stylesheets, templates and patterns read them there. At rest the pages look as before.
- **What you reach with the Tab key stops above the fixed footer.** On screens from 481px the page keeps the room of the footer free under the link or button that has the focus. Page Down and the space bar move a shorter way there for the same reason.
- **Small text has a floor of 11px in more places** for readers whose browser is set to a small text size.
- **Labels are written in normal case in the page,** such as "Copy link" and "05 min", and the stylesheet raises them. The HTML holds the normal words, so a translation tool reads those.
- **In the dark theme the colors of the search palette, the keyboard panel, the skip link and the visits waveform are mixed from the page's own colors.** A browser that does not support the CSS function `color-mix()` shows a plain color of the palette there.
- **Cleaner tags in the head.** A look without a dark ground prints no empty `theme-color` tag, and the type of a font preload comes from the path of its address.

### Removed
- The scripts in `tools/` are no longer part of the installed theme.

## [2026.12.10] - 2026-12-24 — Pages are lighter, and drawings can be read in high contrast mode

### Changed
- **Pages no longer carry developer notes.** WordPress prints the HTML comments of a template file into the page, and the file of a small block sheet as it is. The notes on the templates live in `docs/TEMPLATES.md`, and the theme's block sheets are shortened once core has inlined them (`inc/block-styles-enqueue.php`). A page is about 8 KB shorter, about 11% less to download. Test: `tests/templates-print-no-notes.php` (new).

### Fixed
- **The drawings in notes and in the provenance essays can be read in high contrast mode, whichever theme the reader chose here.** Inside a drawing the palette takes the system's colors (`assets/css/components-17-dark-figures.css`). Test: `tests/svg-figure-dark-remap.php`.

### Removed
- A style for an empty reading time, which core never prints, and a parameter that no caller of `sn_post_pillar_html()` passed.

