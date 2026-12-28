# Changelog

All notable changes to the Signal & Noise theme are documented here.

This file holds two things only: **`## [Unreleased]`**, the working log that
accumulates across pull requests, and the **current release**. Everything older
lives in [docs/changelog/](docs/changelog/).

A pull request does not bump `Version` and does not tag — it closes an issue and
adds a bullet below. A release is a separate, deliberate act:
`tools/cut-release.sh`, which stamps `style.css` **and** `readme.txt` together.

## [Unreleased]

### Added
- **The "not found" page is in Spanish under a Spanish address,** such as `/servicios/nada/` (`templates/404-es.html`), with the companion plugin version that has `/contacto/`. The English one has a line in Spanish that leads to `/inicio/`.
- **`/contacto/` shows the Spanish availability line** from the companion plugin's settings. Without one, it shows the English line marked as English.

### Changed
- **A Spanish page says "(en inglés)" with each link to a page only in English:** the menu's Notas, the newest note on `/inicio/`, the footer icons, the RSS link, and the notes and essays in the search window. In the menu, the words on the screen come with that plugin version, and on the RSS link only a screen reader says them. The mark on the screen has a style of its own, smaller than the link; between 782 and 1199 px it hangs under Notas, so the header keeps its height, and between 768 and 959 px under the footer icons, so the footer does too.
- **The credited roles on `/musica/` are in Spanish,** in the filters and on the cards.

## [2026.12.14] - 2026-12-28 — Large text stays on the screen on /provenance/ and in the header, and /notes/ prints cleanly

### Fixed
- **The `/provenance/` page keeps its text on the screen with large text.** On a phone with text at twice its normal size, the page title, the pull quote, the numbered steps and the essay cards ran past the edge. In the cards the text now stands below the number, also in the short list of essays on `/notes/`, and a word wider than its line breaks in the titles, the pull quote and the steps. At the normal size, the pages look the same.
- **The name in the header stays on the screen at 320 px with large text.** The space beside it gets smaller first. At the normal size, the header is the same.
- **Printing `/notes/` right after it opens prints the notes.** While the entrance effect ran, the notes were missing on paper.
- **The list on a printed `/notes/` can be read on every sheet.** From the second sheet on, the short texts that open under a title printed over the rows below, and the header and the footer covered the first and last rows. On paper the short texts and the footer are left out, and the header prints once, at the top. A note's row stays whole on one sheet.

