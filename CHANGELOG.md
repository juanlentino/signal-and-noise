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
- **The AI review job runs claude-code-action 1.0.294 with `--permission-mode default`.** The action was pinned at 1.0.269. From 1.0.273 its sessions start in auto mode, where tool calls no allow rule covers go to a safety review and a `prompt` run may edit workspace files; the flag keeps the earlier mode, so the review job behaves as before. CI only: nothing shipped changes.
- **The feed's extra namespaces go through core's `wp_feed_namespaces` filter.** WordPress 7.2 added the filter ([inc/feed-enrichment.php](inc/feed-enrichment.php)), which keys namespaces by prefix so none can be declared twice. The `media:` and `sn:` declarations move to it for the posts and comments RSS feeds, the two that carried them; on a core without the filter (the theme supports 7.0) the `rss2_ns` action prints them as before. A feed reader gets the same namespace set: [tests/feed-namespaces.php](tests/feed-namespaces.php) parses the root element down both paths for all five feed types, on core 7.2.0's own `wp_get_feed_namespaces()`. Atom and RDF are untouched. The only byte difference is whitespace between attributes inside the `<rss>` tag.

## [2026.12.2] - 2026-12-08 — Tested up to WordPress 7.2

### Changed
- **Tested up to WordPress 7.2.** `style.css` and `readme.txt` say `Tested up to: 7.2`, and the README says the site runs 7.2 in production (it has since 2026-12-08). `theme.json`, `styles/high-contrast.json` and the ten `styles/blocks/*.json` partials pin `https://schemas.wp.org/wp/7.2/theme.json`. Validated against both schemas: the switch adds no new error. Nothing a visitor sees changes.
- **The core mirrors and fixtures the tests measure against are 7.2.0's.** `tools/fetch-wp-test-core.sh` defaults to `WP_REF=7.2.0`. `tests/fixtures/core-theme-json-7.2.json` and `tests/fixtures/core-block-supports-typography-7.2.php` replace their 7.1 copies, each byte-for-byte core's file. `tests/theme-json-default-presets.php` mirrors 7.2's `PRESETS_METADATA`, which adds the text-shadow family (`typography.textShadowPresets`, guarded by `defaultTextShadowPresets`), with new checks that core ships `light` and `strong` and that a colliding theme slug is reported. `tests/block-styles.php` mirrors 7.2's `process_blocks_custom_css` (the new `! is_string( $css )` guard) and the new `label` element. Core 7.2's directives processor calls PHP 8.4's `array_find()`, so `tests/lib/wp-html-api.php` carries core's polyfill for it, guarded like `array_first()`/`array_last()`; CI's PHP 8.3 jobs lack the native function. `wpautop()`, `wp_site_icon()` and the wp-i18n inline script behind `SN_COPY_I18N_CSP_SHA256` are unchanged in 7.2.0, so the pinned CSP hash and the Cloudflare rule stay as they are.
- **Owner decision, not changed here: core 7.2 turns on text shadows.** Core's `theme.json` now sets `typography.textShadow: true` and `defaultTextShadowPresets: true` and ships two presets, Light and Strong, so the editor offers a text-shadow control on blocks that support it. The theme leaves core's box-shadow defaults on too, so this follows the same policy. To hide the control, set `settings.typography.textShadow` and `defaultTextShadowPresets` to `false` in `theme.json`.

