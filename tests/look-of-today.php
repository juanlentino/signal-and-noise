<?php
/**
 * The look of today, in one place: the values of theme.json that give the site its
 * colors, its fonts and its shape, and the colors of the looks in styles/. The other suites check rules and pass with any readable look.
 * One more holds values: fluid-type-presets.php, for the sizes that grow with the screen.
 *
 * A red line here means the look changed. When that is wanted, change it here too.
 *
 * Run: php tests/look-of-today.php
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

$today = array(
	'palette'       => array( 'void' => '#ffffff', 'asphalt' => '#f5f5f5', 'concrete' => '#d9d9d9', 'rust' => '#666666', 'bone' => '#000000', 'blood' => '#e00404', 'signal' => '#ff4c47' ),
	'high-contrast' => array( 'void' => '#ffffff', 'asphalt' => '#e0e0e0', 'concrete' => '#9e9e9e', 'rust' => '#333333', 'bone' => '#000000', 'blood' => '#e00404', 'signal' => '#ff4c47' ),
	'dark'          => array( 'void' => '#0a0a0a', 'asphalt' => '#171717', 'concrete' => '#383838', 'rust' => '#9e9e9e', 'bone' => '#ffffff', 'blood' => '#ff4c47', 'signal' => '#ff6b66' ),
	'color'         => array( 'line-strong' => 'var(--wp--preset--color--bone)', 'link-line' => 'transparent', 'panel' => 'var(--wp--preset--color--bone)', 'panel-text' => 'var(--wp--preset--color--void)', 'panel-edge' => 'var(--wp--preset--color--void)', 'panel-quiet-plain' => 'var(--wp--preset--color--asphalt)', 'panel-quiet-share' => '87.8%', 'panel-quiet-share-dark' => '62.4%' ),
	'fontFamilies'  => array( 'heading' => "'Bebas Neue', Impact, sans-serif", 'body' => "'DM Mono', 'Courier New', monospace" ),
	'fontSizes'     => array( 'eyebrow' => '0.75rem', 'eyebrow-lg' => '0.85rem', 'prose' => '1rem', 'caption' => '0.9rem', 'reading' => '0.9rem', 'nav' => '1.125rem', 'prose-lg' => '1.15rem' ),
	'layout'        => array( 'contentSize' => '760px', 'wideSize' => '1600px', 'pageTrack' => 'max(1320px, min(var(--wp--style--global--wide-size), 100vw - 400px))' ),
	'line'          => array( 'thin' => '1px', 'medium' => '2px', 'thick' => '3px' ),
	'focus'         => array( 'ring' => '2px' ),
	'motion'        => array( 'quick' => '0.15s', 'normal' => '0.2s', 'slow' => '0.3s', 'image' => '0.5s' ),
	'radius'        => array( 'control' => '0px', 'panel' => '0px', 'media' => '0px' ),
	'shadow'        => array(
		'card'   => '4px 4px 0 var(--wp--preset--color--concrete)',
		'panel'  => '8px 8px 0 var(--sn-panel-shadow)',
		'button' => '0 4px 20px color-mix(in srgb, var(--wp--custom--color--accent-fill) 20%, transparent)',
		'play'   => '0 6px 22px color-mix(in srgb, var(--wp--custom--color--accent-fill) 40%, transparent)',
	),
	'texture'       => array( 'grain' => '0.035', 'grainPhone' => '0.015', 'scanlines' => '0.01' ),
	'text-case'     => array( 'label' => 'uppercase', 'heading' => 'uppercase', 'brand' => 'uppercase' ),
	'font-weight'   => array( 'heading' => '400', 'medium' => '500' ),
	'link'          => array( 'textDecoration' => 'none' ),
	'lineHeight'    => array( 'tight' => 1.1, 'normal' => 1.7, 'snug' => 1.6, 'loose' => 1.8, 'flat' => 1, 'display' => 1.02, 'headline' => 0.95, 'title' => 1.05, 'titleSmall' => 1.15 ),
	'letterSpacing' => array( 'tight' => '-0.02em', 'wide' => '0.15em', 'snug' => '-0.01em', 'displayTight' => '-0.03em', 'label' => '0.14em', 'labelWide' => '0.18em', 'title' => '-0.005em', 'titleWide' => '0.02em', 'brand' => '0.04em', 'smallTextScale' => 1 ),
	'room'          => array( 'headerDesktop' => 'calc(118px + 2 * (var(--wp--preset--spacing--40) - 1rem))', 'headerTablet' => '80px', 'headerPhone' => '78px', 'footerDesktop' => 'calc(90px + 2 * (var(--wp--preset--spacing--20) - 0.44rem))', 'footerPhone' => '70px' ),
	'measure'       => array( 'short' => '46ch', 'medium' => '60ch', 'long' => '72ch', 'full' => '80ch' ),
	'fontSize'      => array(
		'micro'              => '0.7rem',
		'smallTextScale'     => 1,
		'defaultWide'        => '1.05rem',
		'brand'              => 'clamp(2rem, 10vw, 2.875rem)',
		'displayXs'          => 'clamp(1.5rem, 3vw, 2.5rem)',
		'displayXl'          => 'clamp(3rem, 7vw, 5.5rem)',
		'displayXxl'         => 'clamp(3rem, 9vw, 7rem)',
		'displayHero'        => 'clamp(5rem, 15vw, 12rem)',
		'pageItem'           => 'clamp(0.95rem, 1.4vw, 1.05rem)',
		'pageDek'            => 'clamp(1rem, 1.4vw, 1.15rem)',
		'pageSectionLabel'   => 'clamp(1.4rem, 3vw, 2rem)',
		'pageHeadline'       => 'clamp(3rem, 8vw, 7rem)',
		'displayXxlPhone'    => 'clamp(2.2rem, 10vw, 3rem)',
		'headingPhone'       => '1.3rem',
		'menuItem'           => '2.4rem',
		'sideTitle'          => 'clamp(2.75rem, 5.4vw, 5rem)',
		'rowTitle'           => 'clamp(1.35rem, 2.2vw, 1.75rem)',
		'rowTitleNotes'      => 'clamp(1.15rem, 1.5vw, 1.45rem)',
		'rowTitleRelated'    => 'clamp(1.35rem, 2vw, 1.75rem)',
		'rowTitleHome'       => '1.15rem',
		'albumTitle'         => 'clamp(1.45rem, 2.4vw, 1.9rem)',
		'pillarTitle'        => 'clamp(1.4rem, 2.4vw, 1.9rem)',
		'pillarTitleCompact' => 'clamp(1.05rem, 1.5vw, 1.25rem)',
		'noteHeading'        => 'clamp(1.5rem, 2.5vw, 2.25rem)',
		'noteHeadingSmall'   => 'clamp(1.25rem, 2vw, 1.75rem)',
		'nextTitle'          => '1.5rem',
		'resumeHeadline'     => 'clamp(1.75rem, 3.5vw, 2.6rem)',
		'resumeRole'         => 'clamp(1.5rem, 3vw, 2rem)',
		'resumeNumber'       => 'clamp(2.75rem, 6vw, 4.5rem)',
	),
);
$read     = static fn( $file ) => json_decode( (string) file_get_contents( dirname( __DIR__ ) . "/$file" ), true )['settings'];
$colors   = static fn( $set ) => array_column( $set['color']['palette'], 'color', 'slug' );
$settings = $read( 'theme.json' );
$now_all  = array( 'link' => json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/theme.json' ), true )['styles']['elements']['link']['typography'], 'palette' => $colors( $settings ), 'high-contrast' => $colors( $read( 'styles/high-contrast.json' ) ), 'dark' => $settings['custom']['color']['dark'], 'fontFamilies' => array_column( $settings['typography']['fontFamilies'], 'fontFamily', 'slug' ), 'fontSizes' => array_column( $settings['typography']['fontSizes'], 'size', 'slug' ) ) + array( 'layout' => $settings['layout'] + array( 'pageTrack' => $settings['custom']['pageTrack'] ?? null ) ) + $settings['custom'];
foreach ( $today as $group => $values ) {
	foreach ( $values as $name => $value ) {
		$now = $now_all[ $group ][ $name ] ?? null;
		ok( $value === $now, "$group.$name is $value" . ( $value === $now ? '' : ', the file has ' . var_export( $now, true ) . '. A wanted change of the look belongs in this file too' ) );
	}
}

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
