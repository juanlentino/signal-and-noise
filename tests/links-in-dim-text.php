<?php
/**
 * Guard: a link in rust (dim) text is underlined at rest. theme.json can mark
 * links by color alone; against rust that is under 3:1, so these links
 * vanish until hovered (WCAG 1.4.1, sitewide audit 2026-10-06).
 * Run: php tests/links-in-dim-text.php
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }
$css = (string) file_get_contents( dirname( __DIR__ ) . '/assets/css/critical.css' );
ok( 1 === preg_match( '/p\.has-rust-color a:not\(\.wp-element-button\),\s*\.sn-sidenote a:not\(\.wp-element-button\),\s*\.sn-correction a:not\(\.wp-element-button\),\s*\.sn-resume-rail a:not\(\.wp-element-button\)\s*\{\s*text-decoration-line: underline;/', $css ), 'links in rust paragraphs, sidenotes, corrections and the resume rail are underlined at rest' );
$theme = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/theme.json' ), true );
ok( in_array( $theme['styles']['elements']['link']['typography']['textDecoration'] ?? '', array( 'none', 'underline' ), true ), 'theme.json says whether every link is underlined at rest. The rule above holds for both' );
preg_match( '/\n(\.wp-block-post-content p:not\([^{]*?a:not\([^{:]*\)) \{([^}]*)\}/', (string) file_get_contents( dirname( __DIR__ ) . '/assets/css/article.css' ), $m );
ok( isset( $m[2] ) && str_contains( $m[2], 'text-decoration-line: underline;' ) && str_contains( $m[2], 'text-decoration-color: var(--wp--custom--color--link-line);' ), 'a link in a paragraph is underlined at rest in color.link-line, so a look can show the line' );
ok( isset( $m[1] ) && str_contains( $m[1], '.sn-correction' ), 'and that rule leaves a correction out, so its line keeps the color of the link' );
ok( false === strpos( $css, "\n.has-rust-color a" ), 'not every rust element: the frontmatter tag list (a rust post-terms block) stays bare (Codex on #501)' );
echo "Result: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
