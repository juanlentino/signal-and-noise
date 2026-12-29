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
- **The Spanish pages no longer show "(en inglés)".** It is gone from the menu, buttons, links, the newest note on `/inicio/`, the search panel and the footer, and so are the hints that said it on Notas and the footer icons. A link to a page only in English keeps `hreflang="en"`, and its name still says so to a screen reader.

## [2026.12.15] - 2026-12-28 — Spanish pages stay in Spanish, and a link to an English page says so

### Added
- **The "not found" page is in Spanish under a Spanish address,** such as `/servicios/nada/` (`templates/404-es.html`), with the companion plugin version that has `/contacto/`. The English one has a line in Spanish that leads to `/inicio/`.
- **`/contacto/` shows the Spanish availability line** from the companion plugin's settings. Without one, it shows the English line marked as English.

### Changed
- **A Spanish page says "(en inglés)" with each link to a page only in English:** the menu's Notas, the newest note on `/inicio/`, the footer icons, the RSS link, and the notes and essays in the search window. In the menu, the words on the screen come with that plugin version, and on the RSS link only a screen reader says them. The mark on the screen has a style of its own, smaller than the link; between 782 and 1199 px it hangs under Notas, so the header keeps its height, and between 768 and 959 px under the footer icons, so the footer does too.
- **The credited roles on `/musica/` are in Spanish,** in the filters and on the cards.

