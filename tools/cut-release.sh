#!/usr/bin/env bash
#
# Cut a release: stamp the version, promote Unreleased, archive the previous cut.
#
# Theme variant. The version lives in TWO files that must never drift: style.css
# (what wp_get_theme reads) and readme.txt (Stable tag). CI already fails when
# they disagree - it did at v10.28.1 and again at v10.29.0 - so this script
# edits both rather than leaving one to a human at 2am.
#
# A pull request does not bump Version and does not tag. This script is the
# separate, deliberate act that does — run by a human who has decided that what
# has accumulated under ## [Unreleased] is worth a number.
#
# It deliberately does NOT commit and does NOT tag. It edits files, prints what
# it touched, and prints the tag command for you to run once you have read the
# diff. --tag opts into tagging; nothing opts into committing.
#
# Usage:
#   tools/cut-release.sh release "one-line headline"   (by date, YYYY.M.N: docs/VERSIONING.md)
#   tools/cut-release.sh release "the batch door" --dry-run
#   tools/cut-release.sh release "envelope fix" --tag
#
# Numbering is by date (owner 2026-10-11): YYYY.M.N, N the cut's place in its
# month. One site installs this theme and nobody else ever will, so the number
# only has to go up and say how old an install is.
#
# Refuses: a dirty worktree, an empty Unreleased, an unparseable Version.
#
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

STYLE_FILE="style.css"
README_FILE="readme.txt"
CHANGELOG="CHANGELOG.md"
ARCHIVE="docs/changelog/archive.md"

die() { printf 'cut-release: %s\n' "$1" >&2; exit 1; }

# ── arguments ────────────────────────────────────────────────────────────
LEVEL="${1:-}"
HEADLINE="${2:-}"
DRY_RUN=0
DO_TAG=0
shift 2 2>/dev/null || true
for arg in "$@"; do
  case "$arg" in
    --dry-run) DRY_RUN=1 ;;
    --tag)     DO_TAG=1 ;;
    *) die "unknown option: $arg" ;;
  esac
done

# By date (owner decision 2026-10-11, docs/VERSIONING.md): every cut is the
# next number of its month. `major` is refused: the first number is the year,
# not a claim about breakage; a breaking release says BREAKING in its headline.
case "$LEVEL" in
  release|minor|fix|patch) LEVEL=release ;;
  major) die "there is no 'major' cut: the first number is the year. Cut a release and put BREAKING in the headline if it breaks something." ;;
  *) die "first argument must be release (got '${LEVEL}')" ;;
esac
[ -n "$HEADLINE" ] || die "second argument must be a one-line headline"
case "$HEADLINE" in
  *$'\n'*) die "headline must be a single line" ;;
esac

# ── refuse a dirty worktree ──────────────────────────────────────────────
# A release edits tracked files. Doing that on top of unrelated uncommitted
# work makes the resulting diff unreviewable, and this script's whole promise
# is that you read the diff before tagging.
if [ -n "$(git status --porcelain)" ]; then
  die "worktree is dirty. Commit or stash first - a release must be reviewable as its own diff."
fi

# ── current version, read with CI's own regex ────────────────────────────
# Same pattern as .github/workflows/ci.yml so the two can never disagree about
# what the current version is.
CURRENT="$(grep -m1 -E '^Version:' "$STYLE_FILE" | grep -oE '[0-9]+\.[0-9]+\.[0-9]+' || true)"
[ -n "$CURRENT" ] || die "could not parse Version: from ${STYLE_FILE}"

# The two sources of truth must already agree BEFORE a release moves them.
# Cutting on top of an existing drift would bury it inside the release diff.
README_TAG="$(grep -m1 -E '^Stable tag:' "$README_FILE" | grep -oE '[0-9]+\.[0-9]+\.[0-9]+' || true)"
[ -n "$README_TAG" ] || die "could not parse 'Stable tag:' from ${README_FILE}"
[ "$README_TAG" = "$CURRENT" ] || die "style.css says ${CURRENT} but ${README_FILE} says ${README_TAG}. Fix the drift before cutting."

IFS=. read -r MAJ MIN PAT <<< "$CURRENT"
# YYYY.M.N: the next N in this UTC month, or 1 when the month changed (or the
# current version is from before the date scheme, like 15.8.2).
YEAR="${SN_CUT_YEAR:-$(date -u +%Y)}"
MONTH="${SN_CUT_MONTH:-$(date -u +%-m)}"
if [ "$MAJ" = "$YEAR" ] && [ "$MIN" = "$MONTH" ]; then
  NEXT="${YEAR}.${MONTH}.$((PAT + 1))"
else
  NEXT="${YEAR}.${MONTH}.1"
fi
# Never down: a cut that would not sort above the installed version is refused.
command -v php >/dev/null 2>&1 || die "php is required for the version-order check (version_compare)."
php -r 'exit(version_compare($argv[1], $argv[2]) > 0 ? 0 : 1);' "$NEXT" "$CURRENT" 2>/dev/null \
  || die "next version ${NEXT} does not sort above ${CURRENT}; refusing to go down."
TODAY="$(date -u +%Y-%m-%d)"

# ── Unreleased must have something in it ─────────────────────────────────
# "Nothing to cut" is not a release. Heading plus whitespace does not count.
UNRELEASED_BODY="$(awk '
  /^## \[Unreleased\]/ { inside = 1; next }
  inside && /^## \[/   { exit }
  inside               { print }
' "$CHANGELOG")"

if [ -z "$(printf '%s' "$UNRELEASED_BODY" | tr -d '[:space:]')" ]; then
  die "## [Unreleased] is empty - nothing to cut. Add a bullet, or you are tagging a no-op."
fi

# ── a pinned CSP hash that changed since the last tag ────────────────────
# The strict policy is a Cloudflare rule, not a file here (docs/CSP.md). A
# release that changes an inline script the theme answers for changes a hash
# the rule must list BEFORE the release is installed, or the browser refuses
# the script on every page. So the release notes must carry the new hash.
CSP_PINS="inc/dark-mode.php inc/sn-copy.php"
CSP_NOTE=""
LAST_TAG="$(git describe --tags --abbrev=0 2>/dev/null || true)"
if [ -n "$LAST_TAG" ]; then
  for pin in $CSP_PINS; do
    [ -f "$pin" ] || continue
    was="$(git show "${LAST_TAG}:${pin}" 2>/dev/null | grep -oE "sha256-[A-Za-z0-9+/=]+" | sort -u || true)"
    for h in $(grep -oE "sha256-[A-Za-z0-9+/=]+" "$pin" | sort -u || true); do
      if ! printf '%s\n' "$was" | grep -qxF -- "$h"; then
        printf '%s' "$UNRELEASED_BODY" | grep -qF -- "$h" \
          || die "${pin} pins a CSP hash that ${LAST_TAG} did not: ${h}. Name it in a bullet under ## [Unreleased], and add it to the Cloudflare rule's script-src before installing this release (docs/CSP.md)."
        CSP_NOTE="${CSP_NOTE}  ${h}  (${pin})\n"
      fi
    done
  done
fi

# ── the section currently sitting in the root file, which moves to archive ──
PREVIOUS_CUT="$(awk '
  /^## \[Unreleased\]/ { seen_unreleased = 1; next }
  seen_unreleased && /^## \[/ { inside = 1 }
  inside { print }
' "$CHANGELOG")"

echo "cut-release"
echo "  current : ${CURRENT}"
echo "  next    : ${NEXT}  (${LEVEL})"
echo "  headline: ${HEADLINE}"
echo "  date    : ${TODAY}"
echo
if [ -n "$CSP_NOTE" ]; then
  echo "  CSP: this release pins a new inline-script hash. Add it to the Cloudflare"
  echo "  rule's script-src BEFORE installing the release (docs/CSP.md):"
  printf "$CSP_NOTE"
  echo
fi

if [ "$DRY_RUN" -eq 1 ]; then
  echo "  --dry-run: nothing written. Would edit:"
  echo "    ${STYLE_FILE}             Version: ${CURRENT} -> ${NEXT}"
    echo "    ${README_FILE}            Stable tag: ${CURRENT} -> ${NEXT}"
  echo "    ${CHANGELOG}         promote Unreleased to '## [${NEXT}] - ${TODAY} - ${HEADLINE}'"
  if [ -n "$PREVIOUS_CUT" ]; then
    echo "    ${ARCHIVE}           receive the previous cut ($(printf '%s' "$PREVIOUS_CUT" | grep -m1 -oE '^## \[[0-9.]+\]' || echo 'current section'))"
  else
    echo "    ${ARCHIVE}           (nothing to archive - root carries no previous cut)"
  fi
  echo
  echo "  Unreleased carries $(printf '%s\n' "$UNRELEASED_BODY" | grep -c '[^[:space:]]' || true) non-blank line(s)."
  exit 0
fi

# ── 1. archive receives the previous cut, newest-first under the header ──
# Done BEFORE any file is mutated: a bad archive must be diagnosed, not
# discovered halfway through a release that already rewrote style.css.
if [ -n "$PREVIOUS_CUT" ]; then
  # Never archive a section the archive already carries. Root holds the current
  # cut, the archive holds everything older, so this should be impossible - but a
  # duplicated release section is corruption nobody notices until they are
  # reading history, so it is checked rather than assumed.
  prev_heading="$(printf '%s' "$PREVIOUS_CUT" | grep -m1 -oE '^## \[[0-9.]+\]' || true)"
  if [ -n "$prev_heading" ] && grep -qF "$prev_heading" "$ARCHIVE"; then
    die "archive already contains ${prev_heading} - refusing to duplicate it. Root and archive have drifted; fix that before cutting."
  fi
  # Insert directly above the archive's newest entry so the file stays
  # newest-first. The split point is FOUND, not a hardcoded line number: the
  # preamble's length changes whenever someone edits it, and a stale constant
  # would splice a release section into the middle of a sentence.
  # `|| true` on the pipeline: under `set -euo pipefail`, a headingless
  # archive makes grep exit 1, pipefail propagates it, and set -e killed the
  # script right here — silently, before the die() below ever ran (#327).
  first_heading_line="$(grep -n -m1 -E '^## \[' "$ARCHIVE" | cut -d: -f1 || true)"
  [ -n "$first_heading_line" ] || die "no '## [' heading found in ${ARCHIVE}."
  archive_tmp="$(mktemp)"
  # #340: BSD head rejects `-n 0`; an archive whose first line is already a
  # heading has no preamble to keep.
  if [ "$first_heading_line" -gt 1 ]; then
    head -n $((first_heading_line - 1)) "$ARCHIVE" > "$archive_tmp"
  else
    : > "$archive_tmp"
  fi
  printf '%s\n\n' "$PREVIOUS_CUT" >> "$archive_tmp"
  tail -n +"$first_heading_line" "$ARCHIVE" >> "$archive_tmp"
  mv "$archive_tmp" "$ARCHIVE"
fi

# ── 2. BOTH version files, together ─────────────────────────────────────
tmp="$(mktemp)"
# `next` is an awk STATEMENT, not a usable variable name. Passing -v next=...
# breaks this substitution AND the CHANGELOG rewrite below, and --dry-run does
# not exercise either, so both looked fine until the real path ran.
awk -v cur="$CURRENT" -v nextver="$NEXT" '
  !done && /^Version:/ { sub(cur, nextver); done = 1 }
  { print }
' "$STYLE_FILE" > "$tmp" && mv "$tmp" "$STYLE_FILE"

tmp="$(mktemp)"
awk -v cur="$CURRENT" -v nextver="$NEXT" '
  !done && /^Stable tag:/ { sub(cur, nextver); done = 1 }
  { print }
' "$README_FILE" > "$tmp" && mv "$tmp" "$README_FILE"

# ── 3. root: fresh empty Unreleased, old Unreleased becomes the new cut ──
# Consolidate duplicate "### X" headings before promoting (#271). Rule 2 has
# every PR prepend its own section in its own branch, and at PR time an author
# cannot see what another open branch will add — so a release landing more than
# one PR carries "### Fixed" twice into the changelog, the archive, and the
# GitHub release notes, which are extracted from exactly this block.
body_tmp="$(mktemp)"
printf '%s\n' "$UNRELEASED_BODY" | awk -f "$ROOT/tools/lib/consolidate-changelog-sections.awk" > "$body_tmp"

tmp="$(mktemp)"
awk -v bodyfile="$body_tmp" -v nextver="$NEXT" -v today="$TODAY" -v headline="$HEADLINE" '
  /^## \[Unreleased\]/ {
    print "## [Unreleased]"
    print ""
    print "## [" nextver "] - " today " — " headline
    print ""
    while ( ( getline body_line < bodyfile ) > 0 ) { print body_line }
    close( bodyfile )
    print ""
    inside_unreleased = 1
    next
  }
  inside_unreleased && /^## \[/ { dropping_previous = 1; inside_unreleased = 0 }
  inside_unreleased { next }   # the ORIGINAL body lines: replaced by the consolidated copy above
  dropping_previous { next }
  { print }
' "$CHANGELOG" > "$tmp" && mv "$tmp" "$CHANGELOG"
rm -f "$body_tmp"

echo "  edited:"
echo "    ${STYLE_FILE}"
echo "    ${README_FILE}"
echo "    ${CHANGELOG}"
[ -n "$PREVIOUS_CUT" ] && echo "    ${ARCHIVE}"
echo
echo "  Nothing was committed. Read the diff, then:"
echo "    git add -A && git commit -m \"v${NEXT}: ${HEADLINE}\""

if [ "$DO_TAG" -eq 1 ]; then
  git tag -a "v${NEXT}" -m "v${NEXT} — ${HEADLINE}"
  echo "    tagged v${NEXT} (annotated, local). Push it with: git push origin v${NEXT}"
else
  echo "    git tag -a v${NEXT} -m \"v${NEXT} — ${HEADLINE}\" && git push origin v${NEXT}"
fi
