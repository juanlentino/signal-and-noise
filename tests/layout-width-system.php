<?php
/**
 * Guard: the site uses a two-track width system. Every constrained-layout width
 * in every page template sits at exactly the reading track or the wide track, and
 * theme.json declares those two as the global contentSize / wideSize. Single-column
 * prose stays at the reading track; galleries, card grids, credibility strips,
 * timelines, multi-column media and the hero use the wide track.
 *
 * Fails if an ad-hoc width (the old 600/680/700/720/800/900/1000/1100 scatter)
 * creeps back in — the whole point of the system is that there are only two.
 *
 * @since theme v9.15.2
 */

if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/' );
}

$pass = 0;
$fail = 0;
function ok( $c, $m ) {
	global $pass, $fail;
	if ( $c ) {
		++$pass;
		echo "PASS: $m\n";
	} else {
		++$fail;
		echo "FAIL: $m\n";
	}
}

$root         = __DIR__ . '/..';

// ── theme.json declares the two tracks ───────────────────────────────
// Their values of today are in tests/look-of-today.php.
$tj      = json_decode( (string) file_get_contents( "$root/theme.json" ), true );
$layout  = $tj['settings']['layout'] ?? array();
$reading = (string) ( $layout['contentSize'] ?? '' );
$wide    = (string) ( $layout['wideSize'] ?? '' );
const TRACKS = array( 'var(--wp--style--global--content-size)', 'var(--wp--style--global--wide-size)' ); // Their names.
/** The widths that the blocks of a file set. The editor writes -- as \u002d\u002d. */
function widths_in( $file ) {
	preg_match_all( '/"(?:content|wide)Size":("[^"]+")/', (string) file_get_contents( $file ), $m );
	return array_map( 'json_decode', $m[1] );
}
/** The px of a width on a screen of $vw px, with text of 16px. NAN when it holds a unit or a name that is not listed here: then every check of it is red. */
function px_at( $width, $vw ) {
	$unit  = array( 'px' => 1, 'rem' => 16, 'em' => 16, 'ch' => 8, 'vw' => $vw / 100, '%' => $vw / 100 ); // A ch is half an em, as CSS has it without a font.
	$width = str_replace( 'var(--wp--style--global--wide-size)', '(' . $GLOBALS['wide'] . ')', $width );
	$width = (string) preg_replace_callback( '/([\d.]+)(px|rem|em|ch|vw|%)/', static fn( $m ) => sprintf( '%.4F', $m[1] * $unit[ $m[2] ] ), $width );
	if ( ! preg_match( '/^((min|max|clamp|calc)?\(|[\d\s.,)*\/+-])+$/', $width ) ) { return NAN; }
	do {
		$width = (string) preg_replace_callback( '/(min|max|clamp|calc|)\(([^()]*)\)/', static function ( $m ) {
			$n = array_map( 'px_sum', explode( ',', $m[2] ) );
			return sprintf( '%.4F', match ( $m[1] ) { 'min' => min( $n ), 'max' => max( $n ), 'clamp' => max( $n[0], min( $n[1], $n[2] ) ), default => $n[0] } );
		}, $width, -1, $found );
	} while ( $found );
	return px_sum( $width );
}
/** A sum of plain numbers. CSS has a space on both sides of + and -. */
function px_sum( $sum ) {
	$sum = (string) preg_replace_callback( '/([\d.]+)\s*([*\/])\s*([\d.]+)/', static fn( $m ) => sprintf( '%.4F', '*' === $m[2] ? $m[1] * $m[3] : $m[1] / $m[3] ), trim( $sum ) );
	return (float) array_sum( preg_split( '/\s+/', (string) preg_replace( array( '/\+\s+/', '/-\s+-/', '/-\s+/' ), array( '', '', '-' ), $sum ) ) );
}
ok( 900.0 === px_at( 'clamp(40rem, 100vw - (2 * 150px), 1000px)', 1200 ) && is_nan( px_at( 'min(100px, var(--x))', 1200 ) ), 'a width is worked out, and one with an unknown name is not read as a number' );
$screens = array( 1440, 1920, 2560 );
$wider   = static fn( $a, $b ) => array() === array_filter( $screens, static fn( $vw ) => ! ( px_at( $a, $vw ) > px_at( $b, $vw ) ) );
ok( $wider( $reading, '0px' ) && $wider( $wide, $reading ), "theme.json has a reading track ($reading) and a wider one ($wide)" );

// ── The markup reads a track by its name ─────────────────────────────
// A pattern may type a width that has no name in theme.json.
$offenders = array();
foreach ( glob( "$root/{templates,parts,patterns}/*.{html,php}", GLOB_BRACE ) as $file ) {
	foreach ( widths_in( $file ) as $w ) {
		if ( str_ends_with( $file, '.php' ) ? in_array( $w, array( $reading, $wide ), true ) : ! in_array( $w, TRACKS, true ) ) {
			$offenders[] = basename( $file ) . ': ' . $w;
		}
	}
}
ok( empty( $offenders ), 'a template or part sets a width by the name of a track, and no pattern types the width of one' . ( $offenders ? ' (offenders: ' . implode( ', ', $offenders ) . ')' : '' ) );

// ── The wide-content pages actually carry the wide track ─────────────
// page-about is excluded here: its body now lives in the About Page's
// post_content (rendered via wp:post-content), not in the template file, so
// the template itself carries no contentSize override to check.
// page-about/services/music/resume are excluded here: their wide track (1400px)
// now lives in the Page post_content (moved by the pages-to-CMS flip), not in the
// template file, so the bare frame carries no contentSize override to check.
// front-page moved the same way (14.3.0): its hero is the front-page Page's
// content, and patterns/home-hero.php (the empty-Page fallback) has the wide track.
$hero = widths_in( "$root/patterns/home-hero.php" )[0] ?? '';
ok( str_starts_with( $hero, 'var(--wp--' ), "the width of the home hero is a name of theme.json, not a number ($hero)" );
ok( $wider( $hero, $reading ), "the home hero is wider than the reading track ($hero); critical.css holds it to the page track" );

// ── Prose pages keep a readable measure (no width wider than the wide
//    track, and the text-forward pages never exceed the reading track) ─
foreach ( array( 'page-contact' ) as $page ) {
	ok( array() === array_diff( widths_in( "$root/templates/$page.html" ), array( TRACKS[0] ) ), "$page (prose/form) stays on the reading track only" );
}

// ── 13.9.0: every max-width in the stylesheets is a track, a tier, or says why ──
//
// The template sweep above only sees block markup. The page containers and the
// reading measures live in assets/css, and that is where the scatter was: 1320px
// on three pages, 60rem on two, 52ch / 62ch / 48ch beside 46ch / 60ch / 72ch.
// Allowed without comment: the two tracks, the hero frame, the four measure
// tiers, 100% and none. Anything else must carry `/* not a track: <reason> */`
// on its line. @media conditions are skipped: `(max-width: 781px)` is a
// breakpoint, not a width.
echo "\nmax-width sweep over assets/css (blocks/ included)\n";
$mw_allowed = array( 'var(--wp--custom--page-track)', 'var(--wp--style--global--content-size)', 'var(--wp--custom--measure--full)', 'var(--wp--custom--measure--long)', 'var(--wp--custom--measure--medium)', 'var(--wp--custom--measure--short)', '100%', 'none' );
$mw_files   = glob( "$root/assets/css/{,blocks/}*.css", GLOB_BRACE );
ok( count( $mw_files ) > 10, 'scanned ' . count( $mw_files ) . ' stylesheets (guard: an empty glob asserts nothing)' );
$mw_seen = 0;
$mw_bad  = array();
foreach ( $mw_files as $file ) {
	$src  = (string) file_get_contents( $file );
	// Blank comments but keep the marker, so a reason that QUOTES a width is not
	// read as one, and line numbers still map to the source.
	$code = (string) preg_replace_callback( '#/\*.*?\*/#s', static function ( $m ) {
		$mk = '/* not a track:';
		return str_starts_with( $m[0], $mk ) ? $mk . preg_replace( '/[^\n]/', ' ', substr( $m[0], strlen( $mk ) ) ) : preg_replace( '/[^\n]/', ' ', $m[0] );
	}, $src );
	if ( ! preg_match_all( '/(?<![(\w-])max-width\s*:\s*([^;!}\s]+)/', $code, $mm, PREG_OFFSET_CAPTURE ) ) {
		continue;
	}
	foreach ( $mm[1] as $hit ) {
		++$mw_seen;
		$val  = $hit[0];
		$line = substr_count( $code, "\n", 0, $hit[1] ) + 1;
		$eol  = strpos( $code, "\n", $hit[1] );
		$rest = substr( $code, $hit[1], ( false === $eol ? strlen( $code ) : $eol ) - $hit[1] );
		if ( ! in_array( $val, $mw_allowed, true ) && ! str_contains( $rest, '/* not a track:' ) ) {
			$mw_bad[] = basename( $file ) . ":$line max-width: $val";
		}
	}
}
ok( $mw_seen > 20, "$mw_seen max-width declarations inspected (guard: the sweep saw real CSS, not only @media conditions)" );
foreach ( array_slice( $mw_bad, 0, 10 ) as $b ) {
	echo "   -> $b\n";
}
ok( empty( $mw_bad ), 'every max-width is a track, a measure tier, or says why it is not' . ( $mw_bad ? ' (' . count( $mw_bad ) . ')' : '' ) );

// The five page containers the brief moved, by the rule that a page earns the
// wide track only with a real multi-track grid on its own content.
$mw_pages = array(
	'notes.css'         => array( '.sn-notes-page', 'var(--wp--custom--page-track)' ),
	'uses.css'          => array( '.sn-uses-page', 'var(--wp--custom--page-track)' ),
	'now.css'           => array( '.sn-now-page', 'var(--wp--custom--page-track)' ),
	'index.css'         => array( '.sn-index-page', '60rem' ),
	'accessibility.css' => array( '.sn-a11y-page', '60rem' ),
	// The reading track (theme.json contentSize), by its token.
	'workflow.css'      => array( '.sn-workflow-page', 'var(--wp--style--global--content-size)' ),
);
foreach ( $mw_pages as $f => $pair ) {
	list( $sel, $want ) = $pair;
	$css = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( "$root/assets/css/$f" ) );
	$got = preg_match( '/' . preg_quote( $sel, '/' ) . '\s*\{[^}]*max-width:\s*([^;\s]+)/s', $css, $pm ) ? $pm[1] : '(none)';
	$where = array( '60rem' => 'its 60rem reading width', 'var(--wp--style--global--content-size)' => "the reading track ($reading)" )[ $want ] ?? 'the shared page track';
	ok( $got === $want, "$sel sits on $where ($want; got $got)" );
}

// ── Every page is centred on one frame (owner, 2026-09-22) ──
//
// 13.9.0 moved the four text pages to the left under the mark and 13.9.1/14.0.0
// did the same to /notes; on a wide screen that left an empty band on one side,
// and holding both edges meant stretching or cropping content. The owner's call:
// everything as it was, centred, with a wider shared track (1600px) so big
// screens carry less empty space. --sn-gutter stays, for the header only.
echo "\ngutter: the header's side padding\n";
$gcrit = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( "$root/assets/css/critical.css" ) );
$hdr   = (string) file_get_contents( "$root/parts/header.html" );
$hslug = preg_match( '/"padding":\{[^}]*"left":"var:preset\|spacing\|(\d+)"/', $hdr, $hs ) ? $hs[1] : '';
ok( '' !== $hslug && 1 === preg_match( '/--sn-gutter:\s*var\(--wp--preset--spacing--' . $hslug . '\)/', $gcrit ), "desktop --sn-gutter is the header part's own side padding (spacing-$hslug), not a copy of its value" );
// On a phone the space gives way to the name, about 9.3rem wide: at 320px with 32px text that is 298px.
foreach ( array( '781' => '1.25rem', '480' => 'min(1rem, 100vw - 9.5rem)' ) as $bp => $v ) {
	ok( 1 === preg_match( '/@media\s*\(max-width:\s*' . $bp . 'px\)\s*\{(?:[^{}]*\{[^{}]*\})*?[^{}]*:root\s*\{[^}]*--sn-gutter:\s*' . preg_quote( $v, '/' ) . '/s', $gcrit ), "critical.css overrides --sn-gutter to $v at $bp" . 'px' );
}
preg_match_all( '/\.wp-block-group\.sn-header\.has-background\s*\{([^}]*)\}/', $gcrit, $hr );
$typed = array_filter( $hr[1], static fn( $b ) => preg_match( '/padding-(left|right):\s*[0-9.]+(rem|px)/', $b ) );
ok( count( $hr[1] ) >= 2 && empty( $typed ), 'critical.css: every header breakpoint rule pads its sides with var(--sn-gutter), none types a number (' . count( $hr[1] ) . ' rules)' );
foreach ( array( 'uses.css' => '.sn-uses-page', 'now.css' => '.sn-now-page', 'index.css' => '.sn-index-page', 'accessibility.css' => '.sn-a11y-page', 'notes.css' => '.sn-notes-page', 'workflow.css' => '.sn-workflow-page' ) as $f => $sel ) {
	$css = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( "$root/assets/css/$f" ) );
	ok( 1 === preg_match( '/' . preg_quote( $sel, '/' ) . '\s*\{[^}]*margin:\s*0 auto\s*;/s', $css ), "$sel is centred (margin: 0 auto)" );
}
$gpad = json_decode( (string) file_get_contents( "$root/theme.json" ), true )['settings']['custom']['padPage'] ?? '';
ok( ! str_contains( $gpad, '--sn-gutter' ), "theme.json padPage has its own sides again, not the header gutter ($gpad)" );
$pcrit = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( "$root/assets/css/critical.css" ) );
ok( 1 === preg_match( '/body\.page main \.entry-content > \.is-layout-constrained > :where\(:not\(\.alignleft\):not\(\.alignright\):not\(\.alignfull\)\)\s*\{\s*max-width:\s*var\(--wp--custom--page-track\)\s*!important;/', $pcrit ), 'critical.css lifts the editor-built pages\' own 1320px to the shared track, scoped to body.page' );
ok( ! preg_match( '/body\.page[^{]*\{[^}]*margin-(left|right):\s*0/', $pcrit ), 'and never pins them left: core keeps centring them' );
// custom.pageTrack widens the frame only where the screen can afford it. It never
// gets narrower on a wider screen, and it ends at wideSize. Worked out here at real
// widths, not trusted as a string. Today's value is in tests/look-of-today.php.
$ptrack = (string) ( json_decode( (string) file_get_contents( "$root/theme.json" ), true )['settings']['custom']['pageTrack'] ?? '' );
$tracks = array_map( static fn( $vw ) => px_at( $ptrack, $vw ), $screens );
$rising = $tracks;
sort( $rising );
ok( $wider( $ptrack, $reading ) && $rising === $tracks, "custom.pageTrack is wider than the reading track and never narrower on a wider screen ($ptrack)" );
$ends = px_at( $ptrack, 5000 );
ok( abs( $ends - max( $tracks[0], px_at( $wide, 5000 ) ) ) < 1, 'and grows to wideSize on a large screen (' . var_export( $ends, true ) . ')' );

// 14.1.1: /resume uses the frame. The summary and the credentials box get a
// real gutter (core's was 10.7px), and from 1440px each entry's bullets set in
// two columns instead of one 80ch column that left a third of the row empty.
echo "\n/resume uses the frame\n";
$rcss = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( "$root/assets/css/resume.css" ) );
ok( 1 === preg_match( '/\.wp-block-columns\.sn-resume-hero-split\s*\{[^}]*column-gap:\s*var\(--wp--custom--air--[a-z]+\)/', $rcss ), 'the resume hero has an air-step gutter between summary and credentials' );
ok( 1 === preg_match( '/@media\s*\(min-width:\s*1440px\)\s*\{\s*\.sn-resume-list\s*\{[^}]*columns:\s*2;[^}]*\}\s*\.sn-resume-list li\s*\{[^}]*max-width:\s*none;[^}]*break-inside:\s*avoid;/s', $rcss ), 'from 1440px each entry\'s bullets set in two columns, items never split' );

// 14.1.2: the home hero sits on the shared page frame, so its headline starts on
// the same edge as every other page (it had its own 1100px: 110px further in at
// 1440, 250px at 2000).
ok( 1 === preg_match( '/\.sn-hero-inner\s*\{[^}]*max-width:\s*var\(--wp--custom--page-track\)\s*;/', $gcrit ), 'critical.css: the home hero is on the shared page frame' );

// 14.1.2: the hero's vertical rhythm comes from the air scale, in critical.css.
$hc = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( "$root/assets/css/critical.css" ) );
ok( 1 === preg_match( '/\.sn-hero-inner > \.sn-hero-subtitle\s*\{[^}]*margin-top:\s*var\(--wp--custom--air--xs\)\s*!important/', $hc ), 'hero: headline to subtitle is air--xs' );
ok( 1 === preg_match( '/\.sn-hero-inner > \.sn-hero-accent\s*\{[^}]*margin:\s*var\(--wp--custom--air--sm\) 0\s*!important/', $hc ), 'hero: the line has air--sm above and below' );
// In the block editor the line's HTML block sits in boxes of the editor's own, so
// the child selector above does not reach it there. The line's own rule does.
$lay = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( "$root/assets/css/layout.css" ) );
ok( 1 === preg_match( '/(?:^|\})\s*\.sn-hero-accent\s*\{[^}]*margin:\s*var\(--wp--custom--air--sm\) 0;/', $lay ), 'hero: the line has the same space in the block editor' );

echo "Result: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
