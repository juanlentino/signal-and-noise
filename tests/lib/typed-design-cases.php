<?php
/**
 * What markup-no-typed-design plants to see that it finds a typed value of each kind, and
 * that it finds nothing in a name. The kind '' is what has to pass.
 */

/** The same value as a declaration and as an attribute of a block. */
$planted = array(
	'color'    => array( 'color:#123', '{"color":{"text":"rgb(1 2 3)"}}' ),
	'font'     => array( 'font-family:Georgia', '{"typography":{"fontFamily":"Georgia"}}' ),
	'size'     => array( 'font-size:13px', '{"typography":{"fontSize":"13px"}}' ),
	'capitals' => array( 'text-transform:uppercase', '{"typography":{"textTransform":"uppercase"}}' ),
	'weight'   => array( 'font-weight:700', '{"typography":{"fontWeight":"700"}}' ),
	'line'     => array( 'border-top:1px solid', '{"border":{"width":"1px"}}' ),
	'corner'   => array( 'border-radius:4px', '{"border":{"radius":"4px"}}' ),
	'shadow'   => array( 'box-shadow:0 1px 3px var(--x)', '{"shadow":"0 1px 3px var(--x)"}' ),
	'spacing'  => array( 'letter-spacing:0.12em', '{"typography":{"letterSpacing":"0.12em"}}' ),
	'time'     => array( 'transition:color 0.2s', '{"transition":"color 0.2s"}' ),
	''         => array( 'transition:color var(--x);color:var(--x);font-family:var(--y);font-size:0.9em;border:0 solid;box-shadow:none', '{"border":{"width":"var(--x)","radius":"var(--y)"},"color":{"text":"var:preset|color|bone"},"typography":{"fontWeight":"var(--z)"},"layout":{"width":"55%"}}' ),
);
$written = array(
	'html' => array( '<p style="%1$s">x</p>', '<!-- wp:group {"style":%2$s} -->', '<!-- wp:post-date {"textColor":"white","style":%2$s} /-->' ),
	'php'  => array( '<?php echo \'<p style="\' . $a . \';%1$s">x</p>\';', '<?php $a = "%1$s";', '<?php ?><!-- wp:group {"style":%2$s} -->', '<?php $a = \'<!-- wp:group {"style":%2$s} -->\';' ),
	'json' => array( '{"example":{"attributes":{"style":%2$s}}}', '{"attributes":{"style":{"type":"object","default":%2$s}}}' ),
	'js'   => array( 'el.style.cssText = \'%1$s\';', 'x = { style: %2$s };', "/* it's */ el.innerHTML = '<p style=\"%1\$s\">';" ),
);
/** Values that stand alone, in a drawing or in a list of settings: kind, kind of file, text. The fonts are Inter and DM Mono. */
$alone = array(
	array( 'color', 'html', '<path fill="red">' ),
	array( 'color', 'html', '<path fill="sienna">' ),
	array( 'color', 'html', '<!-- wp:group {"style":{"color":{"text":"sienna"}}} -->' ),
	array( 'color', 'json', '{"example":{"attributes":{"customGradient":"linear-gradient(90deg,red,tan)"}}}' ),
	array( 'color', 'js', "x = on ? '#fff' : '';" ),
	array( 'color', 'php', '<?php $a = array( "borderColor" => "#abcdef" );' ),
	array( 'weight', 'php', '<?php $a = array( "font-weight" => 700 );' ),
	array( 'weight', 'html', '<!-- wp:group {"style":{"typography":{"fontWeight":700}}} -->' ),
	array( 'weight', 'js', 'x.style.fontWeight = 700;' ),
	array( 'line', 'html', '<path stroke-width="2">' ),
	array( 'line', 'php', '<?php $a = array( "border" => array( "width" => "1px" ) );' ),
	array( 'line', 'js', "x.style.borderWidth = '2px';" ),
	array( 'font', 'php', '<?php $a = "Fonts: Inter";' ),
	array( 'font', 'html', '<p>Set in DM Mono</p>' ),
	array( 'font', 'js', "load( 'a/b.woff2' );" ),
	array( '', 'js', 'x = { color: on ? LIGHT : dark };' ),
	array( 'color', 'html', '<p style="background: #ff0000 url(a.png?v=2)">' ),
	array( 'color', 'html', '<p style="background: url(a.png?v=2) sienna">' ),
	array( '', 'js', "// color: #fff\n/* font-weight: 700 */ go( '/#top', '&#8599;' );" ),
	array( '', 'php', "<?php /* color: #fff */ // border: 1px\n# x\n\$a = '&#8470; Inter';" ),
	array( '', 'html', '<a href="#add-to">x</a>' ),
	array( '', 'json', '{"description":"A font for International, DM Monograph"}' ),
);
