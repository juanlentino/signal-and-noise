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
- **The security check requires a finished scan of every push.** The `security` job reads the scan's results and passes only when they come from a finished scan (`.github/scripts/scan-finished.sh`). CI only: nothing that ships changes. Test: `tests/ci-scan-finished.php` (new).
- **The CI comments and lane names call PHP 8.6 a stable release.** The 8.6 lane reads "newest stable, non-blocking" and the 8.5 lane "readiness". What each lane runs is unchanged.

## [2026.12.6] - 2026-12-21 — The README and humans.txt say what the theme is

### Fixed
- **CI installs its dev tools again.** `composer install` had started failing in the PHPStan and coding-standards jobs on every pull request. The Composer platform pin in `composer.json` was raised so the dev tools install again. Dev tooling only: nothing the theme ships changes.

### Documentation
- **Internal operations notes are no longer part of the public repository.** Comments and links that pointed at them were updated. Nothing a visitor sees changes.
- **The README says how the theme builds on core.** A new "Built on core" section lists the core pieces the theme is assembled from (`theme.json`, block templates and patterns, PHP-only blocks, Block Bindings, Block Hooks, the Time to Read block, the HTML API, Speculation Rules, feed namespaces, the Abilities API), what it adds where core has nothing, and the four core behaviors it turns off, each with the file to open. README only: nothing a visitor sees changes.
- **The README and two archived changelog entries describe the theme in general terms.** The README's Stack and Install sections give the minimum requirements (WordPress 7.0+, PHP 8.3+), the tested-up-to version and how the theme is distributed. The archived 2026.12.4 and 2026.12.3 entries say what each release changed. Documentation only.

### Changed
- **`/humans.txt`: the theme's own lines list the standards and name the theme.** Its Standards line lists HTML5, CSS3 and WordPress Full Site Editing, its THEME section names the theme, and without the companion plugin its Hosting line reads "a managed server, with Cloudflare for the CDN and DNS." With the plugin, the stack lines stay the colophon's own. Test: `tests/humans-txt.php`.

