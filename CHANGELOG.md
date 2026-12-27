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
- **The colors of the share images have names in `theme.json`** (`share-image`: ground, title, quiet text, accent). The images look the same today. After a redesign, an image shows the new colors once it is drawn again.
- **The guide for a new design covers more of the plugin's pages.** `docs/REDESIGN.md` says what `/verify/`, the Colophon, the resume pages and the share images take from the design files, and what stays apart. The four font files that the pages load (one of Bebas Neue, three of DM Mono) can leave with a redesign once the plugin released together with this theme is installed: its page `/verify/` loads the files that the look names.

### Fixed
- **Small text and links are easier to read:** links in gray boxes, the notes list under the pointer, the labels of the royalty statement drawing, the shortcut on the search button, the resume download button and the prompt of the 404 search field.
- **The link in a correction is underlined,** so it differs from the text around it by more than its color.
- **The lines under the search fields are easier to see,** on the 404 page and on `/notes/`, and in the dark theme in the search panel too.
- **High contrast mode shows more.** The theme button and the language switch show keyboard focus and what is selected. Selected text in drawings stays readable in every mode.
- **The effect between two pages is no longer skipped when the stylesheet arrives late.** The rule that switches it on is now inside the page itself. Readers who ask for less motion still get no effect.

## [2026.12.11] - 2026-12-27 — The design lives in the design files, and keyboard focus stays clear of the footer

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

