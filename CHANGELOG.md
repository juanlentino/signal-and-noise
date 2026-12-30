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
- **The notes in Spanish have their list, at `/notas/`.** It is the `/notes/` page in Spanish, drawn by the same code: each note with its Spanish title, its summary always open, its months and tags in Spanish, and the reading time of the Spanish text. A note without a translation keeps its English title, marked as English, over its Spanish summary when it has one. The list appears when the companion plugin pairs a published `/notas/` page with `/notes/`.
- **The opening line of `/notas/` says what the one on `/notes/` says,** in the words a Spanish speaker would use.
- **The Spanish list has its own search.** `?buscar=` looks for the words in the titles and summaries, with or without accents, and needs no JavaScript.
- **A Spanish note has its own page.** It has the look of a note, with one line under the title that says AI translated it and links to the English original, the previous and next Spanish notes, and a way back to `/notas/`. The contents list and the copy-link buttons speak Spanish. The heading above the sources has no number, whatever its word, as in English.
- **A Spanish note names its Markdown address once it is marked as read.** Its page then links to `/notas/<slug>.md`, as an English note links to `/notes/<slug>.md`.

### Changed
- **Spanish pages lead to the Spanish note when there is one.** This covers the newest note on `/inicio/`, the search panel and the newest notes on the "not found" page. In the panel, a title that is still English is marked as English for a screen reader.
- **The Pillar Essays block speaks Spanish on a Spanish page.** The essays keep their English titles.
- **A comparison table without a caption is named in the page's language.** On a Spanish page a screen reader hears "Tabla comparativa".

## [2026.12.16] - 2026-12-29 — The Spanish pages no longer show "(en inglés)"

### Changed
- **The Spanish pages no longer show "(en inglés)".** It is gone from the menu, buttons, links, the newest note on `/inicio/`, the search panel and the footer, and so are the hints that said it on Notas and the footer icons. A link to a page only in English keeps `hreflang="en"`, and its name still says so to a screen reader.

