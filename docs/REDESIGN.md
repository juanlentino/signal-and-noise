# Change the design

Colors, fonts, sizes, corners, lines, capitals, spacing, shadows and motion are
values in design files: `theme.json`, the looks in `styles/` and the fonts in
`assets/fonts/`. The stylesheets read their names. A new look
changes no stylesheet, no script and no PHP of the site; at the end, two tests
and one document take over the new values. The arrangement of a page is in
`templates/`, `parts/` and `patterns/`.

A look is a file in `styles/`. It sets the values that differ from `theme.json`,
under the same names. A list (`palette`, `fontFamilies`, `fontSizes`,
`spacingSizes`) replaces the whole list of `theme.json`, so it holds every slug.
The slugs stay as they are: saved pages use them. The dark colors of a look are
in its own `settings.custom.color.dark`, beside the two shares of the quiet text.
One color there is enough: the others come from `theme.json`.

## What to change where

Names without a path are under `settings.custom` in `theme.json`. The presets are
in `settings.typography.fontSizes`.

| To change | Name | What it moves |
|---|---|---|
| Colors, light side | `settings.color.palette` | `void` page, `asphalt` gray box, `concrete` lines, `rust` quiet text, `bone` text, `blood` accent for links and focus, `signal` small marks |
| Colors, dark side | `color.dark` | the same seven, in the dark |
| Accent as a fill | `color.accent-fill`, `color.accent-fill-text` | hovered buttons, the selected row, play buttons, and the text on them. On a panel also the text cursor, the checkbox and its focus ring |
| Panels | `color.panel`, `color.panel-text`, `color.panel-edge`, `color.panel-quiet-plain` | the command palette, the keyboard help and the skip link on the light side: ground, text, edge, and the quiet text in a browser without `color-mix()`. On the dark side they follow `void` and `bone` |
| Quiet text on a panel | `color.panel-quiet-share`, `color.panel-quiet-share-dark` | how much of the text color it has: the first on the light side, the second on the dark side |
| Fonts | `settings.typography.fontFamilies` | `heading`: titles, menu, buttons. `body`: all other text |
| Capitals and weight | `text-case`, `font-weight` | `label` and `heading` set the letter case, `heading` and `medium` the weight |
| Labels | `fontSize.micro`, the presets `eyebrow` and `eyebrow-lg`, `letterSpacing.label`, `letterSpacing.labelWide`, `letterSpacing.wide` | size and letter spacing of small labels. `wide` also spaces the menu and the buttons |
| Other small text | `fontSize.smallTextScale`, `letterSpacing.smallTextScale` | two numbers. The first multiplies the size of text without a name of its own: dates, counts, small labels, asides, quotes, footnotes and lists. It never makes text smaller than 11px; some rules stop at 12, 13 or 14px. The second multiplies the letter spacing of such text, of a few small titles and of the open menu. 1 is as set, a spacing of 0 is none |
| Titles | the other names in `fontSize`, the presets `display-sm`, `display-md`, `display-lg`, and `large`, `x-large`, `xx-large`, `xxx-large` | one name for each kind of title: `displayXxl` home, `sideTitle` and `pageHeadline` pages, `display-lg` a note or a plain page, `rowTitle` and its variants lists, `resume...` the resume, `menuItem` the open menu. `large` to `xxx-large`: headings h4 to h1 with no size of their own |
| Letter spacing of titles | `letterSpacing.displayTight`, `letterSpacing.tight`, `letterSpacing.snug`, `letterSpacing.title`, `letterSpacing.titleWide` | in this order: the home title; h1 and the titles of Notes and Provenance; h2 and the titles of other pages; titles in lists; section titles, the resume, the latest notes on the home page and the links from note to note |
| Buttons and default text | the preset `medium`, `fontSize.defaultWide` | buttons, the search field of the 404 page, the link to the next essay, and text with no size of its own. `defaultWide` is that text from 1440px |
| Running text | the presets `prose`, `prose-lg`, `reading`, `caption`, `nav`, `small` | text of pages, notes and lists. `nav` is the menu |
| Line height | `lineHeight` | `tight` to `titleSmall` titles, `normal`, `snug`, `loose` text |
| Color of a strong line | `color.line-strong` | the lines above and below sections, the box of contents, pull quotes, the closing rule of a note. Written as a palette color it follows the dark side |
| Line under a link | `color.link-line`, `styles.elements.link.typography.textDecoration` | the underline of a link in running text before anyone points at it. `transparent` and `none`: the color alone marks a link. For a line, set a color and `underline` |
| Lines | `line.thin`, `line.medium`, `line.thick` | borders and rules |
| Corners | `radius.control`, `radius.panel`, `radius.media` | buttons and fields, boxes, pictures |
| Shadows | `shadow` | note cards, pop-up panels, hovered buttons, the play button |
| Focus ring | `focus.ring` | the ring around what the keyboard is on |
| Motion | `motion.quick`, `normal`, `slow`, `image` | how long a change of color, place or picture takes |
| Texture | `texture` | film grain and scan lines over the page, from 0 (none) to 0.1 |
| Spacing | `settings.spacing.spacingSizes`, `air`, `padPage` | steps inside boxes, air between sections, edges of a page. From 1440px the button padding is steps 40 and 60; below, it is in `styles.elements.button` |
| Widths | `settings.layout`, `pageTrack`, `measure` | the reading column, the wide pages, the length of a line of text |
| Room for the bars | `room.headerDesktop`, `room.headerTablet`, `room.headerPhone`, `room.footerDesktop`, `room.footerPhone` | the space a page keeps free for the header and the footer: from 782px, from 481px, and below. `footerDesktop` starts at 481px. The two for a wide screen follow the spacing steps 40 and 20; a plain length in px, rem or vw works too |

## Order of work

1. Put new font files in `assets/fonts/` and name them in the `fontFace` of their
   row in `fontFamilies`, in `theme.json` or in the look. If `heading` gets
   another font, the font of the name in the header (`fontFamily.brand`) needs a
   row of its own with its file. Take out the files that no list names any more.
   When DM Mono goes, change its two addresses in `assets/brand/og-image.html` too,
   the source of a share image.
   The `sn-glyphs-` files draw arrows and the numero sign for a font without them.
   A font that has them needs none: take these files out too. For any other font,
   name them after the main files of its row, each with its `unicodeRange` and the
   weight of a main file. Today's are drawn by `tools/build-house-glyphs.py`, whose
   list `FACES` names the fonts.
2. Set the colors, light and dark. Write the light ones in the look that the
   site uses too: its palette replaces the one of `theme.json`.
3. Set capitals, weight, lines, corners, shadows, focus ring, motion.
4. Set the sizes and the spacing. Look at 320, 390, 781, 900, 1280 and 1440
   pixels, light and dark.
5. Change the arrangement in the templates, if you want another one.
6. Bring three files up to date. `tests/look-of-today.php` holds today's values
   and says so when it is red. `tests/fluid-type-presets.php` holds the sizes
   that grow with the screen. A red line in them prints the new value.
   `docs/ACCESSIBILITY.md` has the contrast tables; its suite prints the new
   ones, ready to paste.
7. After the update, choose the look again on the site (see the limits).

## Check it

```sh
php tests/style-variations.php          # lists, lines, ring, labels, texture
php tests/contrast-baseline.php         # colors of every look, light and dark
php tests/front-end-css-contrast.php    # text on every ground, and the panels
php tests/theme-json-names.php          # names that nothing reads or sets
php tests/brand-mark.php                # room for the header and the footer
php tests/accessibility-doc-parity.php  # prints the contrast tables
bash tools/fetch-wp-test-core.sh /tmp/wp-includes
SNT_WP_HTML_API=/tmp/wp-includes/html-api bash tests/run.sh   # every PHP suite
node --test tests/js/*.test.cjs   # the scripts
```

## Limits

- **The Styles screen of WordPress has no control for `settings.custom`.** Dark
  colors, corners, lines and title sizes are changed in the files. A font chosen
  on that screen does not change `heading` and `body`, which the rules read.
- **A look in use is a copy.** WordPress saves it in the database when it is
  chosen. A later change of the file reaches the site when the look is chosen
  again, or when the styles are reset in the Styles screen. Values that the look
  does not set come from `theme.json`.
- **A template saved in the Site Editor wins over the file** until it is reset
  there.
- **Colors** are `#rgb` or `#rrggbb`, a share is 0% to 100%. Text needs 4.5 to 1
  on the page, on a gray box and on the accent fill. The accent needs 3 to 1
  against the text color, because in a line of text the color marks a link. It can
  come closer when links have a line of 3 to 1 on the page and on a gray box.
- **Quiet text on a panel too weak?** Raise the share. At 100% it is the text
  color.
- **A browser without `color-mix()`** shows the panels in plain colors of the look.
  Quiet text there is `color.panel-quiet-plain` on the light side. On the dark side it is `rust`
  like the edge of the panel, and the panel is `void`.
- **A fill of the accent needs 3 to 1 against the panel** of the command palette
  and the keyboard help. It is the selected row, the text cursor, the checkbox and
  its focus ring. On the light side the panel has the text color, so a black fill
  is refused there while `color.panel` is black.
- **A look with a color or a shadow** lies directly in `styles/`. One that sets a
  shadow sets a color too.
- **A line** is one number with its unit, `2px` or `0.1rem`. For no line, write `0px`.
- **The focus ring** is in px, 2px or more.
- **A label size** is 11px or more, in px or rem. From 14px a preset has no
  `"fluid": false`, except `reading`. A size that can go lower has its floor in `clamp()`:
  `clamp(11px, 0.6rem, 14px)`.
- **A title size in `clamp()`** has both ends in rem or both in px, and the
  largest is at most 2.5 times the smallest, so the zoom of the browser works.
- **The sizes that grow** do so between the two widths of
  `settings.typography.fluid`. Both stay written there: other widths change every such size.
- **`display-sm`, `display-md` and `display-lg`** are a `size` with `fluid`, where
  `max` is the size. For one size on every screen, write it in `min` too.
- **A step of `air`** is `clamp()` in rem, vw, rem. For a fixed step, repeat the
  value: `clamp(3rem, 0vw, 3rem)`. When a stylesheet has the same `clamp()` for one
  place, `tests/air-scale.php` names it: choose a value that differs.
- **`pageTrack`** ends at the `wideSize` of `settings.layout` on a large screen.
- **A wider heading font** makes titles run over more lines and the menu longer.
  Lower the title sizes, on the home page `fontSize.displayXxl` and
  `fontSize.displayXxlPhone`. From 900px the menu shares one row with the name: lower
  `nav` or `letterSpacing.wide` until it fits, or the header covers the top of
  the page. For a header of two rows, or a longer name, raise `room.headerDesktop`,
  `room.headerTablet` and `room.headerPhone`. `tests/brand-mark.php` counts the
  height from the files and names the one to raise. It does not know how wide the
  letters of a new font are. It is red when even narrow letters do not fit, and
  prints a note for each width where wide ones do not: look at the page there.
  At 375 pixels the row is full: a font wider than Bebas Neue can put the
  menu button on a second row. Then raise `room.headerPhone`.

## What stays apart

- The name in the header has names of its own: `fontFamily.brand`, `fontSize.brand`,
  `letterSpacing.brand` and `text-case.brand` (docs/BRAND.md).
- The Spotify player: its corners are Spotify's.
- Print: paper is black on white (docs/RESUME-PDF.md for the resume).
- Forced colors: the system's colors, with lines that are always there.
- Colors with a meaning, such as the green in a drawing.
- The lists at `:where(:root)` in eight stylesheets: they serve pages stored
  before these names and keep the values of that time.

Not covered here: the public pages of the plugin, the share images, and the
arrangement of the pages that PHP draws. They follow in later work.
