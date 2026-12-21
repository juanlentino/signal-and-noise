# Inline scripts and the Content-Security-Policy

The site's Content-Security-Policy allows an inline script only when its
sha256 hash is listed in `script-src`. This page lists the inline scripts the
theme's pages print, the hash of each, and what a contributor does when one
changes. A new hash has to be in the live policy before the release that
prints it is installed; the site owner makes that change.

The companion plugin runs a daily check (`inc/csp-hash-check.php`) that
reports an inline script whose hash is not pinned.

## What an inline-free page still runs inline

Measured on the live site 2026-10-17 (`/`, `/about/`, `/notes/`, a note,
`/provenance/`, `/index/`, `/contact/`): every page carries the same three
executable inline scripts, plus speculation rules. JSON islands
(`type="application/json"`, `application/ld+json`) do not execute, so CSP
ignores them; the beacon and command palette read theirs since 2026-10-16.
No page had an inline event handler (`onload=` and the like).

| Inline script | Source | Hash (sha256, base64) | Changes when |
|---|---|---|---|
| `<script id="sn-theme-init">` | theme, `inc/dark-mode.php` | `sha256-+aDIk0AQYDEK+tK47t/wNITT4nprLRPhL+LH2Hb8THs=` | the theme changes the script or `SN_THEME_STORAGE_KEY` |
| `<script id="wp-importmap" type="importmap">` | core | `sha256-6ascm6yg6IcTcBL/VtvJ2YJpJk3JziS3XH5gGwLIKrQ=` (7.2.0; was `sha256-nDdvIdepphkM1DmcFvFfT7yhaSeF56J2LVRZSjn+74s=` on 7.1.4) | every core update (the map carries module `ver=` hashes) |
| `<script type="module">` (emoji loader) | core | `sha256-Yz74he1NkL3p7JyBKCQdcEZ3TKHl9nZ7iEw19zT/w+s=` (7.2.0; was `sha256-iplf8gaE6Q7wxi4LmVk6F7Cwwuk4JEp+qC/FWJul78o=` through 7.1.4) | core changes the loader |
| `<script type="speculationrules">` | core, shaped by the plugin's speculative-loading switch (`inc/speculation.php` is the fallback without the plugin) | `sha256-csicUMc8FZIY/sWD/ykN5CPVG1RKeNt0Z9wMltjrt4I=` (switch on, live 2026-12-16); `sha256-e19PR7/oWVDBa6TdvBeUye2bV1TNHhkHNxaJFzsjSPo=` with the switch off | the switch, the exclude list, a core change to the rules, the site's paths. Per spec `'inline-speculation-rules'` allows it with no hash; observed otherwise, see below |
| `<script id="wp-i18n-js-after">` (notes and attachment pages) | core, through the theme's `sn-copy` dependency on `wp-a11y` (`inc/sn-copy.php`) | `sha256-wv9t8ovqnH4ayVaS46LraLM76HAxxF+W6+UxmHbZ6oI=` | core changes wp-i18n's text-direction line, or the site's locale writes right to left |

The theme-init hash is pinned in code as `SN_THEME_INIT_SHA256`, and
`tests/theme-init-csp-hash.php` fails if the script, the constant and the
comment disagree. Since 2026-11-10 the theme prints it through core's
`wp_print_inline_script_tag()`, which wraps the data in one newline on each
side: the same bytes as the hand-written tag, so the hash did not change. The
suite renders it through core's real function (fetched by
`tools/fetch-wp-test-core.sh`). A plugin that adds an attribute through
`wp_inline_script_attributes` (a nonce, say) leaves the hash alone, but the
suite's no-nonce check will say so. The two core hashes are pinned nowhere: they come from the
live page. The emoji loader stays (owner decision 2026-09-29), so its hash
stays in the policy.

Since 2026-11-10 the share row and the section links announce a copy through
core's `wp.a11y.speak()`, so `sn-copy` depends on `wp-a11y`. That pulls in
`wp-dom-ready`, `wp-i18n` and `wp-hooks` (files, so `'self'`) and one inline
script, wp-i18n's text direction:

```
wp.i18n.setLocaleData( { 'text direction\u0004ltr': [ 'ltr' ] } );
//# sourceURL=wp-i18n-js-after
```

99 bytes between the tags, one newline on each side, on WordPress 7.1.4 and
7.2.0 (the same bytes, so the same hash) in en_US. It prints only where `sn-copy` loads: the pages `templates/single.html`
serves (notes, and attachment pages), not the home page, the index pages or
the Spanish pages. The Spanish pages change only `lang`,
never the locale, so the bytes would not differ there. Its hash is pinned as
`SN_COPY_I18N_CSP_SHA256`, and `tests/sn-copy-csp-hash.php` prints the footer
through core's real `WP_Scripts` and fails unless that is the only inline
script on the chain and the constant, this table and the bytes agree. Add the
one source to the live policy's `script-src`; do not paste a line rebuilt from
this page, since the live policy carries hashes this table does not. Without it
nothing breaks (`wp.i18n` then defaults to left to right, and the copy is still
announced: checked in Chrome under `script-src 'self'`, 2026-11-10), but every
note logs a violation and the plugin's daily check raises a watch. Chrome's own
violation message names this hash.

Each hash is over exactly the bytes between the opening tag's `>` and
`</script>`, leading and trailing newline included. Sizes on 2026-10-17:
theme-init 156 bytes, import map 155, emoji module 3055. On 7.2.0: import map
155, emoji module 3180.

## Speculation rules: one block per switch position (2026-12-16)

The plugin's speculative-loading switch (`perf.speculative_loading`, Settings >
Front end, on by default) now decides what core prints: until 2026-12-16 the
theme set prerender/moderate after the plugin, so the off position changed
nothing on the front end. The block is one line of JSON between a leading and a
trailing newline, and the live policy pins its hash.

| State | Block | Hash |
|---|---|---|
| Plugin active, switch on (the default) | `prerender`, eagerness `moderate` | `sha256-csicUMc8FZIY/sWD/ykN5CPVG1RKeNt0Z9wMltjrt4I=` (in the live policy; the live `/notes/` block hashed to it on 2026-12-16) |
| Plugin active, switch off | `prefetch`, eagerness `conservative` | `sha256-e19PR7/oWVDBa6TdvBeUye2bV1TNHhkHNxaJFzsjSPo=` |
| Plugin absent | `prerender`, `moderate`, without `/contact/*` | `sha256-nWK0yAmDScfo0ekKZfG5CC05sDDDT6r7kviwn7NehK4=` |

The switch-off block, exactly (399 bytes with its two newlines):

```
{"prefetch":[{"source":"document","where":{"and":[{"href_matches":"/*"},{"not":{"href_matches":["/wp-*.php","/wp-admin/*","/wp-content/uploads/*","/wp-content/*","/wp-content/plugins/*","/wp-content/themes/signal-and-noise/*","/*\\?(.+)","/contact/*"]}},{"not":{"selector_matches":"a[rel~=\"nofollow\"]"}},{"not":{"selector_matches":".no-prefetch, .no-prefetch a"}}]},"eagerness":"conservative"}]}
```

**Before turning the switch off, add
`'sha256-e19PR7/oWVDBa6TdvBeUye2bV1TNHhkHNxaJFzsjSPo='` to `script-src` in the
live policy.** Without it Chromium may refuse the block: speculative
loading then does nothing, with no visible error outside the console, and
pages still work. Adding it early is harmless; the switch-on hash stays.

Whether `'inline-speculation-rules'` alone would allow the block, as two dated
statements and nothing more:

- **Per spec:** the keyword allows inline `speculationrules` scripts with no
  hash.
- **Observed 2026-10-18:** Chromium 152 still reported such blocks on the live
  site under a policy that carried the keyword, and named their hash (recorded
  in the plugin's `inc/csp-hash-parts.php`). The policy has pinned the hash
  since. Nobody has re-tested on a later Chromium.

The switch-off hash holds only while the host leaves core's defaults alone:
`WP_SPECULATIVE_LOADING_DEFAULT_MODE` or `_EAGERNESS` (a constant or an
environment variable) changes what `auto` resolves to, and so the block. The
live block cannot show whether either is set, because prerender/moderate
overrides them. The hashes also move with the exclude list, the site's home
path and directory names, and core's rule shape. All three states are computed
on core 7.2.0's own `wp_print_speculation_rules()` in
`tests/speculation-defers-to-plugin.php`, and the switch-on state matched the
live `/notes/` block byte for byte on 2026-12-16.

## When a hash changes

Two guards, since 2026-12-02:

- `tests/csp-inline-inventory.php` fails when the theme gains an inline
  script, or an inline event handler, that is not on its list. Move the script
  to a file or a JSON island; one that must stay inline gets its hash pinned,
  a row in the table above and a line on that list.
  It reads source, so it cannot see an inline script a core dependency
  prints (the wp-i18n line above): those are pinned one by one.
- `tools/cut-release.sh` compares the pinned hashes with the last tag. A new
  one must be named in a bullet under `## [Unreleased]`, and the cut prints it.
  Add it to the live policy's `script-src` before installing the release, and
  take the old one out after. The plugin's `csp_hashes` watch is the check
  that the policy and the pages agree.

## After a core update: recompute

The import map hash changes with every core update, and the emoji module hash
whenever core touches the loader. A stale hash blocks the import map, and every
script module (navigation, the dark-mode toggle) stops. Recompute after each
core update, after a cache purge so the page is fresh:

```bash
curl -s https://juanlentino.com/ -o /tmp/home.html
python3 -I - /tmp/home.html <<'EOF'
import sys, re, hashlib, base64
h = open(sys.argv[1], 'rb').read()
for name, pat in [('theme-init', rb'<script id="sn-theme-init">(.*?)</script>'),
                  ('importmap', rb'<script id="wp-importmap" type="importmap">(.*?)</script>'),
                  ('emoji-module', rb'<script type="module">(.*?)</script>'),
                  ('wp-i18n-after', rb'<script id="wp-i18n-js-after">(.*?)</script>')]:
    for b in re.findall(pat, h, re.S):
        print(name, len(b), 'sha256-' + base64.b64encode(hashlib.sha256(b).digest()).decode())
EOF
```

Compare with the table, update the live policy, and update this doc. Run it
against a few pages, not just the home page: a page that enqueues another
script module gets a different import map, and only a single note carries
`wp-i18n-js-after`.

WordPress 7.2.0 changed both core hashes (2026-12-08): the interactivity
module's `ver=` changed, so the import map changed, and core rewrote the emoji
loader. The wp-i18n line did not change.

## Before a core update: compute from source

Both core scripts can be rebuilt from the release's own files, so the new hashes
can go into the policy before the update rather than after the break. This prints
them for the import map that holds `@wordpress/interactivity` alone (the one the
site's pages carry) and for the emoji module. `V` is the version you are about to
install, as the WordPress/WordPress GitHub mirror tags it:

```bash
V=7.2
python3 -I - "$V" <<'EOF'
import sys, re, json, hashlib, base64, urllib.request
v, site = sys.argv[1], 'https://juanlentino.com'
raw = 'https://raw.githubusercontent.com/WordPress/WordPress/' + v + '/wp-includes/'
get = lambda p: urllib.request.urlopen(raw + p).read()
h = lambda b: '%d sha256-%s' % (len(b), base64.b64encode(hashlib.sha256(b).digest()).decode())
pk = get('assets/script-modules-packages.php').decode()
ver = re.search(r"'interactivity/index\.js' => array\(.*?'version' => '([^']+)'", pk, re.S).group(1)
url = site + '/wp-includes/js/dist/script-modules/interactivity/index.min.js?ver=' + ver
imap = json.dumps({'imports': {'@wordpress/interactivity': url}}, separators=(',', ':'))
print('importmap   ', h(b'\n' + imap.encode() + b'\n'))
loader = get('js/wp-emoji-loader.min.js').rstrip()
print('emoji-module', h(b'\n' + loader + b'\n//# sourceURL=' + site.encode() + b'/wp-includes/js/wp-emoji-loader.min.js\n'))
EOF
```

It reproduces 7.1.4's and 7.2.0's hashes in the table byte for byte. Add what it
prints to the policy beside the current hashes, install the update, purge, and drop
the old pair once the watch reads clean. It cannot see a new inline script a
release adds, so the live recompute above still has the last word.

## Checklist after a hash or policy change

- [ ] **Dark-mode flash:** set dark with the toggle, reload; no light flash
  (theme-init ran).
- [ ] **Toggle and nav:** the dark-mode toggle switches; the mobile navigation
  opens and closes (import map plus script modules ran).
- [ ] **Command palette:** Cmd/Ctrl+K opens it and lists recent notes.
- [ ] **Beacon:** a pageview POST to the analytics endpoint in the Network tab;
  `window.SN_BEACON.event` is a function.
- [ ] **Speculation rules:** hovering a link starts a prefetch or prerender
  (DevTools → Application → Speculative loads).
- [ ] **Emoji loader:** no violation for the inline module.
- [ ] **Console:** no CSP violation on `/`, `/notes/`, a note, `/provenance/`,
  `/index/`.
