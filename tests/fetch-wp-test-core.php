<?php
/**
 * Runs tools/fetch-wp-test-core.sh against a small local copy of the repository
 * it reads (no network): the files arrive in the folder given, byte for byte,
 * at the version of WP_REF, and a version that does not exist is an error.
 */

if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}

$pass = 0;
$fail = 0;
function ok( $cond, $label ) {
	global $pass, $fail;
	$cond ? $pass++ : $fail++;
	echo ( $cond ? 'PASS: ' : 'FAIL: ' ) . $label . "\n";
}

$files = array(
	'assets/script-loader-packages.php',
	'class-wp-dependencies.php',
	'class-wp-dependency.php',
	'class-wp-scripts.php',
	'class-wp-speculation-rules.php',
	'class-wp-token-map.php',
	'class-wp-url-pattern-prefixer.php',
	'feed.php',
	'functions.wp-scripts.php',
	'html-api/class-wp-html-attribute-token.php',
	'html-api/class-wp-html-decoder.php',
	'html-api/class-wp-html-span.php',
	'html-api/class-wp-html-tag-processor.php',
	'html-api/class-wp-html-text-replacement.php',
	'html-api/html5-named-character-references.php',
	'interactivity-api/class-wp-interactivity-api-directives-processor.php',
	'interactivity-api/class-wp-interactivity-api.php',
	'interactivity-api/interactivity-api.php',
	'script-loader.php',
	'speculative-loading.php',
);

$tmp = sys_get_temp_dir() . '/sn-fetch-core-' . bin2hex( random_bytes( 4 ) );
$src = "$tmp/origin/src/wp-includes";
foreach ( array_merge( $files, array( 'not-asked-for.php' ) ) as $f ) {
	is_dir( dirname( "$src/$f" ) ) || mkdir( dirname( "$src/$f" ), 0777, true );
	file_put_contents( "$src/$f", "<?php // version one of $f\r\n" );
}
$git = 'git -C ' . escapeshellarg( "$tmp/origin" ) . ' -c user.name=t -c user.email=t@example.org -c core.autocrlf=false -c commit.gpgsign=false -c tag.gpgsign=false ';
exec( "$git init -q && $git add . && $git commit -qm one && $git tag 1.0.0 && $git config uploadpack.allowFilter true && $git config uploadpack.allowAnySHA1InWant true 2>&1", $o, $made );
file_put_contents( "$src/feed.php", "<?php // version two\n" );
exec( "$git commit -qam two 2>&1" );

// The address of the repository leads to the local copy, for this HOME only.
mkdir( "$tmp/home" );
file_put_contents( "$tmp/home/.gitconfig", "[url \"file://$tmp/origin\"]\n\tinsteadOf = https://github.com/WordPress/wordpress-develop.git\n" );
$run = function ( $ref, $dest ) use ( $tmp ) {
	$out = array();
	exec( 'HOME=' . escapeshellarg( "$tmp/home" ) . " TMPDIR=" . escapeshellarg( $tmp ) . " WP_REF=$ref bash " . escapeshellarg( dirname( __DIR__ ) . '/tools/fetch-wp-test-core.sh' ) . ' ' . escapeshellarg( $dest ) . ' 2>&1', $out, $code );
	return array( $code, (string) end( $out ) );
};
$found = function ( $dir ) {
	$list = array();
	if ( is_dir( $dir ) ) {
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $f ) {
			$list[] = substr( $f->getPathname(), strlen( $dir ) + 1 );
		}
	}
	sort( $list );
	return $list;
};

ok( 0 === $made, 'the local repository is made' );
list( $code, $last ) = $run( '1.0.0', "$tmp/out" );
ok( 0 === $code, 'the script ends well for a version that exists' );
ok( $files === $found( "$tmp/out" ), 'the folder holds the 20 files and nothing else' );
$same = array_filter( $files, fn( $f ) => is_file( "$tmp/out/$f" ) && "<?php // version one of $f\r\n" === file_get_contents( "$tmp/out/$f" ) );
ok( count( $files ) === count( $same ), 'every file is the one of WP_REF, byte for byte' );
ok( "Fetched WordPress 1.0.0 test core into $tmp/out. Set SNT_WP_HTML_API=$tmp/out/html-api" === $last, 'the last line names the version and the folder of the HTML API' );
list( $code, $last ) = $run( '9.9.9', "$tmp/none" );
ok( 0 !== $code && 0 !== strpos( $last, 'Fetched' ), 'a version that does not exist is an error' );
ok( array() === $found( "$tmp/none" ), 'and leaves no file behind' );
ok( 2 === count( glob( "$tmp/wp-core.*", GLOB_ONLYDIR ) ), 'each run makes its repository in the folder of TMPDIR' );

foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $tmp, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) as $f ) {
	$f->isDir() && ! $f->isLink() ? rmdir( $f->getPathname() ) : unlink( $f->getPathname() );
}
rmdir( $tmp );

echo "\nResult: $pass passed, $fail failed\n";
exit( $fail > 0 ? 1 : 0 );
