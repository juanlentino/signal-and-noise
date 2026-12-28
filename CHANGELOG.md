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
- **The test setup gets its WordPress files with two git requests** instead of twenty single downloads from a server that sometimes refuses one. The files are the same.
- **American English in what the theme tells a model or an agent**: the descriptions and the summary of the design system, and the agents file. The names of the response headers are the same.

### Fixed
- **The essays under `/provenance/` keep their figures and text on the screen with large text.** With the browser's text at twice its normal size, some figures went past the right edge of a 1200 to 1366 px wide screen, and long words and the verify link at the end of an essay went past the edge of a phone. At the normal size, the pages look the same.
- **Printing with the search panel open prints the page**, on `/notes/` and on the page for an address that does not exist. The panel printed in its place, in pale gray.

## [2026.12.12] - 2026-12-27 — Small text is easier to read, and the page effect no longer waits for the stylesheet

### Changed
- **The colors of the share images have names in `theme.json`** (`share-image`: ground, title, quiet text, accent). The images look the same today. After a redesign, an image shows the new colors once it is drawn again.
- **The guide for a new design covers more of the plugin's pages.** `docs/REDESIGN.md` says what `/verify/`, the Colophon, the resume pages and the share images take from the design files, and what stays apart. The four font files that the pages load (one of Bebas Neue, three of DM Mono) can leave with a redesign once the plugin released together with this theme is installed: its page `/verify/` loads the files that the look names.

### Fixed
- **Small text and links are easier to read:** links in gray boxes, the notes list under the pointer, the labels of the royalty statement drawing, the shortcut on the search button, the resume download button and the prompt of the 404 search field.
- **The link in a correction is underlined,** so it differs from the text around it by more than its color.
- **The lines under the search fields are easier to see,** on the 404 page and on `/notes/`, and in the dark theme in the search panel too.
- **High contrast mode shows more.** The theme button and the language switch show keyboard focus and what is selected. Selected text in drawings stays readable in every mode.
- **The effect between two pages is no longer skipped when the stylesheet arrives late.** The rule that switches it on is now inside the page itself. Readers who ask for less motion still get no effect.

