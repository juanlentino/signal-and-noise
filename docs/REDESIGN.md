# Change the design

Colors, fonts, sizes, corners, lines, capitals, spacing, shadows and motion are values in design
files: `theme.json`, the looks in `styles/`, the block styles in `styles/blocks/` and the fonts in
`assets/fonts/`. The stylesheets read their names, so a look made of these names changes no
stylesheet, no script and no PHP. "What no name reaches" lists the rest. At the end, a few tests and
documents take over the new values (step 6). The arrangement of a page is in `templates/`, `parts/`
and `patterns/`.

A look is a file in `styles/`. It sets the values that differ from `theme.json`, under the same
names. A list (`palette`, `fontFamilies`, `fontSizes`, `spacingSizes`) replaces the whole list of
`theme.json`, so it holds every slug. The slugs stay as they are: saved pages use them. The dark
colors of a look are in its own `settings.custom.color.dark`, beside the two shares of the quiet
text. One color there is enough: the others come from `theme.json`.

## What to change where

Names without a path are under `settings.custom` in `theme.json`. The presets are
in `settings.typography.fontSizes`.

| To change | Name | What it moves |
|---|---|---|
| Colors, light side | `settings.color.palette` | `void` page, `asphalt` gray box, `concrete` lines, `rust` quiet text, `bone` text, `blood` accent for links and focus, `signal` small marks |
| Colors, dark side | `color.dark` | the same seven, in the dark |
| Accent as a fill | `color.accent-fill`, `color.accent-fill-text` | hovered buttons, the selected row, play buttons, and the text on them. On a panel also the text cursor, the checkbox and its focus ring |
| Panels | `color.panel`, `color.panel-text`, `color.panel-edge`, `color.panel-quiet-plain` | the command palette, the keyboard help and the skip link on the light side: ground, text, edge, and the quiet text in a browser without `color-mix()`. On the dark side they follow `void` and `bone`, and that quiet text and the edge are `rust` |
| Accent on a gray ground | `color.accent-on-gray-share` | how much of the accent a link in a gray box and a row of the notes list under the pointer have on the light side; the rest is the text color |
| Quiet text on a panel | `color.panel-quiet-share`, `color.panel-quiet-share-dark` | how much of the text color it has: the first on the light side, the second on the dark side |
| Fonts | `settings.typography.fontFamilies` | `heading`: titles, menu, buttons and some small interface text (see below). `body`: all other text |
| Capitals and weight | `text-case`, `font-weight` | `label` and `heading` set the letter case, `heading` and `medium` the weight |
| Labels | `fontSize.micro`, the presets `eyebrow` and `eyebrow-lg`, `letterSpacing.label`, `letterSpacing.labelWide`, `letterSpacing.wide` | size and letter spacing of small labels. `wide` spaces the menu, the buttons, the Eyebrow styles and the labels typed in templates: to set one apart, write another name in `parts/header.html`, `styles.elements.button`, `styles/blocks/eyebrow.json`, `eyebrow-lg.json` or the template |
| Other small text | `fontSize.smallTextScale`, `letterSpacing.smallTextScale` | two numbers. The first multiplies the size of text without a name of its own: dates, counts, small labels, asides, quotes, footnotes and lists. It never makes text smaller than 11px; some rules stop at 12, 13 or 14px. The second multiplies the letter spacing of such text, of a few small titles and of the open menu. 1 is as set, a spacing of 0 is none. The font, color and size of captions and of the sources of quotes are in `styles.elements.caption` and `styles.elements.cite`. The pull quote, the comparison table and the styles Signal and Epigraph set some of these themselves |
| Titles | the other names in `fontSize`, the presets `display-sm`, `display-md`, `display-lg`, and `large`, `x-large`, `xx-large`, `xxx-large` | one name for each kind of title: `displayXxl` home, `sideTitle` and `pageHeadline` pages, `display-lg` a note or a plain page, `rowTitle` and its variants lists, `resume...` the resume, `menuItem` the open menu. `large` to `xxx-large`: headings h4 to h1 with no size of their own |
| Name in the header | `fontFamily.brand`, `fontSize.brand`, `letterSpacing.brand`, `text-case.brand` | the name alone (docs/BRAND.md). Its size is 32px or more: one length, or a `clamp()` |
| Letter spacing of titles | `letterSpacing.displayTight`, `letterSpacing.tight`, `letterSpacing.snug`, `letterSpacing.title`, `letterSpacing.titleWide` | in this order: the home title; h1 and the titles of Notes and Provenance; h2 and the titles of other pages; titles in lists; section titles, the resume, the latest notes on the home page and the links from note to note |
| Buttons and default text | the preset `medium`, `fontSize.defaultWide` | buttons, the search field of the 404 page, the link to the next essay, and text with no size of its own. `defaultWide` is that text from 1440px |
| Running text | the presets `prose`, `prose-lg`, `reading`, `caption`, `nav`, `small` | text of pages, notes and lists. `nav` is the menu |
| Line height | `lineHeight` | `tight` to `titleSmall` titles, `normal`, `snug`, `loose` text |
| Color of a strong line | `color.line-strong` | the lines above and below sections, the box of contents, pull quotes, the closing rule of a note. Written as a palette color it follows the dark side |
| Line under a link | `color.link-line`, `styles.elements.link.typography.textDecoration` | the underline of a link in running text before anyone points at it. `transparent` and `none`: the color alone marks a link. For a line, set a color and `underline` |
| Lines | `line.thin`, `line.medium`, `line.thick` | how wide borders and rules are. The line beside a Signal quote is in `styles/blocks/signal.json`, the line between two blocks in `styles.blocks.core/separator`, with its own opacity |
| Corners | `radius.control`, `radius.panel`, `radius.media` | buttons, boxes, album covers and embedded documents. For all other pictures and for groups, add `border.radius` to `core/image` and `core/group` in `styles.blocks` |
| Shadows | `shadow` | `card`: the card that pops up over a link. `panel`: the command palette and the keyboard help. `button`, `play`: the button under the pointer, the play button |
| Focus ring | `focus.ring` | the ring around what the keyboard is on |
| Motion | `motion.quick`, `normal`, `slow`, `image` | how long a change of color, place or picture takes under the pointer. It does not stop the movements listed below |
| Public pages of the plugin | `shadow.block`, `shadow.blockHover`, `font-weight.label`, `motion.plugin` | these pages alone (see below): the one shadow of their boxes and tables, the shadow of a Maturity card under the pointer, the weight of their labels, of some figures and of the titles in the reading path and on the Maturity cards, the one time of their transitions. **None is set today**, and the pages keep their own values. A design can add them, in `theme.json` or in a look |
| Share images | `share-image.ground`, `share-image.text`, `share-image.quiet`, `share-image.accent` | the picture the plugin draws for each note and page: the ground; the title; the site name and the summary; the bar and the last line. Each is `#rgb`, `#rrggbb` or `var(--wp--preset--color--...)`, a color of the light side. `quiet` is a gray of its own, not `rust`: High Contrast has a darker `rust`. When one of the four is missing or written another way, the plugin draws all four in its own colors, those of today. A new color reaches an image when it is drawn again (step 8) |
| Texture | `texture` | film grain and scan lines over the page, from 0 (none) to 0.1 |
| Spacing | `settings.spacing.spacingSizes`, `air`, `padPage` | steps inside boxes, air between sections, edges of a page. From 1440px the button padding is steps 40 and 60; below, it is in `styles.elements.button` |
| Widths | `settings.layout`, `pageTrack`, `measure` | the reading column, the wide pages (`pageTrack` ends at the `wideSize`), the length of a line of text. `measure` is in `ch`, the width of a zero: 0.60 of the size in DM Mono, 0.61 in Georgia, 0.56 in Arial. Letters of another font need other numbers |
| Room for the bars | `room.headerDesktop`, `room.headerTablet`, `room.headerPhone`, `room.footerDesktop`, `room.footerPhone` | the space a page keeps free for the header and the footer: from 782px, from 481px, and below. `footerDesktop` starts at 481px. The two for a wide screen follow the spacing steps 40 and 20; a plain length in px, rem or vw works too |

The plugin draws Maturity, Roadmap, Stats, the Colophon, the reading path and the provenance panel.
They read the palette, the fonts, `line`, `radius.control`, `radius.panel`, `text-case`,
`focus.ring`, `font-weight.heading`, the two `smallTextScale`, the letter spacing of labels,
`pageTrack` and the size `x-large` (headings of Roadmap and Stats). Its stylesheets hold the other sizes and colors and most of the spacing.

The plugin's page `/verify/` loads no stylesheet of the theme and follows the look in use all the
same: the palette without `signal`, the fonts and their files, `line`, `radius.control`,
`radius.panel`, `text-case`, `focus.ring` (3px or more there), `font-weight.heading`,
`font-weight.label`, the two `smallTextScale` and `motion.plugin`. Shades that have no name here are
mixed again from its colors when the page, the text or the accent changes. Its larger sizes with
their letter spacing, its line heights, its spacing, the square frames of its two forms and the lines
that mark a state are its own. Its dark side is warmer than `color.dark`: each color stays its own
until that color of `color.dark` differs from today's. So change all six, or some warmer ones stay
beside the new ones. These keep the light `blood` on both sides: the bar under the title, the band of
a failure, the frames of a retraction, the large number of a failed check and the tint behind added
words. Every other red, such as the stamp of a failed check, is the dark `blood` on the dark side.

## Order of work

1. Put new font files in `assets/fonts/` and name them in the `fontFace` of their row in
   `fontFamilies`, in `theme.json` or in the look. If `heading` gets another font, the font of the
   name in the header (`fontFamily.brand`) needs a row of its own with its file. The Colophon prints
   the `name` of the rows `heading` and `body`.
   - A font that every computer has, such as Georgia, needs no file and no `fontFace`. End its row
     with `serif`, `sans-serif` or `monospace`.
   - Take out a file that no list names: `tests/font-files.php` finds it. Keep `og/`: its fonts draw
     the share images. `assets/brand/og-image.html` reads two files of DM Mono until you change it
     (step 6).
   - The `sn-glyphs-` files draw arrows and the numero sign for a font without them.
     `tools/build-house-glyphs.py` draws them: add the font to its list `FACES` (Python with
     `fonttools` and `brotli`). Name them after the main files of the row, each with its
     `unicodeRange` and the weight of a main file.
2. Set the colors, light and dark. The look that the site uses has its own palette: set it too.
3. Set capitals, weight, lines, corners, shadows, focus ring, motion.
4. Set the sizes and the spacing. Look at 320, 390, 781, 900, 1280 and 1440 pixels, light and dark.
5. Change the arrangement in the templates, if you want another one.
6. Bring these files up to date:

   | File | When | What tells you |
   |---|---|---|
   | `tests/look-of-today.php`, `tests/fluid-type-presets.php` | any value; a size that grows with the screen | their red lines print the new value |
   | `docs/ACCESSIBILITY.md` | a color | its suite prints the tables. The ratios in the text below them: by hand |
   | `docs/BRAND.md` | font, size or capitals of the name in the header | `tests/brand-mark.php` |
   | `README.md`, `readme.txt`, `style.css` | they name the fonts and describe the look; `readme.txt` has the font licenses | nothing |
   | `assets/brand/og-image.html`, `docs/TEMPLATES.md` | the source of the site's one general share image has colors and fonts of its own; another arrangement | nothing |

7. After the update, choose the look again on the site (see the limits).
8. Draw the share images again. Each is a stored file and keeps its colors until then. It is drawn when
   its note or page is saved, or with **S&N > Regen OG Card** in the toolbar of that note or page. All
   of them at once, with WP-CLI:

   ```sh
   wp eval 'foreach ( get_posts( array( "post_type" => array( "post", "page" ), "numberposts" => -1, "fields" => "ids" ) ) as $id ) { sn_generate_og_card( $id ); }'
   ```

   A save gives the image a new address. The other two ways keep the address: run **SN: Purge all
   caches** from the command palette afterwards. Social networks keep the copy they already have.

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
node tools/contrast-ci.mjs https://example.org   # put your site's address: text of drawn pages, stored ones too; needs playwright
```

A line with NOTE is no error: it names something a test cannot see. The tests read `@mobile` and
`@tablet` of a block style only in part: look at its sizes and colors on a narrow screen.

**Look at the two bars in pictures of one screen**, at the top and at the end of a page, at each
width of step 4 and with the real name of the site. A picture of the full page shows the footer
across the content and the film grain on the first screen only: neither is a mistake.

## Choose the accent

A link has to stand out from the page and from the text around it, so the accent is a middle tone.
On white with black text and the gray box of High Contrast, and on the dark side of today:

| Side | Green | On the text (3) | On the page (4.5) | On the gray box (4.5) | |
|---|---|---|---|---|---|
| light | `#1f4d38` | 2.18 | 9.65 | 7.31 | too close to the text |
| light | `#19703f` | 3.43 | 6.12 | 4.64 | fits |
| light | `#2f8a5a` | 4.90 | 4.28 | 3.24 | too close to the page |
| dark | `#9fcfae` | 1.75 | 11.32 | 10.25 | too close to the text |
| dark | `#509c6a` | 3.33 | 5.94 | 5.38 | fits |

For a deep or a very light accent, give links a line (`color.link-line` and `underline`). Then only
the page and the gray box count for links. The focus ring takes the accent too: it needs 3 to 1 on
the page and on an inverted band (the text color as the ground, as on the plugin's Colophon page).

## What no name reaches

| What | How it stays |
|---|---|
| Movements when a page loads, changes or scrolls | the parts of the home page and of Notes, the change from page to page, the 404 digits, the blinking mark, the opening of a panel, smooth scrolling. A link in running text, an album cover, a picture and a row of an essay keep their own time under the pointer. A reader who asks the system for less motion gets none |
| Search fields | one line with text above it, not a box, and no corners |
| Cards at rest | no shadow |
| Small interface text in the heading font | the language switch, the Search and the light and dark buttons, the skip link, "Contents", the title of the keyboard help, labels on the 404 and Provenance pages. It has no weight of its own |
| Pages that PHP draws | `/notes/`, its search and the tag archives (`inc/page-notes-render.php`, `inc/notes-index-row.php`), `/notes/tags/` and `/index/` take the names, but their arrangement is in PHP. `templates/page-notes.html` does not change `/notes/` |
| Titles typed in capitals | `templates/404.html`, `patterns/hero-dossier.php` and stored pages: type them in normal case, and `text-case.heading` raises them |
| The veil behind the command palette and the keyboard help | `void` on the light side, black on the dark side |
| The rest of the plugin | Share images: only the colors have names (`share-image`). Their two fonts are the files that `inc/og-fonts.php` names; sizes, arrangement and capitals are in the plugin. The Colophon names the fonts by itself, but what each is used for is typed there. `/verify/`: see above. The resume pages: see the next section |
| Print and forced colors | black on white (docs/RESUME-PDF.md for the resume); the colors of the system, with lines that are always there |
| The Spotify player, colors with a meaning | its own corners; such as the green in a drawing |
| The lists at `:where(:root)` in eight stylesheets | they serve pages stored before these names and keep the values of that time |

## Pages stored in WordPress

Sizes, capitals and words in a page do not follow the design files. Edit the page. Titles with
`font-size:clamp(...)` keep that size, and a wider font can break their words: write
`var(--wp--custom--font-size--page-headline)`. Look for them in every page: `/services/`, `/music/`
and `/built-on-core/` are examples.

The plugin writes `/resume/` and `/cv/`, so a change by hand is lost. What it writes takes the title
size from `fontSize.pageHeadline`, the line heights from `lineHeight.headline`, `title` and `loose`,
the size of the summary from the preset `prose`, and the capitals from `text-case.heading`. A page
stored with typed values keeps them until the plugin writes it again, and building the resume PDF
writes both. The size of the section titles, the widths and the PDF are set in the plugin.

## Limits

- **The Styles screen of WordPress has no control for `settings.custom`.** Dark colors, corners,
  lines and title sizes are changed in the files. A font chosen on that screen does not change
  `heading` and `body`, which the rules read.
- **A look in use is a copy.** WordPress saves it in the database when it is chosen. A later change
  of the file reaches the site when the look is chosen again, or when the styles are reset in the
  Styles screen. Values that the look does not set come from `theme.json`.
- **A template saved in the Site Editor wins over the file** until it is reset there.
- **Colors** are `#rgb` or `#rrggbb`, a share is 0% to 100%. Text needs 4.5 to 1 on the page, on a
  gray box and on the accent fill, the line of a link 3 to 1. In High Contrast `concrete` is darker
  than in `theme.json` and `rust` is not lighter.
- **The light side is light.** Its `void` is nearer to white than to black, because the browser
  draws scrollbars and fields to match. A dark ground goes in `color.dark`.
- **A fill of the accent needs 3 to 1 against the panel** of the command palette and the keyboard
  help. It is the selected row, the text cursor, the checkbox and its focus ring. On the light side
  the panel has the text color: a black fill needs another `color.panel`.
- **A look with a color or a shadow** lies directly in `styles/`. A shadow comes with a color.
- **A line** is one number with its unit, `2px` or `0.1rem`; no line is `0px`. The focus ring is in
  px, 2px or more.
- **A label size** is 11px or more, in px or rem. From 14px a preset has no `"fluid": false`, except
  `reading`. A size that can go lower has its floor in `clamp()`: `clamp(11px, 0.6rem, 14px)`.
- **A plain preset size over 14px shrinks on a narrow screen**: 1.1875rem, 19px, is 14px at 320
  pixels. To keep more, write `"fluid": { "min": "1.0625rem", "max": "1.1875rem" }`.
- **A title size in `clamp()`** has both ends in rem or both in px, and the largest is at most 2.5
  times the smallest, so the zoom of the browser works.
- **The sizes that grow** do so between the two widths of `settings.typography.fluid`: leave both,
  other widths change every such size. `display-sm`, `display-md` and `display-lg` are a `size` with
  `fluid`, where `max` is the size. For one size on every screen, write it in `min` too.
- **A step of `air`** is `clamp()` in rem, vw, rem. For a fixed step, repeat the value:
  `clamp(3rem, 0vw, 3rem)`. When a stylesheet has the same `clamp()` for one place,
  `tests/air-scale.php` names it: choose a value that differs.
- **A wider heading font** makes titles run over more lines and the menu longer. Lower the title
  sizes, at home `fontSize.displayXxl` and `fontSize.displayXxlPhone`. From 900 pixels the menu
  shares one row with the name: lower `nav` or `letterSpacing.wide` until it fits, or give it a row
  of its own. For that, add
  `"layout":{"selfStretch":"fixed","flexSize":"clamp(0px, (100vw - 899px) * 9999, 100%)"}` to the
  `style` of the navigation in `parts/header.html`. Two rows or a longer name need more room, or the
  header covers the top of the page: `tests/brand-mark.php` counts its height and names the value of
  `room` to raise. It does not know how wide the letters of a new font are: look at each width it
  prints a note for. At 375 pixels a wider font can put the menu button on a second row.
