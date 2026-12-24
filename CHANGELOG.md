# Changelog

All notable changes to the Signal & Noise theme are documented here.

This file holds two things only: **`## [Unreleased]`**, the working log that
accumulates across pull requests, and the **current release**. Everything older
lives in [docs/changelog/](docs/changelog/).

A pull request does not bump `Version` and does not tag — it closes an issue and
adds a bullet below. A release is a separate, deliberate act:
`tools/cut-release.sh`, which stamps `style.css` **and** `readme.txt` together.

## [Unreleased]

## [2026.12.10] - 2026-12-24 — Pages are lighter, and drawings can be read in high contrast mode

### Changed
- **Pages no longer carry developer notes.** WordPress prints the HTML comments of a template file into the page, and the file of a small block sheet as it is. The notes on the templates live in `docs/TEMPLATES.md`, and the theme's block sheets are shortened once core has inlined them (`inc/block-styles-enqueue.php`). A page is about 8 KB shorter, about 11% less to download. Test: `tests/templates-print-no-notes.php` (new).

### Fixed
- **The drawings in notes and in the provenance essays can be read in high contrast mode, whichever theme the reader chose here.** Inside a drawing the palette takes the system's colors (`assets/css/components-17-dark-figures.css`). Test: `tests/svg-figure-dark-remap.php`.

### Removed
- A style for an empty reading time, which core never prints, and a parameter that no caller of `sn_post_pillar_html()` passed.

