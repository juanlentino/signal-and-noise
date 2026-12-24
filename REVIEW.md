# Review instructions

The theme draws one live site: a portfolio and a set of notes, in English with
some pages in Spanish. Report a finding when you can name the page, the state
and the wrong result a reader gets. Say how sure you are.

## Look here first

1. **Without the plugin.** The theme stands on its own. Where it reads something
   from the Signal & Noise Tools plugin and the plugin is off, a reader sees
   no error, no empty box, at most a plain fallback.
2. **Every reader.** All of it works by keyboard, with a visible focus and with
   Escape where something opens. Controls have names. Text has a contrast of at
   least 4.5 to 1, large text 3 to 1, in every palette. The page does not scroll
   sideways at 320 pixels.
3. **Three palettes, one set of tokens.** Colors come from the custom properties
   and hold in the default, the high-contrast and the dark palette. The dark
   palette a reader chooses applies on screen only, so pages print in light
   colors.
4. **Motion.** A new animation stands inside
   `@media (prefers-reduced-motion: no-preference)`. The reduce rule in
   `critical.css` switches transitions off.
5. **WordPress stays WordPress.** The theme adds to blocks, patterns and
   templates. Report a change that replaces, hides or switches off a core
   feature.
6. **Blocks.** A `render.php` gets no value from an attribute that is read from
   saved HTML. Use a plain attribute.
7. **Trust boundaries.** Output is escaped where it is printed, input is checked
   where it arrives.
8. **Caches.** After an update, a stored page can meet a new style sheet or
   script. The old markup has to work with the new files.
9. **Weight.** A page loads the style sheets and scripts it uses. A new font,
   script or style sheet on every page needs a reason.
10. **The home page's content** (its text, links and layout) does not change in
    a pull request about something else.

## Tests

- The test fails without the change. Try it.
- When code is replaced, the tests that guarded the old code move to the new.

## Text

American English, no em dashes in new text. Public Spanish is the Spanish of the
River Plate, with voseo. The changelog entry stands under Unreleased and says
what a reader will notice. Each of its sentences is true of the code in the same
pull request.

## Leave out

What PHPCS, PHPStan and the suites in `tests/` already report, naming and
formatting, and the length of a file that was long before the change.
