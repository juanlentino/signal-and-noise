# Changelog

All notable changes to the Signal & Noise theme are documented here.

This file holds two things only: **`## [Unreleased]`**, the working log that
accumulates across pull requests, and the **current release**. Everything older
lives in [docs/changelog/](docs/changelog/).

A pull request does not bump `Version` and does not tag — it closes an issue and
adds a bullet below. A release is a separate, deliberate act:
`tools/cut-release.sh`, which stamps `style.css` **and** `readme.txt` together.

## [Unreleased]

## [2026.12.3] - 2026-12-16 — The feed declares its namespaces through core

### Changed
- **The AI review job runs claude-code-action 1.0.294 with `--permission-mode default`.** The action was pinned at 1.0.269. From 1.0.273 its sessions start in auto mode, where tool calls no allow rule covers go to a safety review and a `prompt` run may edit workspace files; the flag keeps the earlier mode, so the review job behaves as before. CI only: nothing shipped changes.
- **The feed's extra namespaces go through core's `wp_feed_namespaces` filter.** WordPress 7.2 added the filter ([inc/feed-enrichment.php](inc/feed-enrichment.php)), which keys namespaces by prefix so none can be declared twice. The `media:` and `sn:` declarations move to it for the posts and comments RSS feeds, the two that carried them; on a core without the filter (the theme supports 7.0) the `rss2_ns` action prints them as before. A feed reader gets the same namespace set: [tests/feed-namespaces.php](tests/feed-namespaces.php) parses the root element down both paths for all five feed types, on core 7.2.0's own `wp_get_feed_namespaces()`. Atom and RDF are untouched. The only byte difference is whitespace between attributes inside the `<rss>` tag.

