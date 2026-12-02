<?php
/**
 * Tests: the theme prints no inline script the strict CSP does not know.
 *
 * The edge policy (docs/CSP.md) allows inline scripts by hash only. The two
 * the theme is answerable for have their hashes pinned (tests/theme-init-csp-hash.php,
 * tests/sn-copy-csp-hash.php), but nothing stopped a NEW one: a
 * wp_add_inline_script() or a literal <script> ships, every page logs a
 * violation, the feature silently does not run, and the plugin's csp_hashes
 * watch says so a day later. This suite reads the source and fails on any
 * inline script, or inline event handler, that is not on the list below.
 * Adding to the list is the moment to hash it and tell the owner.
 *
 * Run: php tests/csp-inline-inventory.php
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

/** file => how many inline-script calls it may make, and why each is safe. */
const SN_CSP_INLINE_ALLOWED = array(
	'inc/dark-mode.php'       => 1, // #sn-theme-init, hash pinned as SN_THEME_INIT_SHA256.
	'inc/beacon.php'          => 1, // a JSON island (type application/json): runs nothing.
	'inc/command-palette.php' => 1, // a JSON island, the same.
);

/**
 * Inline-script calls and literal tags in one file's code, comments removed.
 *
 * @param string $file Absolute path.
 * @return array{calls:int,json:int,tags:int,handlers:int}
 */
function sn_csp_scan( $file ) {
	$src = (string) file_get_contents( $file );
	if ( '.php' === substr( $file, -4 ) ) {
		$code = '';
		foreach ( token_get_all( $src ) as $t ) {
			if ( is_array( $t ) && in_array( $t[0], array( T_COMMENT, T_DOC_COMMENT ), true ) ) {
				continue;
			}
			$code .= is_array( $t ) ? $t[1] : $t;
		}
		$src = $code;
	}
	$tags = 0;
	if ( preg_match_all( '#<script\b([^>]*)>#i', $src, $m ) ) {
		foreach ( $m[1] as $attrs ) {
			$data = preg_match( '#type=["\']application/(ld\+)?json["\']#i', $attrs );
			if ( false === stripos( $attrs, 'src=' ) && ! $data ) {
				$tags++;
			}
		}
	}
	return array(
		'calls'    => preg_match_all( '/\b(wp_add_inline_script|wp_print_inline_script_tag|wp_get_inline_script_tag|wp_localize_script|wp_script_add_data|wp_set_script_translations|add_inline_script)\s*\(/', $src ),
		'json'     => preg_match_all( '/wp_get_inline_script_tag\s*\([^;]*[\'"]type[\'"]\s*=>\s*[\'"]application\/json[\'"]/s', $src ),
		'tags'     => $tags,
		'handlers' => preg_match_all( '/<[a-z][^<>]*\son[a-z]+\s*=/i', $src ),
	);
}

$root  = dirname( __DIR__ );
$files = array();
$it    = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
foreach ( $it as $f ) {
	$rel = substr( $f->getPathname(), strlen( $root ) + 1 );
	if ( preg_match( '#^(vendor|tests|tools|docs|node_modules|_claude|\.git|Claude outputs)/#', $rel ) || ! preg_match( '/\.(php|html)$/', $rel ) ) {
		continue;
	}
	$files[ $rel ] = sn_csp_scan( $f->getPathname() );
}
ok( count( $files ) > 100, 'the scan read the theme (' . count( $files ) . ' PHP and HTML files), not an empty tree' );

$unknown = array();
foreach ( $files as $rel => $n ) {
	$allowed = SN_CSP_INLINE_ALLOWED[ $rel ] ?? 0;
	if ( $n['calls'] > $allowed ) {
		$unknown[] = "$rel: {$n['calls']} inline-script call(s), $allowed allowed";
	}
	if ( $n['tags'] > 0 ) {
		$unknown[] = "$rel: a literal inline <script>";
	}
	if ( $n['handlers'] > 0 ) {
		$unknown[] = "$rel: an inline event handler (on...=)";
	}
}
ok( array() === $unknown, 'no inline script or handler outside the list' . ( $unknown ? ":\n  " . implode( "\n  ", $unknown ) . "\n  Move it to a file, or a JSON island; if it must stay inline, pin its hash, add it to docs/CSP.md and this list, and say in the CHANGELOG that the Cloudflare rule needs it BEFORE the release is installed." : '' ) );

foreach ( SN_CSP_INLINE_ALLOWED as $rel => $allowed ) {
	ok( $allowed === ( $files[ $rel ]['calls'] ?? -1 ), "$rel still makes the $allowed call the list names (a stale entry is a blank check)" );
}
foreach ( array( 'inc/beacon.php', 'inc/command-palette.php' ) as $rel ) {
	ok( 1 === ( $files[ $rel ]['json'] ?? 0 ), "$rel prints a JSON island: type application/json, so the browser runs nothing" );
}

echo "Result: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
