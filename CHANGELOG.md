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
- **The plugin's speculative-loading switch takes effect on the front end.** The theme's `wp_speculation_rules_configuration` filter ([inc/speculation.php](inc/speculation.php)) set prerender/moderate after the plugin's own callback, so turning the switch off changed nothing. The theme's filter is the fallback only: while the plugin's `sn_speculation_configuration` is on the filter the theme returns what it was given; without the plugin it sets prerender/moderate as before. Nothing changes while the switch is on: the block core prints is the same bytes, hash `sha256-csicUMc8FZIY/sWD/ykN5CPVG1RKeNt0Z9wMltjrt4I=`, the one the Cloudflare policy pins and the live `/notes/` block carried on 2026-12-16 ([tests/speculation-defers-to-plugin.php](tests/speculation-defers-to-plugin.php) pins all three states on core 7.2.0's own printer). **Before turning the switch off, add `'sha256-e19PR7/oWVDBa6TdvBeUye2bV1TNHhkHNxaJFzsjSPo='` to `script-src` in the Cloudflare rule** ([docs/CSP.md](docs/CSP.md)): off prints core's prefetch/conservative block, a different hash, and without it Chromium may refuse the block, so speculative loading does nothing while pages still work. If the switch is already off when this is installed, the block changes at install: add the hash first.

## [2026.12.3] - 2026-12-16 — The feed declares its namespaces through core

### Changed
- **The AI review job runs claude-code-action 1.0.294 with `--permission-mode default`.** The action was pinned at 1.0.269. From 1.0.273 its sessions start in auto mode, where tool calls no allow rule covers go to a safety review and a `prompt` run may edit workspace files; the flag keeps the earlier mode, so the review job behaves as before. CI only: nothing shipped changes.
- **The feed's extra namespaces go through core's `wp_feed_namespaces` filter.** WordPress 7.2 added the filter ([inc/feed-enrichment.php](inc/feed-enrichment.php)), which keys namespaces by prefix so none can be declared twice. The `media:` and `sn:` declarations move to it for the posts and comments RSS feeds, the two that carried them; on a core without the filter (the theme supports 7.0) the `rss2_ns` action prints them as before. A feed reader gets the same namespace set: [tests/feed-namespaces.php](tests/feed-namespaces.php) parses the root element down both paths for all five feed types, on core 7.2.0's own `wp_get_feed_namespaces()`. Atom and RDF are untouched. The only byte difference is whitespace between attributes inside the `<rss>` tag.

