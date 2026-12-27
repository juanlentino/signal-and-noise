<?php
/**
 * Standalone structural test for the forced-colors / prefers-contrast a11y block
 * in assets/css/base.css (v10.20.0).
 *
 * The brutalist black-on-white base is already maximal contrast, so the block's
 * job is narrow: keep the keyboard focus ring visible (custom outline colours get
 * remapped under Windows High Contrast Mode — pin a system colour) and preserve
 * the reading-dial needle (it conveys position via colour). This guards that the
 * block ships and targets those exact elements.
 *
 * @since theme v10.20.0
 */

if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

$pass = 0; $fail = 0;
function ok( $cond, $msg ) { global $pass, $fail; if ( $cond ) { $pass++; echo "PASS: $msg\n"; } else { $fail++; echo "FAIL: $msg\n"; } }

$css = (string) file_get_contents( __DIR__ . '/../assets/css/base.css' );

// --- forced-colors: active (Windows High Contrast Mode) ---
$pos = strpos( $css, '@media (forced-colors: active)' );
ok( false !== $pos, 'base.css has a forced-colors: active block (Windows High Contrast Mode)' );
$fc = false !== $pos ? substr( $css, $pos ) : '';
ok( strpos( $fc, ':focus-visible' ) !== false, 'forced-colors block keeps :focus-visible rings (keyboard focus stays visible)' );
ok( preg_match( '/outline:[^;}]*(Highlight|CanvasText)/', $fc ) === 1, 'focus ring pins to a system colour (Highlight/CanvasText), not a remapped custom colour' );
ok( strpos( $fc, '.sn-article-dial__needle' ) !== false, 'forced-colors block preserves the reading-dial needle (colour-conveyed UI; the progress bar it replaced, 2026-10)' );

// --- the theme button and the language switch: a fill is their sign, and this mode takes fills away ---
$chrome = (string) file_get_contents( __DIR__ . '/../assets/css/components-18-chrome-icons-lang.css' );
$chrome = preg_match( '/@media\s*\(forced-colors:\s*active\)\s*(\{(?:[^{}]++|(?1))*\})/', $chrome, $m ) ? $m[1] : '';
ok( preg_match( '/\.sn-lang-switch__seg:focus-visible,\s*\.sn-theme-toggle:focus-visible\s*\{[^}]*outline:\s*3px solid Highlight;/', $chrome ) === 1, 'the language link and the theme button show keyboard focus with an outline in a system color' );
ok( preg_match( '/\.sn-lang-switch__seg\.is-current\s*\{(?=[^}]*forced-color-adjust:\s*none;)(?=[^}]*background:\s*CanvasText;)[^}]*(?<![\w-])color:\s*Canvas;/', $chrome ) === 1, 'the current language stays filled, in system colors' );
ok( preg_match( '/\.sn-theme-toggle__dot\s*\{(?=[^}]*forced-color-adjust:\s*none;)[^}]*background:\s*ButtonText;/', $chrome ) === 1, 'the square of the theme button stays filled on the light side' );
ok( strpos( $chrome, 'aria-pressed' ) === false, 'and nothing here fills it on the dark side' );

// --- selected text ---
$critical = (string) file_get_contents( __DIR__ . '/../assets/css/critical.css' );
ok( preg_match( '/\n::selection\s*\{(?=[^}]*background:\s*var\(--wp--custom--color--accent-fill\);)[^}]*(?<![\w-])fill:\s*var\(--wp--custom--color--accent-fill-text\);/', $critical ) === 1, 'selected text of a drawing, which has a fill and not a color, takes the text color of the selection' );

// --- prefers-contrast: more ---
ok( strpos( $css, '@media (prefers-contrast: more)' ) !== false, 'base.css has a prefers-contrast: more block' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
