# Changelog

All notable changes to the Signal & Noise theme are documented here.

This file holds two things only: **`## [Unreleased]`**, the working log that
accumulates across pull requests, and the **current release**. Everything older
lives in [docs/changelog/](docs/changelog/).

A pull request does not bump `Version` and does not tag — it closes an issue and
adds a bullet below. A release is a separate, deliberate act:
`tools/cut-release.sh`, which stamps `style.css` **and** `readme.txt` together.

## [Unreleased]

## [2026.12.13] - 2026-12-28 — Essays stay on the screen with large text, and an open search panel does not print

### Changed
- **The test setup gets its WordPress files with two git requests** instead of twenty single downloads from a server that sometimes refuses one. The files are the same.
- **American English in what the theme tells a model or an agent**: the descriptions and the summary of the design system, and the agents file. The names of the response headers are the same.

### Fixed
- **The essays under `/provenance/` keep their figures and text on the screen with large text.** With the browser's text at twice its normal size, some figures went past the right edge of a 1200 to 1366 px wide screen, and long words and the verify link at the end of an essay went past the edge of a phone. At the normal size, the pages look the same.
- **Printing with the search panel open prints the page**, on `/notes/` and on the page for an address that does not exist. The panel printed in its place, in pale gray.

