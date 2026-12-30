<?php
/**
 * The page's language in a test of a module that speaks Spanish too: English.
 * tests/pages-es-parts.php has the Spanish side.
 */
if ( ! function_exists( '__' ) ) { function __( $s ) { return $s; } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); } }
function sn_theme_is_spanish() { return false; }
function sn_theme_t( $en, $es ) { return $en; }
require dirname( __DIR__, 2 ) . '/inc/essay-es.php';
