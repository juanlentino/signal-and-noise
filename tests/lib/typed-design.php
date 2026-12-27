<?php
/**
 * Which kind of design value a declaration types itself, for the two suites that refuse
 * one: css-no-typed-design (stylesheets) and markup-no-typed-design (everything else).
 */
const COLORS = '[a-z]*(?:white|black|gr[ae]y|red|green|blue|yellow|brown|pink|purple|orange|gold|violet|cyan|magenta|olive|salmon|coral|khaki|orchid|turquoise)|aqua|azure|beige|bisque|chocolate|crimson|fuchsia|indigo|ivory|lavender|lime|linen|maroon|navy|peru|plum|silver|snow|tan|teal|thistle|tomato|wheat';
/** What takes a color. Every word in it counts as one, a picture left out, except these and one that code picks with a question mark. The words of COLORS count in a picture and in a name of a stylesheet too. */
const TAKES_COLOR = '/(^|-)color$|shadow$|filter$|^(fill|stroke|outline|text-decoration|column-rule)$|^border(-image|-(top|right|bottom|left|block|inline)(-start|-end)?)?$|^(-webkit-)?(background|mask)(-image)?$/';
const NO_COLOR    = 'NAME|inherit|initial|unset|revert(-layer)?|none|auto|transparent|currentcolor|canvas(text)?|linktext|visitedtext|activetext|button(face|text|border)|field(text)?|highlight(text)?|graytext|mark(text)?|context-(fill|stroke)|solid|dashed|dotted|double|groove|ridge|inset|outset|wavy|hidden|thin|medium|thick|underline|overline|line-through|no-repeat|repeat(-[xy])?|fixed|local|scroll|(border|padding|content)-box|cover|contain|center|top|right|bottom|left|circle|ellipse|from|at|to|in|srgb|oklab';

/** The kind of design value that a declaration types itself, or an empty string. */
function typed_kind( $prop, $value ) {
	do { $value = (string) preg_replace( array( '/var\(\s*--[\w-]+\s*\)/', '/var\(\s*--[\w-]+\s*,\s*([^()]*?)\s*\)/' ), array( 'NAME', '$1' ), $value, -1, $n ); } while ( $n );
	$value = (string) preg_replace( '/max\((NAME|[\d.]+em), [\d.]+px\)/', '$1', $value ); // A floor under a name, or under a size that follows the text around it.
	if ( 'font-size' === $prop ) { $value = (string) preg_replace( '/^max\(calc\(([\d.]+rem|clamp\([\d.]+rem, [\d.]+vw, [\d.]+rem\)) \* NAME\), ?1[1-6]px\)$/', 'NAME', $value ); } // Its own size times a name, with the floor of 11px.
	$plain = in_array( strtolower( $value ), array( 'inherit', 'none' ), true );
	if ( preg_match( '/^font(-family)?$/', $prop ) ) { return $plain || preg_match( '/^([\d.]+pt )?NAME(, (sans-serif|monospace))?$/', $value ) ? '' : 'font'; }
	if ( 'text-transform' === $prop ) { return $plain || in_array( $value, array( 'NAME', 'lowercase' ), true ) ? '' : 'capitals'; }
	if ( 'letter-spacing' === $prop ) { return $plain || preg_match( '/^(NAME|calc\(-?[\d.]+em \* NAME\)|normal|0)$/', $value ) ? '' : 'spacing'; }
	if ( 'font-size' === $prop ) { return preg_match( '/(?<![\w.])[\d.]+(?!em\b|%)[a-z]+|^(x*-?(small|large)|medium)$/', $value ) ? 'size' : ''; }
	if ( 'font-weight' === $prop ) { return $plain || 'NAME' === $value ? '' : 'weight'; }
	if ( str_contains( $prop, 'radius' ) ) { return $plain || preg_match( '/^(NAME|50%)( (NAME|0))*$/', $value ) ? '' : 'corner'; }
	if ( preg_match( '/^(transition|animation)(-duration)?$/', $prop ) ) { return str_starts_with( $prop, 'transition' ) && preg_match( '/(?<![\w.])(?=[\d.]*[1-9])[\d.]+m?s\b/', $value ) ? 'time' : ''; }
	if ( preg_match( '/color|background|fill|stroke|border|outline|shadow|mask|decoration|filter|column-rule|^--/', $prop ) && preg_match( '/#[0-9a-f]{3,8}\b|\b(rgb|hsl|hwb|lab|lch|oklab|oklch|color)a?\(|(?<![\w-])(' . COLORS . ')(?![\w-])/i', $value ) ) { return 'color'; }
	$words = (string) preg_replace( '/url\(("[^"]*"|\'[^\']*\'|[^)]*)\)/', '', $value );
	if ( preg_match( TAKES_COLOR, $prop ) && ! str_contains( $words, '?' ) && preg_match( '/(?<![\w.%#-])(?!(' . NO_COLOR . ')(?![\w-]))[a-z][\w-]*+(?!\()/i', $words ) ) { return 'color'; }
	if ( str_ends_with( $prop, 'shadow' ) || str_contains( $value, 'drop-shadow(' ) ) { return $plain || 'NAME' === $value ? '' : 'shadow'; }
	if ( preg_match( '/^(border(?!-(spacing|collapse|image))|outline(?!-offset)|column-rule|text-decoration)/', $prop ) && preg_match( '/(?<![\w.])(?=[\d.]*[1-9])[\d.]+[a-z]+|\b(thin|medium|thick)\b/', $value ) ) { return 'line'; }
	return '';
}
