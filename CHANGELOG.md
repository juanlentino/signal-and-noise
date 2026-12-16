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

- **The skip link reads in Spanish on Spanish pages.** Every page starts with a skip link for keyboard and screen reader users. On Spanish pages, marked `es-AR`, it still read "Skip to content", so a screen reader spoke English words in a Spanish voice. It now reads "Saltar al contenido" there. WordPress still prints the link; the theme answers core's translation filter for that one string ([inc/lang-skip-link.php](inc/lang-skip-link.php)). English pages are unchanged. Test: `tests/lang-skip-link.php` (new).

## [2026.12.4] - 2026-12-16 — The plugin's speculative-loading switch takes effect

### Fixed
- **The plugin's speculative-loading switch takes effect on the front end.** The theme's `wp_speculation_rules_configuration` filter ([inc/speculation.php](inc/speculation.php)) set prerender/moderate after the plugin's own callback, so turning the switch off changed nothing. The theme's filter is the fallback only: while the plugin's `sn_speculation_configuration` is on the filter the theme returns what it was given; without the plugin it sets prerender/moderate as before. Nothing changes while the switch is on: the block core prints is the same bytes, hash `sha256-csicUMc8FZIY/sWD/ykN5CPVG1RKeNt0Z9wMltjrt4I=`, the one the Cloudflare policy pins and the live `/notes/` block carried on 2026-12-16 ([tests/speculation-defers-to-plugin.php](tests/speculation-defers-to-plugin.php) pins all three states on core 7.2.0's own printer). **Before turning the switch off, add `'sha256-e19PR7/oWVDBa6TdvBeUye2bV1TNHhkHNxaJFzsjSPo='` to `script-src` in the Cloudflare rule** ([docs/CSP.md](docs/CSP.md)): off prints core's prefetch/conservative block, a different hash, and without it Chromium may refuse the block, so speculative loading does nothing while pages still work. If the switch is already off when this is installed, the block changes at install: add the hash first.

