<?php
/**
 * The /notes renderer in a test: inc/page-notes-render.php prints a whole
 * document, so this file stands in for WordPress around it and gives back
 * what it printed. The theme's own helpers are the real ones.
 *
 * Data: $GLOBALS['snp'] (see snp_reset()). Load it before the theme's files.
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/' );
}

/** One post-like object. */
function snp_post( $id, $title, $date, $more = array() ) {
	return (object) array_merge(
		array( 'ID' => $id, 'post_type' => 'post', 'post_status' => 'publish', 'post_password' => '', 'post_title' => $title, 'post_date' => $date, 'post_name' => 'n-' . $id, 'post_excerpt' => 'Summary ' . $id . '.', 'post_content' => '' ),
		$more
	);
}

/** Empty data: posts by id, the queried id, the pair rows, and the request. */
function snp_reset() {
	$GLOBALS['snp'] = array( 'posts' => array(), 'queried' => 0, 'pairs' => array(), 'es_notes' => array(), 'tag' => null, 'sticky' => array(), 'meta' => array(), 'tags' => array() );
	$_GET                   = array();
	$_SERVER['REQUEST_URI'] = '/notes/';
	if ( function_exists( 'sn_notes_catalog_reset' ) ) {
		sn_notes_catalog_reset();
	}
}

function snp_add( ...$posts ) {
	foreach ( $posts as $p ) {
		$GLOBALS['snp']['posts'][ $p->ID ] = $p;
	}
}

/** Published posts of the asked types, newest first, by the WP_Query arguments the theme uses. */
function snp_query( $a ) {
	$types = (array) ( $a['post_type'] ?? 'post' );
	$found = array_filter(
		$GLOBALS['snp']['posts'],
		static function ( $p ) use ( $a, $types ) {
			$term = strtolower( (string) ( $a['s'] ?? '' ) );
			$tag  = (int) ( $a['tax_query'][0]['terms'] ?? 0 );
			return in_array( $p->post_type, $types, true ) && 'publish' === $p->post_status
				&& ( ! isset( $a['has_password'] ) || '' === $p->post_password )
				&& ! in_array( $p->ID, (array) ( $a['post__not_in'] ?? array() ), true )
				&& ( '' === $term || false !== strpos( strtolower( $p->post_title . ' ' . $p->post_excerpt ), $term ) )
				&& ( ! $tag || in_array( $tag, array_column( $GLOBALS['snp']['tags'][ $p->ID ] ?? array(), 'term_id' ), true ) );
		}
	);
	$order = is_array( $a['orderby'] ?? '' ) ? $a['orderby']['date'] : ( $a['order'] ?? 'DESC' );
	usort( $found, static fn( $x, $y ) => 'ASC' === $order ? strcmp( $x->post_date, $y->post_date ) : strcmp( $y->post_date, $x->post_date ) );
	return $found;
}

if ( ! class_exists( 'WP_Query' ) ) {
	class WP_Query {
		public $posts = array();
		public $post_count = 0;
		public $found_posts = 0;
		public $max_num_pages = 1;
		public $args;
		private $at = 0;
		public function __construct( $args = array() ) {
			$this->args        = $args;
			$all               = snp_query( $args );
			$per               = (int) ( $args['posts_per_page'] ?? 10 );
			$this->found_posts = count( $all );
			$this->posts       = $per > 0 ? array_slice( $all, ( max( 1, (int) ( $args['paged'] ?? 1 ) ) - 1 ) * $per, $per ) : $all;
			$this->post_count  = count( $this->posts );
			$this->max_num_pages = $per > 0 ? (int) ceil( $this->found_posts / $per ) : 1;
		}
		public function have_posts() { return $this->at < $this->post_count; }
		public function the_post() { $GLOBALS['snp_current'] = $this->posts[ $this->at++ ]; }
	}
}
function get_posts( $a ) {
	$found = snp_query( $a );
	$found = (int) ( $a['posts_per_page'] ?? 5 ) > 0 ? array_slice( $found, 0, (int) ( $a['posts_per_page'] ?? 5 ) ) : $found;
	return 'ids' === ( $a['fields'] ?? '' ) ? array_column( $found, 'ID' ) : $found;
}
function wp_reset_postdata() {}
function get_post( $p = null ) { return is_object( $p ) ? $p : ( null === $p ? ( $GLOBALS['snp_current'] ?? null ) : ( $GLOBALS['snp']['posts'][ (int) $p ] ?? null ) ); }
function get_post_field( $f, $p ) { return (string) ( get_post( $p )->$f ?? '' ); }
function get_post_status( $p ) { return get_post( $p )->post_status ?? false; }
function get_post_type( $p ) { return get_post( $p )->post_type ?? false; }
function get_page_by_path( $path ) {
	foreach ( $GLOBALS['snp']['posts'] as $p ) {
		if ( 'page' === $p->post_type && ( $p->path ?? $p->post_name ) === $path ) { return $p; }
	}
	return null;
}
function get_permalink( $p ) {
	$p    = get_post( $p );
	$base = array( 'post' => 'notes/', 'sn_note_es' => 'notas/' )[ $p->post_type ] ?? '';
	return home_url( '/' . $base . ( $p->path ?? $p->post_name ) . '/' );
}
function get_the_title( $p ) { return get_post( $p )->post_title; }
function get_the_excerpt( $p ) { return get_post( $p )->post_excerpt; }
function get_the_date( $f, $p ) { return gmdate( $f, strtotime( get_post( $p )->post_date ) ); }
function get_the_time( $f, $p ) { return get_the_date( $f, $p ); }
function get_post_meta( $id, $k, $single = false ) { return $GLOBALS['snp']['meta'][ (int) $id ][ $k ] ?? ''; }
function get_the_tags( $id ) { return $GLOBALS['snp']['tags'][ (int) $id ] ?? false; }
function get_term_link( $t ) { return home_url( '/tag/' . ( $t->slug ?? $t ) . '/' ); }
function get_option( $k, $d = false ) { return 'sticky_posts' === $k ? $GLOBALS['snp']['sticky'] : $d; }
function get_query_var( $k, $d = '' ) { return $d; }
function get_queried_object_id() { return (int) $GLOBALS['snp']['queried']; }
function get_queried_object() { return $GLOBALS['snp']['tag'] ?? get_post( $GLOBALS['snp']['queried'] ); }
function is_tag() { return null !== $GLOBALS['snp']['tag']; }
function is_page() { return 'page' === ( $GLOBALS['snp']['posts'][ $GLOBALS['snp']['queried'] ]->post_type ?? '' ); }
function is_singular( $types = '' ) {
	$type = $GLOBALS['snp']['posts'][ $GLOBALS['snp']['queried'] ]->post_type ?? '';
	return '' !== $type && ( '' === $types || in_array( $type, (array) $types, true ) );
}

// The page around the list.
function home_url( $p = '' ) { return 'https://x.test' . $p; }
function language_attributes() { echo 'lang="' . ( function_exists( 'sn_lang_current' ) && 'es' === sn_lang_current() ? 'es-AR' : 'en-US' ) . '"'; }
function bloginfo( $k ) { echo 'UTF-8'; }
function wp_head() { echo "<!-- head -->\n"; }
function wp_footer() { echo "<!-- foot -->\n"; }
function wp_body_open() {}
function body_class( $c ) { echo 'class="' . $c . '"'; }
function status_header( $c ) {}
function sn_skip_link_outside_block_templates() { echo '<a href="#wp--skip-link--target">Skip to content</a>'; }
if ( ! function_exists( 'do_blocks' ) ) {
	function do_blocks( $s ) { return preg_replace( '#<!-- wp:template-part \{"slug":"(\w+)".*?/-->#', '<!-- $1 -->', $s ); }
}
function paginate_links( $a ) { return array( '<a href="' . str_replace( '%#%', '2', $a['base'] ) . '&s=' . ( $a['add_args']['s'] ?? '' ) . '">2</a>' ); }
function add_query_arg( $k, $v, $u ) { return $u . ( false === strpos( $u, '?' ) ? '?' : '&' ) . $k . '=' . $v; }
function wp_list_pluck( $l, $k ) { return array_column( $l, $k ); }
function _prime_post_caches( $ids ) { $GLOBALS['snp']['primed'][] = array_values( $ids ); }

// Text.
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
function add_filter( $hook, $callback ) { $GLOBALS['snp_filters'][ $hook ] = $callback; }
function add_action() {}
function apply_filters( $h, $v ) { return $v; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
if ( ! function_exists( 'sn_subscribe_feed_url' ) ) {
	function sn_subscribe_feed_url() { return home_url( '/notes/feed/' ); }
	function sn_feed_json_pretty_url() { return home_url( '/feed/json/' ); }
}

/** Include the renderer and give back the document it prints. */
function snp_render( $root ) {
	sn_notes_catalog_reset();
	ob_start();
	include $root . '/inc/page-notes-render.php';
	return (string) ob_get_clean();
}
