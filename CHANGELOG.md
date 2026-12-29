# Changelog

All notable changes to the Signal & Noise theme are documented here.

This file holds two things only: **`## [Unreleased]`**, the working log that
accumulates across pull requests, and the **current release**. Everything older
lives in [docs/changelog/](docs/changelog/).

A pull request does not bump `Version` and does not tag — it closes an issue and
adds a bullet below. A release is a separate, deliberate act:
`tools/cut-release.sh`, which stamps `style.css` **and** `readme.txt` together.

## [Unreleased]

## [2026.12.16] - 2026-12-29 — The Spanish pages no longer show "(en inglés)"

### Changed
- **The Spanish pages no longer show "(en inglés)".** It is gone from the menu, buttons, links, the newest note on `/inicio/`, the search panel and the footer, and so are the hints that said it on Notas and the footer icons. A link to a page only in English keeps `hreflang="en"`, and its name still says so to a screen reader.

