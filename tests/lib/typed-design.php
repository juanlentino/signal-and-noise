<?php
/**
 * Which kind of design value a declaration types itself, for the two suites that refuse
 * one: css-no-typed-design (stylesheets) and markup-no-typed-design (everything else).
 */
const COLORS = '[a-z]*(?:white|black|gr[ae]y|red|green|blue|yellow|brown|pink|purple|orange|gold|violet|cyan|magenta|olive|salmon|coral|khaki|orchid|turquoise)|aqua|azure|beige|bisque|chocolate|crimson|fuchsia|indigo|ivory|lavender|lime|linen|maroon|navy|peru|plum|silver|snow|tan|teal|thistle|tomato|wheat';

/** The kind of design value that a declaration types itself, or an empty string. */
function typed_kind( $prop, $value ) {
	do { $value = (string) preg_replace( array( '/var\(\s*--[\w-]+\s*\)/', '/var\(\s*--[\w-]+\s*,\s*([^()]*?)\s*\)/' ), array( 'NAME', '$1' ), $value, -1, $n ); } while ( $n );
	$value = (string) preg_replace( '/max\(NAME, [\d.]+px\)/', 'NAME', $value ); // A floor under a name.
	$plain = in_array( strtolower( $value ), array( 'inherit', 'none' ), true );
	if ( preg_match( '/^font(-family)?$/', $prop ) ) { return $plain || preg_match( '/^([\d.]+pt )?NAME(, (sans-serif|monospace))?$/', $value ) ? '' : 'font'; }
	if ( 'text-transform' === $prop ) { return $plain || in_array( $value, array( 'NAME', 'lowercase' ), true ) ? '' : 'capitals'; }
	if ( 'font-size' === $prop ) { return preg_match( '/(?<![\w.])[\d.]+(?!em\b|%)[a-z]+|^(x*-?(small|large)|medium)$/', $value ) ? 'size' : ''; }
	if ( 'font-weight' === $prop ) { return $plain || 'NAME' === $value ? '' : 'weight'; }
	if ( str_contains( $prop, 'radius' ) ) { return $plain || preg_match( '/^(NAME|50%)( (NAME|0))*$/', $value ) ? '' : 'corner'; }
	if ( preg_match( '/^(transition|animation)(-duration)?$/', $prop ) ) { return str_starts_with( $prop, 'transition' ) && preg_match( '/(?<![\w.])(?=[\d.]*[1-9])[\d.]+m?s\b/', $value ) ? 'time' : ''; }
	if ( preg_match( '/color|background|fill|stroke|border|outline|shadow|mask|decoration|filter|^--/', $prop ) && preg_match( '/#[0-9a-f]{3,8}\b|\b(rgb|hsl|hwb|lab|lch|oklab|oklch|color)a?\(|(?<![\w-])(' . COLORS . ')(?![\w-])/i', $value ) ) { return 'color'; }
	if ( str_ends_with( $prop, 'shadow' ) || str_contains( $value, 'drop-shadow(' ) ) { return $plain || 'NAME' === $value ? '' : 'shadow'; }
	if ( preg_match( '/^(border(?!-(spacing|collapse|image))|outline(?!-offset)|column-rule|text-decoration)/', $prop ) && preg_match( '/(?<![\w.])(?=[\d.]*[1-9])[\d.]+(px|em|rem|pt|ch)|\b(thin|medium|thick)\b/', $value ) ) { return 'line'; }
	return '';
}
