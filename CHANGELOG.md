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
- **CI installs its dev tools again.** `roave/security-advisories` refuses PHP below 8.3.38 as of 2026-12-21, so `composer install` failed in the PHPStan and coding-standards jobs on every pull request. The Composer platform pin in `composer.json` moves from 8.3.37 to 8.3.38, as the plugin's did. Dev tooling only: nothing the theme ships changes.

### Documentation
- **The README says how the theme builds on core.** A new "Built on core" section lists the core pieces the theme is assembled from (`theme.json`, block templates and patterns, PHP-only blocks, Block Bindings, Block Hooks, the Time to Read block, the HTML API, Speculation Rules, feed namespaces, the Abilities API), what it adds where core has nothing, and the four core behaviors it turns off, each with the file to open. README only: nothing a visitor sees changes.

## [2026.12.5] - 2026-12-17 — The skip link reads in Spanish on Spanish pages

### Fixed
- **The skip link reads in Spanish on Spanish pages.** Every page starts with a skip link for keyboard and screen reader users. On Spanish pages, marked `es-AR`, it still read "Skip to content", so a screen reader spoke English words in a Spanish voice. It now reads "Saltar al contenido" there. WordPress still prints the link; the theme answers core's translation filter for that one string ([inc/lang-skip-link.php](inc/lang-skip-link.php)). English pages are unchanged. Test: `tests/lang-skip-link.php` (new).

