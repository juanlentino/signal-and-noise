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
- **Tested up to WordPress 7.2.** `style.css` and `readme.txt` say `Tested up to: 7.2`, and the README says the site runs 7.2 in production (it has since 2026-12-08). `theme.json`, `styles/high-contrast.json` and the ten `styles/blocks/*.json` partials pin `https://schemas.wp.org/wp/7.2/theme.json`. Validated against both schemas: the switch adds no new error. Nothing a visitor sees changes.
- **The core mirrors and fixtures the tests measure against are 7.2.0's.** `tools/fetch-wp-test-core.sh` defaults to `WP_REF=7.2.0`. `tests/fixtures/core-theme-json-7.2.json` and `tests/fixtures/core-block-supports-typography-7.2.php` replace their 7.1 copies, each byte-for-byte core's file. `tests/theme-json-default-presets.php` mirrors 7.2's `PRESETS_METADATA`, which adds the text-shadow family (`typography.textShadowPresets`, guarded by `defaultTextShadowPresets`), with new checks that core ships `light` and `strong` and that a colliding theme slug is reported. `tests/block-styles.php` mirrors 7.2's `process_blocks_custom_css` (the new `! is_string( $css )` guard) and the new `label` element. Core 7.2's directives processor calls PHP 8.4's `array_find()`, so `tests/lib/wp-html-api.php` carries core's polyfill for it, guarded like `array_first()`/`array_last()`; CI's PHP 8.3 jobs lack the native function. `wpautop()`, `wp_site_icon()` and the wp-i18n inline script behind `SN_COPY_I18N_CSP_SHA256` are unchanged in 7.2.0, so the pinned CSP hash and the Cloudflare rule stay as they are.
- **Owner decision, not changed here: core 7.2 turns on text shadows.** Core's `theme.json` now sets `typography.textShadow: true` and `defaultTextShadowPresets: true` and ships two presets, Light and Strong, so the editor offers a text-shadow control on blocks that support it. The theme leaves core's box-shadow defaults on too, so this follows the same policy. To hide the control, set `settings.typography.textShadow` and `defaultTextShadowPresets` to `false` in `theme.json`.

## [2026.12.1] - 2026-12-02 — A new inline script cannot ship unnoticed, and a cut that changes a pinned CSP hash must name it

### Added
- **A new inline script cannot ship unnoticed.** The strict Content-Security-Policy is a Cloudflare rule that allows inline scripts by hash only, and until now only the two scripts the theme already answers for were pinned. `tests/csp-inline-inventory.php` (new) reads every PHP and HTML file the theme ships and fails on an inline-script call (`wp_add_inline_script`, `wp_print_inline_script_tag`, `wp_get_inline_script_tag`, `wp_localize_script`), a literal inline `<script>` or an inline event handler that is not on its list of three: `#sn-theme-init` and the beacon and command palette JSON islands, which run nothing. Nothing a visitor sees changes.
- **`tools/cut-release.sh` refuses a release that changes a pinned CSP hash unless the release notes name the new hash.** It compares the hashes in `inc/dark-mode.php` and `inc/sn-copy.php` with the last tag. A new one must appear in a bullet under Unreleased, and the cut (and its dry run) then prints it with the instruction to add it to the Cloudflare rule's `script-src` before the release is installed. Test: `tests/cut-release-csp-hash.php` (new). `docs/CSP.md` says so under "When a hash changes".

