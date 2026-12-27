<?php
/**
 * Standalone test: the header's brand.
 *
 * 13.5.0 replaced a broken uploads-hosted logo with the JL mark inlined as
 * SVG. 14.0.0 (owner, 2026-09-22): the page carries the WORDMARK, the name
 * as live text in Bebas, and the JL monogram stays the favicon and OG image.
 * These pins hold: no image and no uploads dependency, one ink token, a
 * box with the old mark's heights so the header offsets hold, a home link
 * with one accessible name, and the brand once per page.
 *
 * Run: php tests/brand-mark.php
 * @since Unreleased
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

$root   = dirname( __DIR__ );
$header = (string) file_get_contents( $root . '/parts/header.html' );

echo "brand-mark — the header wordmark\n\nGroup 1: the header carries the wordmark as live text\n";
ok( false !== strpos( $header, '<!-- wp:site-title {"level":0,"isLink":true,"className":"sn-logo-link"} /-->' ) && false === strpos( $header, 'wp:html' ),
	'the logo is core/site-title (a P wrapper, the name from Settings, the link from home_url), not a hand-written anchor; tests/site-title-logo.php pins its link' );
ok( false === strpos( $header, '<svg' ) && false === strpos( $header, 'jl-mark' ), 'the header carries no SVG and no monogram: the page brand is the wordmark' );
ok( false === strpos( $header, '<img' ) && false === strpos( $header, 'wp-content/uploads' ), 'no <img> and no uploads URL remain in the header' );
// The monogram lives on off the page: favicon, touch icon, OG image.
foreach ( array( 'favicon.svg', 'favicon.ico', 'apple-touch-icon.png', 'og-image.png', 'jl-mark.svg' ) as $f ) {
	ok( is_file( $root . "/assets/brand/$f" ), "assets/brand/$f still ships (the JL monogram stays the icon and OG image)" );
}

echo "\nGroup 2: nothing in the theme references the dead attachment\n";
$hits = array();
foreach ( array( 'parts', 'templates', 'patterns', 'blocks', 'inc', 'assets/css', 'assets/js', 'styles' ) as $dir ) {
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/' . $dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $it as $f ) {
		if ( false !== strpos( (string) file_get_contents( (string) $f ), 'cropped-jl_logo' ) ) { $hits[] = substr( (string) $f, strlen( $root ) + 1 ); }
	}
}
ok( empty( $hits ), 'zero references to cropped-jl_logo-min-150x150.webp' . ( $hits ? ': ' . implode( ', ', $hits ) : '' ) );

echo "\nGroup 3: the wordmark's face, size and ink\n";
$heights = array(); $widths = array();
foreach ( array( 'critical', 'layout', 'responsive' ) as $css ) {
	$src = (string) file_get_contents( $root . "/assets/css/$css.css" );
	preg_match_all( '/\.sn-wordmark\s*\{([^}]*)\}/s', $src, $m );
	foreach ( $m[1] as $body ) {
		if ( preg_match( '/height:\s*(\d+)px/', $body, $h ) ) { $heights[] = (int) $h[1]; }
		if ( preg_match( '/\bwidth:\s*(\d+)px/', $body ) ) { $widths[] = $css; }
	}
}
ok( 3 === count( $heights ), 'the wordmark box has one explicit height at every breakpoint (' . count( $heights ) . ' found)' );
ok( empty( $widths ), 'no fixed pixel width: the name sets its own width' );
$crit = (string) file_get_contents( $root . '/assets/css/critical.css' );
$wm   = preg_match( '/\.sn-wordmark\s*\{([^}]*)\}/s', $crit, $wb ) ? $wb[1] : '';
// The name keeps its font when a redesign changes the heading font: it reads a name of
// its own, and that name holds the font docs/BRAND.md gives the wordmark. A look's list
// of fonts takes the place of theme.json's list, so each list has to load the font file.
$first = static fn( $stack ) => trim( strtok( (string) $stack, ',' ), " '\"" );
$fonts = static fn( $file ) => json_decode( (string) file_get_contents( $file ), true )['settings']['typography']['fontFamilies'] ?? null;
$brand = $first( json_decode( (string) file_get_contents( $root . '/theme.json' ), true )['settings']['custom']['fontFamily']['brand'] ?? '' );
preg_match( '/^Wordmark: ([^,]+),/m', (string) file_get_contents( $root . '/docs/BRAND.md' ), $doc );
ok( str_contains( $wm, 'font-family: var(--wp--custom--font-family--brand)' ), 'the wordmark reads the brand font, not the heading font' );
ok( '' !== $brand && $brand === ( $doc[1] ?? null ), "the brand font in theme.json is the wordmark's font in docs/BRAND.md ($brand)" );
foreach ( array_filter( array_merge( array( $root . '/theme.json' ), glob( $root . '/styles/{,*/}*.json', GLOB_BRACE ) ), $fonts ) as $file ) {
	$loads = array_filter( $fonts( $file ), static fn( $row ) => $brand === $first( $row['fontFamily'] ) && ! empty( $row['fontFace'] ) );
	ok( array() !== $loads, basename( $file ) . " loads the brand font: one row of its fontFamilies is $brand with its files" );
}
$custom = json_decode( (string) file_get_contents( $root . '/theme.json' ), true )['settings']['custom'];
preg_match( '/^Wordmark: [^,]+, (\w+), one line/m', (string) file_get_contents( $root . '/docs/BRAND.md' ), $case );
ok( str_contains( $wm, 'text-transform: var(--wp--custom--text-case--brand);' ) && isset( $case[1] ) && $case[1] === ( $custom['text-case']['brand'] ?? null ) && 1 === preg_match( '/white-space:\s*nowrap/', $wm ), 'text-case.brand is the letter case that docs/BRAND.md gives the wordmark (' . ( $case[1] ?? 'none' ) . '), on one line' );
$size = $custom['fontSize']['brand'] ?? '';
ok( str_contains( $wm, 'font-size: var(--wp--custom--font-size--brand);' ) && str_contains( (string) file_get_contents( $root . '/docs/BRAND.md' ), "size `$size`" ), "the size is fontSize.brand, the size that docs/BRAND.md gives ($size)" );
$fs = preg_match( '/^clamp\(\s*([0-9.]+)rem\s*,\s*[0-9.]+vw\s*,\s*([0-9.]+)rem\s*\)$/', $size, $fz ) ? array( (float) $fz[1] * 16, (float) $fz[2] * 16 ) : null;
ok( null !== $fs && $fs[0] >= 32 && $fs[1] <= 2.5 * $fs[0], 'the size is one clamp() with a 32px floor that keeps max within 2.5x min (zoom, WCAG 1.4.4): ' . ( $fs ? "{$fs[0]}-{$fs[1]}px" : 'none' ) );
ok( 1 === preg_match( '/color:\s*var\(--wp--preset--color--bone\)/', $wm ), 'the ink is the bone token (flipped by the dark layer)' );
ok( false === strpos( $crit, 'data-theme="dark"] .sn-wordmark' ), 'no second dark-mode rule for the wordmark: the token layer already does it' );

echo "\nGroup 4: the corner of a button\n";
$tj = json_decode( (string) file_get_contents( $root . '/theme.json' ), true );
ok( 'var(--wp--custom--radius--control)' === ( $tj['styles']['elements']['button']['border']['radius'] ?? '' ), 'theme.json: a button reads the corner of a control' );

echo "\nGroup 5: the header mark's heights and the offsets keyed to them\n";
$crit = (string) file_get_contents( $root . '/assets/css/critical.css' );
$rem  = 16;
// header = 2 * (the part's block padding) + 2 * (link clear space) + mark; body offset keeps a 14px gap.
// The block padding is READ from parts/header.html and resolved through theme.json's
// spacing scale, never written here as a number: 13.7.1 changed it (0.44rem to 1rem)
// and a literal would have pinned the old header as correct.
/** A length in rem on a screen of $wide px: one length, a sum, or a clamp() of three. */
function bm_rem( $size, $wide = 1280 ) {
	$one = static fn( $sum ) => array_sum( array_map( static fn( $t ) => (float) $t * ( str_contains( $t, 'vw' ) ? $wide / 1600 : ( str_contains( $t, 'px' ) ? 1 / 16 : 1 ) ), explode( '+', $sum ) ) );
	return preg_match( '/^clamp\(([^,()]+),([^,()]+),([^,()]+)\)$/', $size, $m ) ? max( $one( $m[1] ), min( $one( $m[2] ), $one( $m[3] ) ) ) : $one( $size );
}
$tj_sp  = array();
foreach ( (array) ( json_decode( (string) file_get_contents( $root . '/theme.json' ), true )['settings']['spacing']['spacingSizes'] ?? array() ) as $sz ) {
	$tj_sp[ (string) $sz['slug'] ] = bm_rem( (string) $sz['size'] );
}
$hdr_part = (string) file_get_contents( $root . '/parts/header.html' );
preg_match( '/"padding":\{"top":"var:preset\|spacing\|(\d+)"/', $hdr_part, $vp );
$vpad = isset( $vp[1], $tj_sp[ $vp[1] ] ) ? $tj_sp[ $vp[1] ] * $rem : 0;
ok( $vpad > 0, sprintf( 'the header part\'s vertical padding resolves through theme.json (spacing-%s = %.1fpx)', $vp[1] ?? '?', $vpad ) );
preg_match( '/\.sn-logo-link\s*\{[^}]*padding-block:\s*([0-9.]+)rem/s', $crit, $pb );
ok( isset( $pb[1] ), 'the home link carries clear-space padding' );
$clear = isset( $pb[1] ) ? (float) $pb[1] * $rem : 0;
preg_match( '/\.sn-wordmark\s*\{[^}]*height:\s*(\d+)px/s', $crit, $mh );
$mark = (int) ( $mh[1] ?? 0 );
ok( 64 === $mark, "desktop wordmark box is 64px, the old mark's height, so the header does not move (got {$mark})" );
$header_h = 2 * $vpad + 2 * $clear + $mark;
// 13.8.0: the body offset is --sn-chrome-top; its first definition is the base :root.
/** The px of a room for a bar: a length as bm_rem() reads it, or a number plus twice the change of the step that pads the bar. 0 for another form. */
function bm_room( $value, $slug, $step, $wide = 1280 ) {
	$sum = '[\d.]+(?:px|rem|vw)(?: \+ [\d.]+(?:px|rem|vw))*';
	if ( preg_match( "/^(?:$sum|calc\(($sum)\)|clamp\($sum, ?$sum, ?$sum\))$/", $value, $m ) ) { return 16 * bm_rem( $m[1] ?? $value, $wide ); }
	$own = '/^calc\((\d+)px \+ 2 \* \(var\(--wp--preset--spacing--' . $slug . '\) - ([\d.]+)rem\)\)$/';
	return preg_match( $own, $value, $m ) ? $m[1] + 2 * ( $step - (float) $m[2] ) * 16 : 0;
}
preg_match( '/--sn-chrome-top:\s*([^;]+);/', $crit, $bp );
$room = bm_room( $bp[1] ?? '', $vp[1] ?? '', $vpad / $rem );
ok( (int) round( $room ) === (int) round( $header_h + 14 ), sprintf( 'the desktop body offset --sn-chrome-top (%.0f) = header %.0f + 14px gap', $room, $header_h ) );
$bigger = bm_room( $bp[1] ?? '', $vp[1] ?? '', $vpad / $rem + 1 );
ok( (int) round( $bigger ) === (int) round( $header_h + 2 * $rem + 14 ), sprintf( 'with that step 1rem larger the gap is the same (%.0f for a header of %.0f)', $bigger, $header_h + 2 * $rem ) );
$foot = preg_match( '/"padding":\{"top":"var:preset\|spacing\|(\d+)"/', (string) file_get_contents( $root . '/parts/footer.html' ), $fp ) ? $fp[1] : '';
preg_match( '/--sn-chrome-bottom:\s*([^;]+);/', $crit, $bb );
$steps = array_map( static fn( $more ) => bm_room( $bb[1] ?? '', $foot, ( $tj_sp[ $foot ] ?? 0 ) + $more ), array( 0, 1 ) );
ok( $steps[0] >= 44 + 2 * ( $tj_sp[ $foot ] ?? 0 ) * $rem && 2.0 * $rem === round( $steps[1] - $steps[0], 3 ), sprintf( 'the room of the bottom bar (%.0f) holds its 44px icons and its padding, and follows the step of that padding', $steps[0] ) );
$base = (string) file_get_contents( $root . '/assets/css/base.css' );
ok( 1 === preg_match( '/scroll-padding-top:\s*calc\(var\(--sn-chrome-top\)\s*\+\s*16px\)/', $base ), 'scroll-padding-top stays 16px past the body offset (it reads the variable)' );


echo "\nGroup 7: at every breakpoint the body pads for the WHOLE header\n";
// Found live on 2026-09-22: at 375px the header was 69px tall and the body padded 65, so
// the header covered the top of every page on phones. Group 5 only checks desktop; this
// walks each context. Header = 2 * vertical padding (the breakpoint's override, else the
// part's) + 2 * clear space + that breakpoint's wordmark box height. The room is a name of
// settings.custom.room, with the values of theme.json and then of each look that sets one.
// A room that grows with the screen is measured where it is smallest: the narrowest screen
// of that breakpoint.
function bm_contexts( $css ) {
	$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	$out = array( 'base' => $css );
	if ( preg_match_all( '/@media\s*\(max-width:\s*(\d+)px\)\s*\{/', $css, $m, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m[0] as $k => $hit ) {
			$start = $hit[1] + strlen( $hit[0] );
			for ( $i = $start, $d = 1; $i < strlen( $css ) && $d > 0; $i++ ) {
				$d += ( '{' === $css[ $i ] ) - ( '}' === $css[ $i ] );
			}
			$out[ $m[1][ $k ][0] ] = ( $out[ $m[1][ $k ][0] ] ?? '' ) . substr( $css, $start, $i - $start );
		}
	}
	return $out;
}
$ctx     = bm_contexts( $crit );
$checked = 0;
$rooms   = array( 'theme.json' => $tj['settings']['custom']['room'] );
foreach ( glob( $root . '/styles/*.json' ) as $file ) {
	$set = json_decode( (string) file_get_contents( $file ), true )['settings']['custom']['room'] ?? null;
	if ( $set ) { $rooms[ basename( $file ) ] = array_merge( $rooms['theme.json'], $set ); }
}
foreach ( array( 'base' => 782, '781' => 481, '480' => 320 ) as $bp => $wide ) {
	$chunk = $ctx[ $bp ] ?? '';
	if ( 'base' === $bp ) {
		$chunk = (string) preg_replace( '/@media[^{]*\{(?:[^{}]*\{[^{}]*\})*[^{}]*\}/s', '', $chunk );
	}
	$bmark = preg_match( '/\.sn-wordmark\s*\{[^}]*height:\s*(\d+)px/s', $chunk, $mm ) ? (int) $mm[1] : null;
	$bpad  = preg_match( '/:root\s*\{[^}]*--sn-chrome-top:\s*([^;]+);/s', $chunk, $pp ) ? $pp[1] : null;
	$bv    = preg_match( '/\.sn-header[^{]*\{[^}]*padding-top:\s*([0-9.]+)rem\s*!important/s', $chunk, $vv ) ? (float) $vv[1] * $rem : $vpad;
	if ( null === $bmark || null === $bpad ) {
		continue;
	}
	++$checked;
	$hh = 2 * $bv + 2 * $clear + $bmark;
	foreach ( $rooms as $file => $set ) {
		$value = (string) preg_replace_callback( '/^var\(--wp--custom--room--([a-z]+)-([a-z]+)\)$/', static fn( $m ) => $set[ $m[1] . ucfirst( $m[2] ) ] ?? $m[0], $bpad );
		$px    = (int) round( bm_room( $value, $vp[1] ?? '', $vpad / $rem, $wide ) );
		if ( ! $px ) {
			ok( false, "$file [$bp] this test cannot read the room $value: write a length, a sum or a clamp() in px, rem and vw" );
			continue;
		}
		ok( $px >= $hh, sprintf( '%s [%s] body pads %dpx for a %.0fpx header (%.1f padding x2 + %.0f clear + %dpx box)%s', $file, $bp, $px, $hh, $bv, 2 * $clear, $bmark, $px >= $hh ? '' : ' -- the header covers the top of the page' ) );
	}
}
ok( 3 === $checked, "all three breakpoints were measured (got {$checked}; fewer would pass vacuously)" );

echo "\nGroup 6: the brand appears once, top-left\n";
// Owner, 2026-09-22: the brand top-left already signs the page, and a second
// version of it bottom-left (13.6.0's stamp + wordmark + descriptor lockup) read
// as repetition, not as a signature. The footer carries no brand mark; its
// left edge belongs to the social links again, as it did before 13.6.0.
$footer = (string) file_get_contents( $root . '/parts/footer.html' );
ok( ! str_contains( $footer, 'footer-signature' ) && ! str_contains( $footer, 'jl-mark' ) && ! str_contains( $footer, 'jl-stamp' ), 'the footer part carries no brand mark, stamp or signature block' );
$first_block = preg_match( '/<div class="wp-block-group sn-footer[^>]*>\s*(?:<!--(?! wp:).*?-->\s*)*<!-- wp:([a-z0-9\/-]+)/s', $footer, $fb ) ? $fb[1] : '';
ok( 'social-links' === $first_block, "the social links are the footer's first block, so they sit at its left edge (got: {$first_block})" );
ok( ! is_dir( $root . '/blocks/footer-signature' ), 'the signature block is deleted, not just unplaced (a registered, unused block still shows in the inserter)' );
$mark_count = substr_count( (string) file_get_contents( $root . '/parts/header.html' ), 'wp:site-title' );
ok( 1 === $mark_count, "the header places the wordmark exactly once (got {$mark_count})" );
ok( ! str_contains( $footer, 'sn-wordmark' ), 'the footer carries no wordmark' );
// The wordmark is ~160px wider than the monogram. Core shows the full nav from
// 600px; beside it the header wrapped to two rows from 601 to 780. The
// hamburger runs to the theme's own 781px breakpoint instead; to 899px since
// 2026-10-16, when the EN | ES switch wrapped the header again from 782 to 899.
ok( 1 === preg_match( '/@media\s*\(min-width:\s*600px\)\s*and\s*\(max-width:\s*899px\)\s*\{\s*\.sn-header \.wp-block-navigation__responsive-container-open[^{]*\{\s*display:\s*flex;\s*\}\s*\.sn-header \.wp-block-navigation__responsive-container:not\(\.hidden-by-default\):not\(\.is-menu-open\)\s*\{\s*display:\s*none;/s', $crit ), 'critical.css shows the hamburger and hides the inline nav from 600 to 899px, so the header stays one row beside the wordmark and EN | ES' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
