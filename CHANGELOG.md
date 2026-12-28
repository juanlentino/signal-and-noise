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
- **The `/provenance/` page keeps its text on the screen with large text.** On a phone with text at twice its normal size, the page title, the pull quote, the numbered steps and the essay cards ran past the edge. In the cards the text now stands below the number, also in the short list of essays on `/notes/`, and a word wider than its line breaks in the titles, the pull quote and the steps. At the normal size, the pages look the same.
- **The name in the header stays on the screen at 320 px with large text.** The space beside it gets smaller first. At the normal size, the header is the same.
- **Printing `/notes/` right after it opens prints the notes.** While the entrance effect ran, the notes were missing on paper.
- **The list on a printed `/notes/` can be read on every sheet.** From the second sheet on, the short texts that open under a title printed over the rows below, and the header and the footer covered the first and last rows. On paper the short texts and the footer are left out, and the header prints once, at the top. A note's row stays whole on one sheet.

## [2026.12.13] - 2026-12-28 — Essays stay on the screen with large text, and an open search panel does not print

### Changed
- **The test setup gets its WordPress files with two git requests** instead of twenty single downloads from a server that sometimes refuses one. The files are the same.
- **American English in what the theme tells a model or an agent**: the descriptions and the summary of the design system, and the agents file. The names of the response headers are the same.

### Fixed
- **The essays under `/provenance/` keep their figures and text on the screen with large text.** With the browser's text at twice its normal size, some figures went past the right edge of a 1200 to 1366 px wide screen, and long words and the verify link at the end of an essay went past the edge of a phone. At the normal size, the pages look the same.
- **Printing with the search panel open prints the page**, on `/notes/` and on the page for an address that does not exist. The panel printed in its place, in pale gray.

