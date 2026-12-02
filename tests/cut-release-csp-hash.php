<?php
/**
 * Tests: cut-release.sh refuses a release whose pinned CSP hash changed
 * unless the release notes carry the new hash.
 *
 * The strict policy is a Cloudflare rule (docs/CSP.md). A release that changes
 * #sn-theme-init, or the wp-i18n line sn-copy pulls in, changes a hash the
 * rule must already list when the release is installed, or the script is
 * refused on every page. The pins (SN_THEME_INIT_SHA256, SN_COPY_I18N_CSP_SHA256)
 * keep code and hash together; this keeps the owner and the hash together.
 *
 * Run: php tests/cut-release-csp-hash.php
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

const OLD_HASH = 'sha256-AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
const NEW_HASH = 'sha256-BBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBB+/=';

function sh( $dir, $cmd ) {
	exec( 'cd ' . escapeshellarg( $dir ) . ' && ' . $cmd . ' 2>&1', $out, $code );
	return array( 'code' => $code, 'output' => implode( "\n", $out ) );
}

/** A throwaway repo tagged at OLD_HASH, then moved to $hash with $bullet under Unreleased. */
function fixture( $hash, $bullet ) {
	$dir = sys_get_temp_dir() . '/cut-release-csp-' . uniqid();
	mkdir( $dir . '/tools/lib', 0777, true );
	mkdir( $dir . '/docs/changelog', 0777, true );
	mkdir( $dir . '/inc', 0777, true );
	copy( dirname( __DIR__ ) . '/tools/cut-release.sh', $dir . '/tools/cut-release.sh' );
	copy( dirname( __DIR__ ) . '/tools/lib/consolidate-changelog-sections.awk', $dir . '/tools/lib/consolidate-changelog-sections.awk' );
	file_put_contents( $dir . '/style.css', "/*\nVersion: 2026.1.1\n*/\n" );
	file_put_contents( $dir . '/readme.txt', "Stable tag: 2026.1.1\n" );
	file_put_contents( $dir . '/CHANGELOG.md', "## [Unreleased]\n\n## [2026.1.1] - 2026-01-01 - first\n- old bullet\n" );
	file_put_contents( $dir . '/docs/changelog/archive.md', "## [2025.12.1] - 2025-12-01 - older\n- x\n" );
	file_put_contents( $dir . '/inc/dark-mode.php', "<?php\nconst SN_THEME_INIT_SHA256 = '" . OLD_HASH . "';\n" );
	file_put_contents( $dir . '/inc/sn-copy.php', "<?php\n" );
	sh( $dir, 'git init -q && git config user.email t@example.com && git config user.name T && git add -A && git commit -q -m init && git tag v2026.1.1' );
	file_put_contents( $dir . '/inc/dark-mode.php', "<?php\nconst SN_THEME_INIT_SHA256 = '" . $hash . "';\n" );
	file_put_contents( $dir . '/CHANGELOG.md', "## [Unreleased]\n- $bullet\n\n## [2026.1.1] - 2026-01-01 - first\n- old bullet\n" );
	sh( $dir, 'git add -A && git commit -q -m change' );
	return $dir;
}

$cut = 'SN_CUT_YEAR=2026 SN_CUT_MONTH=1 bash tools/cut-release.sh release "a headline"';

$d = fixture( NEW_HASH, 'the theme-init script changed' );
$r = sh( $d, $cut );
ok( 0 !== $r['code'] && false !== strpos( $r['output'], NEW_HASH ) && false !== stripos( $r['output'], 'Cloudflare' ), 'a changed pin the notes do not name is refused, and the refusal prints the new hash and says Cloudflare' );
ok( false !== strpos( (string) file_get_contents( $d . '/style.css' ), '2026.1.1' ), 'and nothing was written' );
$r = sh( $d, $cut . ' --dry-run' );
ok( 0 !== $r['code'], 'the dry run refuses too, so the number is never named over a missing note' );

$d = fixture( NEW_HASH, 'the theme-init script changed; add `' . NEW_HASH . '` to the Cloudflare rule before installing' );
$r = sh( $d, $cut );
ok( 0 === $r['code'] && false !== strpos( $r['output'], 'BEFORE' ) && false !== strpos( (string) file_get_contents( $d . '/style.css' ), '2026.1.2' ), 'with the hash in the notes the cut goes through and still says: the rule first, then the install' );

$d = fixture( OLD_HASH, 'nothing about scripts' );
$r = sh( $d, $cut );
ok( 0 === $r['code'] && false === stripos( $r['output'], 'Cloudflare' ), 'an unchanged pin cuts quietly' );

$d = fixture( NEW_HASH, 'no tag to compare with' );
sh( $d, 'git tag -d v2026.1.1' );
$r = sh( $d, $cut );
ok( 0 === $r['code'], 'a repository with no tag yet is not refused' );

echo "Result: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
