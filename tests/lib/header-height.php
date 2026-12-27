<?php
/**
 * How high the header of parts/header.html is on a screen, for tests/brand-mark.php.
 *
 * A test that reads files cannot lay a page out, so this counts. The header is a row
 * that breaks when what stands in it is wider than the screen. A group that is no such
 * row puts each part on a row of its own. The buttons have the widths and heights that a
 * browser gives them. A word is as wide as its letters: LETTER holds the mean width of
 * one letter, in parts of its size.
 */

/** The mean width of a capital in the fonts measured in a browser. Another font counts as OTHER, a wide one. */
const LETTER = array( 'Bebas Neue' => 0.3475 );
const OTHER  = 0.6;

/** Sums and products of plain numbers: 118 + 2 * -4. */
function hh_sum( $text ) {
	preg_match_all( '/([+-]?)\s*(-?[\d.]+(?:\s*[*\/]\s*-?[\d.]+)*)/', $text, $terms, PREG_SET_ORDER );
	$sum = 0.0;
	foreach ( $terms as $term ) {
		preg_match_all( '/([*\/]?)\s*(-?[\d.]+)/', $term[2], $factors, PREG_SET_ORDER );
		$one = 1.0;
		foreach ( $factors as $f ) { $one = '/' === $f[1] ? $one / (float) $f[2] : $one * (float) $f[2]; }
		$sum += '-' === $term[1] ? -$one : $one;
	}
	return $sum;
}

/** A length of CSS in px: a number with its unit, calc(), clamp(), min(), max() and the names in $names. Null for another form. */
function hh_px( $value, $wide, array $names, $full = 0 ) {
	for ( $i = 0; $i < 5; $i++ ) { $value = (string) preg_replace_callback( '/var\((--[\w-]+)\)/', static fn( $m ) => isset( $names[ $m[1] ] ) ? "({$names[$m[1]]})" : $m[0], $value ); }
	$unit  = array( 'px' => 1, 'rem' => 16, 'vw' => $wide / 100, '%' => $full / 100 );
	$value = (string) preg_replace_callback( '/([\d.]+)(px|rem|vw|%)/', static fn( $m ) => sprintf( '%.4F', $m[1] * $unit[ $m[2] ] ), $value );
	do {
		$value = (string) preg_replace_callback( '/(calc|clamp|min|max)?\(([^()]*)\)/', static function ( $m ) {
			$n = array_map( 'hh_sum', explode( ',', $m[2] ) );
			return sprintf( '%.4F', 'clamp' === $m[1] ? max( $n[0], min( $n[1], $n[2] ) ) : ( 'min' === $m[1] ? min( $n ) : max( $n ) ) );
		}, $value, -1, $count );
	} while ( $count );
	return preg_match( '/^[\d.\s*\/+-]+$/', $value ) ? hh_sum( $value ) : null;
}

/** The names of a look and their values, those of theme.json first: --wp--preset--spacing--40, --wp--custom--room--header-phone ... */
function hh_names( array $base, array $look = array() ) {
	$names = array();
	$walk  = static function ( $set, $path ) use ( &$walk, &$names ) {
		foreach ( $set as $key => $value ) {
			$name = $path . '--' . strtolower( (string) preg_replace( '/(?<=[a-z0-9])[A-Z]/', '-$0', $key ) );
			if ( is_array( $value ) ) { $walk( $value, $name ); } else { $names[ $name ] = (string) $value; }
		}
	};
	foreach ( array( $base, $look ) as $set ) {
		$walk( $set['custom'] ?? array(), '--wp--custom' );
		$walk( array_column( $set['spacing']['spacingSizes'] ?? array(), 'size', 'slug' ), '--wp--preset--spacing' );
		$walk( array_column( $set['typography']['fontSizes'] ?? array(), 'size', 'slug' ), '--wp--preset--font-size' );
		$walk( array_column( $set['typography']['fontFamilies'] ?? array(), 'fontFamily', 'slug' ), '--wp--preset--font-family' );
	}
	return $names;
}

/**
 * The height of the header in px. $css has what critical.css sets at that width: the
 * height of the box of the name, its clear space, and the padding of the header where it
 * is not that of the part.
 */
function hh_height( $part, $name, $wide, array $names, array $css ) {
	$px     = static fn( $v, $full = 0 ) => (float) hh_px( sn_css_var( (string) $v ), $wide, $names, $full );
	$letter = static fn( $font ) => LETTER[ trim( strtok( $names[ $font ] ?? '', ',' ), " '\"" ) ] ?? OTHER;
	$block  = static fn( $slug ) => preg_match( "/<!-- wp:$slug (\{.*?\}) \/?-->/s", $part, $m ) ? (array) json_decode( $m[1], true ) : array();
	$outer  = $block( 'group' );
	$nav    = $block( 'navigation' );
	$pad    = $outer['style']['spacing']['padding'] ?? array();
	$gap    = $outer['style']['spacing']['blockGap'] ?? $names['gap'];
	$full   = $wide - 2 * ( $css['side'] ?? $px( $pad['left'] ?? '0px' ) );
	preg_match_all( '/<!-- wp:navigation-link \{"label":"([^"]+)"/', $part, $words );
	$size   = $px( $names['--wp--preset--font-size--nav'] );
	$em     = static fn( $v ) => (float) $v; // A letter spacing in em.
	$menu   = strlen( implode( '', $words[1] ) ) * $size * ( $letter( '--wp--preset--font-family--heading' ) + $em( $names['--wp--custom--letter-spacing--wide'] ) ) + ( count( $words[1] ) - 1 ) * $px( $nav['style']['spacing']['blockGap'] ?? '0px' );
	$brand  = strlen( $name ) * $px( $names['--wp--custom--font-size--brand'] ) * ( $letter( '--wp--custom--font-family--brand' ) + $em( $names['--wp--custom--letter-spacing--brand'] ) );
	$items  = array_filter( array(
		'title'  => array( $brand, $css['box'] + 2 * $css['clear'] ),
		'switch' => $wide >= 375 ? array( 61.1, 38.8 ) : null,
		'toggle' => $wide > 781 ? null : ( $wide > 480 ? array( 69.3, 26 ) : array( 37.6, 24.8 ) ),
		'menu'   => $wide >= 900 ? array( $menu, 1.65 * $size ) : array( 44, 44 ),
	) );
	// A part of the header can take a whole row at some widths (style.layout.flexSize).
	$inner = preg_match_all( '/<!-- wp:group (\{.*?\}) -->/s', $part, $g ) ? (array) json_decode( $g[1][1] ?? '{}', true ) : array();
	foreach ( array( 'title' => $inner, 'menu' => $nav ) as $item => $set ) {
		if ( isset( $set['style']['layout']['flexSize'] ) ) { $items[ $item ][0] = max( $items[ $item ][0], $px( $set['style']['layout']['flexSize'], $full ) ); }
	}
	$breaks = 'flex' === ( $outer['layout']['type'] ?? '' ) && 'vertical' !== ( $outer['layout']['orientation'] ?? '' );
	$across = $wide <= 400 ? 8 : $px( is_array( $gap ) ? ( $gap['left'] ?? '0px' ) : $gap );
	$rows   = array(); $used = INF;
	foreach ( $items as list( $width, $height ) ) {
		$used += $across + $width;
		if ( ! $breaks || $used > $full + 1 ) { $rows[] = $height; $used = $width; } else { $rows[] = max( array_pop( $rows ), $height ); }
	}
	return 2 * ( $css['pad'] ?? $px( $pad['top'] ?? '0px' ) ) + array_sum( $rows ) + ( count( $rows ) - 1 ) * $px( is_array( $gap ) ? ( $gap['top'] ?? '0px' ) : $gap );
}
