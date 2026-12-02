# Changelog

All notable changes to the Signal & Noise theme are documented here.

This file holds two things only: **`## [Unreleased]`**, the working log that
accumulates across pull requests, and the **current release**. Everything older
lives in [docs/changelog/](docs/changelog/).

A pull request does not bump `Version` and does not tag — it closes an issue and
adds a bullet below. A release is a separate, deliberate act:
`tools/cut-release.sh`, which stamps `style.css` **and** `readme.txt` together.

## [Unreleased]

## [2026.12.1] - 2026-12-02 — A new inline script cannot ship unnoticed, and a cut that changes a pinned CSP hash must name it

### Added
- **A new inline script cannot ship unnoticed.** The strict Content-Security-Policy is a Cloudflare rule that allows inline scripts by hash only, and until now only the two scripts the theme already answers for were pinned. `tests/csp-inline-inventory.php` (new) reads every PHP and HTML file the theme ships and fails on an inline-script call (`wp_add_inline_script`, `wp_print_inline_script_tag`, `wp_get_inline_script_tag`, `wp_localize_script`), a literal inline `<script>` or an inline event handler that is not on its list of three: `#sn-theme-init` and the beacon and command palette JSON islands, which run nothing. Nothing a visitor sees changes.
- **`tools/cut-release.sh` refuses a release that changes a pinned CSP hash unless the release notes name the new hash.** It compares the hashes in `inc/dark-mode.php` and `inc/sn-copy.php` with the last tag. A new one must appear in a bullet under Unreleased, and the cut (and its dry run) then prints it with the instruction to add it to the Cloudflare rule's `script-src` before the release is installed. Test: `tests/cut-release-csp-hash.php` (new). `docs/CSP.md` says so under "When a hash changes".

