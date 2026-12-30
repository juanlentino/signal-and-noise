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
- **The tags of the notes have their Spanish pages.** `/notas/etiquetas/` lists them by group, and `/notas/etiqueta/<tag>/` lists the notes of one tag. The tags on a Spanish note and on the rows of `/notas/` lead there, and `/notas/` links to all the tags and, when it is published, to the page for a first visit.
- **A page that AI translated says so under its title.** The line links to the English original. While the page waits to be marked as read, its JSON copy says `noindex`, as the page does. The privacy page adds that the English text is the one that counts.
- **A pillar essay can keep its place in the series in Spanish.** When it has a Spanish page, that page has its number, the series, its sections and the next essay, and each link leads to the Spanish essay when that is published. The paper behind it stays in English, at the same address.
- **The stats page has a Spanish template,** for `/estadisticas/`.
- **`llms.txt` names the Spanish home and notes** when they are published, and the research hub once it has a Spanish page marked as read. The file stays in English.

### Changed
- **The footer leads to the Spanish pages.** Now, Accessibility, Colophon, Stats and Privacy open their Spanish page when it is published, and the feed link opens the feed of the Spanish notes.
- **The RSS link on `/notas/` leads to the feed of the Spanish notes.**
- **A summary on `/notas/` opens on hover and on keyboard focus,** as on `/notes/`.
- **ES draws no box on a page that is only in English.** It stays muted, takes no keyboard focus, and its name says it to a screen reader. With forced colors it has the color of a disabled control.
- **The name of the site in the header is said to a screen reader as it is written,** also with an ampersand.
- **Spanish pages have the stylesheet of their English page.** This covers Now, Uses, Accessibility and Workflow.
- **`/index/` lists the English pages** and leaves out the Spanish ones that AI translated or code prints.
- **The Pillar Essays block and the search panel open the Spanish page of an essay** when that is published.
- **The words you search for, and a tag's name, stand between « and » on a Spanish page.**

## [2026.12.17] - 2026-12-30 — The notes in Spanish have their list and their pages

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

