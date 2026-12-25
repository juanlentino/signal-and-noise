<?php
/**
 * The look of today, in one place: the values of theme.json that give the site its
 * fonts and its shape. The other suites check rules and pass with any readable look.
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
	'text-case'     => array( 'label' => 'uppercase', 'heading' => 'uppercase' ),
	'font-weight'   => array( 'heading' => '400', 'medium' => '500' ),
	'lineHeight'    => array( 'tight' => 1.1, 'normal' => 1.7, 'snug' => 1.6, 'loose' => 1.8, 'flat' => 1, 'display' => 1.02, 'headline' => 0.95, 'title' => 1.05, 'titleSmall' => 1.15 ),
	'letterSpacing' => array( 'tight' => '-0.02em', 'wide' => '0.15em', 'snug' => '-0.01em', 'displayTight' => '-0.03em', 'label' => '0.14em', 'labelWide' => '0.18em', 'title' => '-0.005em', 'titleWide' => '0.02em' ),
	'measure'       => array( 'short' => '46ch', 'medium' => '60ch', 'long' => '72ch', 'full' => '80ch' ),
	'fontSize'      => array(
		'micro'       => '0.7rem',
		'displayXs'   => 'clamp(1.5rem, 3vw, 2.5rem)',
		'displayXl'   => 'clamp(3rem, 7vw, 5.5rem)',
		'displayXxl'  => 'clamp(3rem, 9vw, 7rem)',
		'displayHero' => 'clamp(5rem, 15vw, 12rem)',
	),
);
$settings = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/theme.json' ), true )['settings'];
$now_all  = array( 'fontFamilies' => array_column( $settings['typography']['fontFamilies'], 'fontFamily', 'slug' ), 'fontSizes' => array_column( $settings['typography']['fontSizes'], 'size', 'slug' ) ) + array( 'layout' => $settings['layout'] + array( 'pageTrack' => $settings['custom']['pageTrack'] ?? null ) ) + $settings['custom'];
foreach ( $today as $group => $values ) {
	foreach ( $values as $name => $value ) {
		$now = $now_all[ $group ][ $name ] ?? null;
		ok( $value === $now, "$group.$name is $value" . ( $value === $now ? '' : ', theme.json has ' . var_export( $now, true ) . '. A wanted change of the look belongs in this file too' ) );
	}
}

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
