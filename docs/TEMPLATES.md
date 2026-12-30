# Notes on the templates

WordPress prints every HTML comment of a template file into the page, so the
files in `templates/` and `parts/` hold blocks only. What an edit has to know
is here. `tests/templates-print-no-notes.php` keeps it that way.

## parts/header.html

- The theme toggle is the third child of a space-between group. It does not
  land in the middle of the gap because `.sn-site-title` has
  `margin-right: auto` (`components-18-chrome-icons-lang.css`), which keeps the
  name on the left and lets the toggle and the menu button sit on the right.
- This toggle shows at 781px and below, the one in the footer above that: on a
  phone the footer is not fixed, so its toggle is below the fold.
- The EN | ES switch (`inc/lang-toggle.php`) is the one language control on the
  site. It leads to the translation of the page, or to `/inicio/`.

## parts/footer.html

- The bar is the site's strip of preferences. The theme toggle sits beside
  `.sn-cmdk-trigger` and not in `.sn-footer__meta-nav`: both are buttons, and
  that nav holds links.
- The social links carry a color slug and no `iconColorValue`. The block prints
  that value as an inline style, which does not follow the dark palette. A rule
  in `components-18-chrome-icons-lang.css` covers a value the editor writes back.
- The feed link is path-relative. `inc/frontend-filters.php` turns it into a
  full address before core would put `https://` in front of it.
- The command palette's button has no `aria-controls`: its dialog is built when
  it opens, so there is nothing to point at yet.
- The five icon links are the block in `blocks/meta-nav/render.php`.

## parts/post-closing.html

- No tags here: they stand above the title (`parts/post-frontmatter.html`).

## templates/404.html

- `templates/404-es.html` is this page in Spanish: the same blocks and classes, which
  `tests/spanish-pages.php` compares. Change one, change the other.
- `inc/404-recovery.php` picks the Spanish one for an address under a Spanish
  page.
- The digits are decoration (`aria-hidden`, a paragraph), and "Signal Lost" is
  the `h1`. They are a `wp:html` block because the paragraph block drops
  `aria-hidden` when the template is opened and repaired in the Site Editor.

## templates/front-page.html

- The hero is the content of the Page under Settings > Reading > Homepage.
  `inc/front-page-fallback.php` prints `patterns/home-hero.php` while that Page
  is empty.

## templates/home.html and templates/page-notes.html

- `home.html` has its `h1` typed in: `wp:post-title` would print the title of
  the first note there. `page-notes.html` can use `wp:post-title`.
- `home.html` has one essay card, which leads to `/provenance/`.
- In `page-notes.html` the two essay cards lead to the essays on this site, not
  to SSRN. Their reading times come from `[sn_reading_time slug="..."]`, so
  they are the same figure everywhere.

## templates/single.html

- The reading path (`[sn_reading_path]`, from the plugin) stands above Related:
  where a reader is in an argument comes before what else is near it. It prints
  nothing for a note that is on no path, and nothing without the plugin.
- Related (`inc/related-notes.php`) and Cited by (`inc/cited-by.php`) are blocks
  (`inc/blocks-php-only.php`) and print nothing when they are empty.

## templates/page-estadisticas.html

`page-stats.html` in Spanish: the same blocks, classes and styles, which
`tests/pages-es-chrome.php` compares. Change one, change the other. The other
Spanish Pages use the template of their English Page.

## templates/single-sn_note_es.html

The page of a Spanish note (post type `sn_note_es`, from the plugin). It has the
header, title, text and closing of `single.html`, with its labels in Spanish.

- `signal-noise/note-translated` (`inc/notes-es-note.php`) prints the line under
  the title that links to the English original.
- `signal-noise/note-es-tags` (`inc/notes-es-tags.php`) prints the tags of the
  English note, each linked to `/notas/etiqueta/<tag>/`.
- It has no provenance, cite, share, reply, Related or Cited by blocks: they
  describe the English note, which is the signed one.
- `/notas/` has no template: `inc/page-notes-render.php` prints it, like
  `/notes/`.
