<?php
/**
 * WordPress's text functions, for a test that prints a page (tests/lib/notes-page.php loads it).
 */
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return esc_html( $s ); }
function esc_url( $s ) { return esc_html( $s ); }
function esc_url_raw( $s ) { return (string) $s; }
function __( $s, $d = '' ) { return $s; }
function _n( $one, $many, $n, $d = '' ) { return 1 === (int) $n ? $one : $many; }
function esc_html__( $s, $d = '' ) { return esc_html( $s ); }
function esc_attr__( $s, $d = '' ) { return esc_html( $s ); }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_kses( $s, $a ) { return (string) $s; }
function force_balance_tags( $s ) { return (string) $s; }
function wp_unslash( $s ) { return stripslashes( (string) $s ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function number_format_i18n( $n ) { return (string) $n; }
function wp_date( $f, $ts = null ) { return gmdate( $f, $ts ?? strtotime( '2026-12-29' ) ); }
function date_i18n( $f, $ts ) { return gmdate( $f, $ts ); }
function remove_accents( $s ) { return strtr( (string) $s, array( 'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u', 'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N' ) ); }
