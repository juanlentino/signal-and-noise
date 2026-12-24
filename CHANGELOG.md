# Changelog

All notable changes to the Signal & Noise theme are documented here.

This file holds two things only: **`## [Unreleased]`**, the working log that
accumulates across pull requests, and the **current release**. Everything older
lives in [docs/changelog/](docs/changelog/).

A pull request does not bump `Version` and does not tag — it closes an issue and
adds a bullet below. A release is a separate, deliberate act:
`tools/cut-release.sh`, which stamps `style.css` **and** `readme.txt` together.

## [Unreleased]

## [2026.12.9] - 2026-12-24 — Labels in a note's drawings can be read in the light theme

### Fixed
- **White labels in a note's drawings can be read in the light theme.** In the royalty statement of the note on provenance at every layer, the word "verified" had the color of its badge. White text in a drawing now takes the color of the page ground, in every palette (`assets/css/components-17-dark-figures.css`). Test: `tests/svg-figure-dark-remap.php`.
- **A note's drawings print in their light colors** when the reader chose dark, like the rest of the page.

