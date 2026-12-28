#!/usr/bin/env bash
#
# Fetch the WordPress core files the standalone sweep needs, into a target
# wp-includes directory. ONE list, used by CI (both lanes in ci.yml) and by hand.
#
#   html-api/          WP_HTML_Tag_Processor and its six helpers (#383): the
#                      rewrite pins (article-toc, note-link-previews,
#                      blocks-view-transitions, the Spotify oEmbed filter).
#   class-wp-token-map.php   needed by the HTML API's decoder.
#   interactivity-api/ core's server-side directives processor (#384), for
#                      tests/theme-toggle-directives.php.
#   speculative-loading.php, class-wp-speculation-rules.php,
#   class-wp-url-pattern-prefixer.php   core's speculation rules, for
#                      tests/speculation.php (the rules core prints).
#   script-loader.php   core's wp_get_inline_script_tag(), for
#                      tests/theme-init-csp-hash.php (the bytes core prints).
#   class-wp-dependency.php, class-wp-dependencies.php, class-wp-scripts.php,
#   functions.wp-scripts.php, assets/script-loader-packages.php   core's script
#                      dependency system and package registry, for
#                      tests/sn-copy-csp-hash.php (the inline script wp-a11y
#                      brings with it, 2026-11-10).
#   feed.php            core's wp_get_feed_namespaces() and its 7.2 filter, for
#                      tests/feed-namespaces.php.
#
# The files come from a wordpress-develop release tag, so a run is reproducible.
# Bump WP_REF here when the site moves to a new core release.
#
# Usage:  bash tools/fetch-wp-test-core.sh <dest-wp-includes-dir>
#         export SNT_WP_HTML_API=<dest-wp-includes-dir>/html-api
#         bash tests/run.sh
#
set -euo pipefail

WP_REF="${WP_REF:-7.2.0}"
dest="${1:?usage: fetch-wp-test-core.sh <dest-wp-includes-dir>}"
files=(
	html-api/class-wp-html-tag-processor.php
	html-api/class-wp-html-attribute-token.php
	html-api/class-wp-html-span.php
	html-api/class-wp-html-text-replacement.php
	html-api/class-wp-html-decoder.php
	html-api/html5-named-character-references.php
	class-wp-token-map.php
	speculative-loading.php
	class-wp-speculation-rules.php
	class-wp-url-pattern-prefixer.php
	script-loader.php
	class-wp-dependency.php
	class-wp-dependencies.php
	class-wp-scripts.php
	functions.wp-scripts.php
	assets/script-loader-packages.php
	feed.php
	interactivity-api/class-wp-interactivity-api.php
	interactivity-api/class-wp-interactivity-api-directives-processor.php
	interactivity-api/interactivity-api.php
)
files=("${files[@]/#/src/wp-includes/}")

# Two git requests: the tree of that version, then the files above in one batch.
# The repository is a new one in the folder of TMPDIR (/tmp when it is not set), so
# no other checkout is touched, whatever git variables the caller has set.
unset $(git rev-parse --local-env-vars)
export GIT_TERMINAL_PROMPT=0
src="$(mktemp -d "${TMPDIR:-/tmp}/wp-core.XXXXXX")"
git init -q "$src"
core() { git -C "$src" -c core.autocrlf=false "$@"; }
core config remote.origin.url https://github.com/WordPress/wordpress-develop.git
core fetch -q --depth 1 --filter=blob:none origin "$WP_REF"
core ls-tree FETCH_HEAD -- "${files[@]}" | awk '{ print $3 }' |
	core -c fetch.negotiationAlgorithm=noop fetch -q --no-tags --no-write-fetch-head --filter=blob:none --stdin origin
core checkout -q FETCH_HEAD -- "${files[@]}"
mkdir -p "$dest"
cp -R "$src/src/wp-includes/." "$dest/"

echo "Fetched WordPress ${WP_REF} test core into $dest. Set SNT_WP_HTML_API=$dest/html-api"
