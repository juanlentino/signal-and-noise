<?php
/**
 * Standalone fixture tests for inc/abilities-registration.php (theme v9.1.0).
 *
 * Covers all 16 WP 7.0 abilities the theme registers (v13.2.0: get-editorial-conventions):
 *   - 10 read abilities (design tokens, patterns, template, version,
 *     /notes pillars, reading time, design-system summary, latest-theme-tag,
 *     seo-route-meta, llms-txt)
 *   - 5 generative abilities (page-note summary, pattern suggest,
 *     brand validate, pattern content, voice rewrite)
 *
 * Pattern: matches plugin's tests/health-checks.php — minimal WP +
 * AI-helper stubs, ha_eq / ha_true harness. Assertions continue on
 * failure so each block's PASS/FAIL output is visible.
 *
 * Run from theme root:
 *   php tests/abilities-registration.php
 *
 * Task 1 (this commit) scaffolds the harness only — stubs, helpers,
 * counters. The require_once for the SUT and the registration baseline
 * tests are added in Task 2 once inc/abilities-registration.php exists.
 *
 * @since theme v9.1.0
 */

// SECURITY: Prevent web access. This file is a test fixture, not a runtime
// module. Direct HTTP GET would leak internal structure (function names,
// ability slugs, capability matrices). Allow only CLI / WP-CLI invocations.
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
    http_response_code( 404 );
    exit;
}

define( 'ABSPATH', '/' );

// --- WP function stubs -------------------------------------------------
if ( ! function_exists( 'add_action' ) ) { function add_action() {} }
if ( ! function_exists( 'add_filter' ) ) { function add_filter() {} }
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $value ) { return $value; }
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
}
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $u ) { return (string) $u; }
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
}
if ( ! function_exists( 'is_user_logged_in' ) ) {
	function is_user_logged_in() { return true; }
}
if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $cap = '' ) { return true; }
}
if ( ! function_exists( 'home_url' ) ) {
	function home_url( $path = '/' ) { return 'https://juanlentino.com' . $path; }
}
if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( $id ) { return "https://juanlentino.com/?p=$id"; }
}
if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $v, $flags = 0 ) { return json_encode( $v, $flags ); }
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $s ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', (string) $s ) ); }
}

// --- WP_Error + is_wp_error -------------------------------------------
if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public $code;
		public $message;
		public $data;
		public function __construct( $c = '', $m = '', $d = array() ) {
			$this->code    = $c;
			$this->message = $m;
			$this->data    = $d;
		}
		public function get_error_code()    { return $this->code; }
		public function get_error_message() { return $this->message; }
		public function get_error_data()    { return $this->data; }
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $v ) { return $v instanceof WP_Error; }
}

// --- Theme-specific WP stubs ------------------------------------------
// Design tokens.
$GLOBALS['__test_global_settings'] = array(
	'color'      => array(
		'palette' => array(
			array( 'slug' => 'void',     'color' => '#ffffff', 'name' => 'Void' ),
			array( 'slug' => 'asphalt',  'color' => '#f5f5f5', 'name' => 'Asphalt' ),
			array( 'slug' => 'bone',     'color' => '#000000', 'name' => 'Bone' ),
			array( 'slug' => 'blood',    'color' => '#e00404', 'name' => 'Blood' ),
		),
	),
	'typography' => array(
		'fontFamilies' => array(
			array( 'slug' => 'heading', 'name' => 'Heading', 'fontFamily' => 'Bebas Neue' ),
			array( 'slug' => 'body',    'name' => 'Body',    'fontFamily' => 'DM Mono' ),
		),
		'fontSizes'    => array(
			array( 'slug' => 'small',  'size' => '0.8rem',  'name' => 'Small' ),
			array( 'slug' => 'medium', 'size' => '1rem',    'name' => 'Medium' ),
			array( 'slug' => 'large',  'size' => '1.25rem', 'name' => 'Large' ),
		),
	),
	'spacing'    => array(
		'spacingScale' => array( 'steps' => 7 ),
		'spacingSizes' => array(
			array( 'slug' => '40', 'size' => '1rem',   'name' => 'Small' ),
			array( 'slug' => '50', 'size' => '1.5rem', 'name' => 'Medium' ),
		),
	),
);
if ( ! function_exists( 'wp_get_global_settings' ) ) {
	function wp_get_global_settings( $path = array() ) {
		$settings = $GLOBALS['__test_global_settings'];
		if ( $settings instanceof Throwable ) { throw $settings; }
		foreach ( (array) $path as $key ) { $settings = $settings[ $key ] ?? array(); }
		return $settings;
	}
}

// Theme metadata.
if ( ! class_exists( 'SN_Test_Theme' ) ) {
	class SN_Test_Theme {
		public function get( $key ) {
			$map = array(
				'Name'    => 'Signal & Noise',
				'Version' => '9.1.0',
			);
			return isset( $map[ $key ] ) ? $map[ $key ] : '';
		}
		public function get_stylesheet() { return 'signal-and-noise'; }
		public function get_template()   { return 'signal-and-noise'; }
	}
}
if ( ! function_exists( 'wp_get_theme' ) ) {
	function wp_get_theme() { return new SN_Test_Theme(); }
}
if ( ! function_exists( 'wp_is_block_theme' ) ) {
	function wp_is_block_theme() { return true; }
}
if ( ! function_exists( 'wp_get_wp_version' ) ) {
	function wp_get_wp_version() { return '7.0.0'; }
}
$GLOBALS['wp_version'] = '7.0.0';

// Block patterns registry stub.
if ( ! class_exists( 'SN_Test_Block_Patterns_Registry' ) ) {
	class SN_Test_Block_Patterns_Registry {
		private static $instance = null;
		public $patterns = array();
		public static function get_instance() {
			if ( null === self::$instance ) { self::$instance = new self(); }
			return self::$instance;
		}
		public function get_all_registered() { return $this->patterns; }
		public function get_registered( $name ) {
			foreach ( $this->patterns as $p ) {
				if ( $p['name'] === $name ) { return $p; }
			}
			return null;
		}
	}
}
if ( ! class_exists( 'WP_Block_Patterns_Registry' ) ) {
	class_alias( 'SN_Test_Block_Patterns_Registry', 'WP_Block_Patterns_Registry' );
}
if ( ! class_exists( 'SN_Test_Block_Pattern_Categories_Registry' ) ) {
	class SN_Test_Block_Pattern_Categories_Registry {
		private static $instance = null;
		public $categories = array();
		public static function get_instance() {
			if ( null === self::$instance ) { self::$instance = new self(); }
			return self::$instance;
		}
		public function get_all_registered() { return $this->categories; }
	}
}
if ( ! class_exists( 'WP_Block_Pattern_Categories_Registry' ) ) {
	class_alias( 'SN_Test_Block_Pattern_Categories_Registry', 'WP_Block_Pattern_Categories_Registry' );
}

// Seed the pattern fixtures used in list-block-patterns + suggest-pattern + generate-pattern-content tests.
WP_Block_Patterns_Registry::get_instance()->patterns = array(
	array(
		'name'           => 'signal-and-noise/hero-dossier',
		'title'          => 'Hero — Dossier',
		'description'    => 'Title block with industrial spec-sheet header.',
		'categories'     => array( 'signal-noise' ),
		'keywords'       => array( 'hero', 'header' ),
		'viewport_width' => 1200,
		'content'        => '<!-- wp:heading -->{{TITLE}}<!-- /wp:heading -->',
	),
	array(
		'name'           => 'signal-and-noise/section-constrained',
		'title'          => 'Section — Constrained',
		'description'    => 'Constrained-width section block.',
		'categories'     => array( 'signal-noise' ),
		'keywords'       => array( 'section' ),
		'viewport_width' => 1200,
		'content'        => '<!-- wp:paragraph -->{{COPY}}<!-- /wp:paragraph -->',
	),
);
WP_Block_Pattern_Categories_Registry::get_instance()->categories = array(
	array( 'name' => 'signal-noise', 'label' => 'Signal & Noise' ),
);

// Posts stub for get-page-notes-pillars + reading-time abilities.
$GLOBALS['__test_posts'] = array();
if ( ! defined( 'OBJECT' ) ) { define( 'OBJECT', 'OBJECT' ); }
if ( ! function_exists( 'get_post' ) ) {
	function get_post( $id ) {
		$id = (int) $id;
		return isset( $GLOBALS['__test_posts'][ $id ] ) ? (object) $GLOBALS['__test_posts'][ $id ] : null;
	}
}
if ( ! function_exists( 'get_post_field' ) ) {
	function get_post_field( $field, $id ) {
		$p = get_post( $id );
		return $p && isset( $p->$field ) ? $p->$field : '';
	}
}
if ( ! function_exists( 'get_page_by_path' ) ) {
	function get_page_by_path( $slug, $output = OBJECT, $post_type = 'page' ) {
		// Model the REAL post_type filter: core matches post_type IN
		// ($post_type, 'attachment'), so a 'page' lookup never returns a post.
		// The pre-v11.2.2 stub ignored $post_type ("ignore ... for stub"), which
		// hid the live minutes=0 bug for published posts over MCP.
		// #314: hierarchy-aware, as core is. The path is walked segment by
		// segment through post_parent (default 0), so a single-segment slug
		// resolves ONLY a top-level post — a child page looked up by its last
		// segment is null, which the flat stub could not see.
		$parent = 0;
		$found  = null;
		foreach ( explode( '/', trim( (string) $slug, '/' ) ) as $segment ) {
			$found = null;
			foreach ( $GLOBALS['__test_posts'] as $id => $p ) {
				if ( isset( $p['post_name'] ) && $p['post_name'] === $segment
					&& (int) ( $p['post_parent'] ?? 0 ) === $parent ) {
					$found = $p;
					break;
				}
			}
			if ( null === $found ) {
				return null;
			}
			$parent = (int) ( $found['ID'] ?? 0 );
		}
		return ( $found && in_array( $found['post_type'] ?? 'page', array( $post_type, 'attachment' ), true ) )
			? (object) $found
			: null;
	}
}
// v10.46.0: the dynamic pillar descriptors query the /provenance/ hub's
// published child Pages; answer from a seedable global.
if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( $args ) {
		if ( 'page' === ( $args['post_type'] ?? '' ) && ! empty( $args['post_parent'] ) ) {
			return $GLOBALS['__test_page_children'] ?? array();
		}
		return array();
	}
}
// v9.15.6: get-reading-time-for-slug is gated public-only on is_post_publicly_viewable.
if ( ! function_exists( 'is_post_publicly_viewable' ) ) {
	function is_post_publicly_viewable( $post ) {
		$p = is_object( $post ) ? $post : ( function_exists( 'get_post' ) ? get_post( $post ) : null );
		if ( ! $p ) { return false; }
		return ! isset( $p->post_status ) || 'publish' === $p->post_status;
	}
}

// Theme-side reading-time helper stub (the real one lives in inc/page-notes-render.php).
$GLOBALS['__test_reading_times'] = array(
	'provenance/over-detection' => '7 min',
	'provenance/as-substrate'   => '6 min',
);
if ( ! function_exists( 'sn_notes_reading_time_for_slug' ) ) {
	function sn_notes_reading_time_for_slug( $slug ) {
		if ( isset( $GLOBALS['__test_reading_times'][ $slug ] ) ) {
			return $GLOBALS['__test_reading_times'][ $slug ];
		}
		return '5 min';
	}
}
// Plugin reading-time source of truth (companion plugin inc/reading-time.php).
// Models the REAL transform: cached override per post ID, else word count /
// 225 wpm, ceil, floor of 1.
$GLOBALS['__test_reading_minutes'] = array();
if ( ! function_exists( 'sn_get_reading_time' ) ) {
	function sn_get_reading_time( $post = null ) {
		$p = is_object( $post ) ? $post : get_post( $post );
		if ( ! $p ) { return 1; }
		if ( isset( $GLOBALS['__test_reading_minutes'][ (int) $p->ID ] ) ) {
			return (int) $GLOBALS['__test_reading_minutes'][ (int) $p->ID ];
		}
		$words = str_word_count( strip_tags( (string) ( $p->post_content ?? '' ) ) );
		return max( 1, (int) ceil( $words / 225 ) );
	}
}

// Template-resolution stubs for get-active-template-structure.
$GLOBALS['__test_block_templates'] = array();
if ( ! function_exists( 'get_block_template' ) ) {
	function get_block_template( $id ) {
		if ( isset( $GLOBALS['__test_block_templates'][ $id ] ) ) {
			return (object) $GLOBALS['__test_block_templates'][ $id ];
		}
		return null;
	}
}
if ( ! function_exists( 'parse_blocks' ) ) {
	function parse_blocks( $content ) {
		// Minimal parser sufficient for tests — looks for `wp:NAME` markers.
		if ( '' === trim( (string) $content ) ) { return array(); }
		preg_match_all( '/<!--\s*wp:([a-z0-9_\-\/]+)/i', (string) $content, $m );
		$blocks = array();
		foreach ( $m[1] as $name ) {
			$blocks[] = array(
				'blockName'   => 'core/' === substr( $name, 0, 5 ) ? $name : ( false === strpos( $name, '/' ) ? 'core/' . $name : $name ),
				'attrs'       => array(),
				'innerBlocks' => array(),
			);
		}
		return $blocks;
	}
}

// AI helper stubs (mirror plugin's tests/health-checks.php pattern).
$GLOBALS['__test_ai_call_count']      = 0;
$GLOBALS['__test_ai_last_prompt']     = '';
$GLOBALS['__test_ai_last_system']     = '';
$GLOBALS['__test_ai_response']        = null; // string | WP_Error | null
$GLOBALS['__test_ai_available']       = true;
$GLOBALS['__test_ai_helper_disabled'] = false;

if ( ! function_exists( 'snt_ai_generate_with_constraints' ) ) {
	function snt_ai_generate_with_constraints( $prompt, $system, $max_tokens = 256 ) {
		$GLOBALS['__test_ai_call_count']++;
		$GLOBALS['__test_ai_last_prompt'] = $prompt;
		$GLOBALS['__test_ai_last_system'] = $system;
		if ( null !== $GLOBALS['__test_ai_response'] ) {
			return $GLOBALS['__test_ai_response'];
		}
		return new WP_Error( 'snt_ai_unavailable', 'no fixture' );
	}
}
if ( ! function_exists( 'snt_ai_extract_post_text' ) ) {
	function snt_ai_extract_post_text( $post_id, $words = 1000 ) {
		$p = get_post( $post_id );
		return $p && isset( $p->post_content ) ? (string) $p->post_content : '';
	}
}

// Update-integration helper stub for get-latest-theme-tag (v9.9.0).
// The real sn_gh_latest_theme_tag() lives in inc/wp-update-integration.php
// (not loaded here). Controllable via $GLOBALS['__test_latest_tag'] so the
// behavioral block can exercise both the tag-returned and null paths.
$GLOBALS['__test_latest_tag']     = 'v9.5.0'; // string|null returned by the stub
$GLOBALS['__test_latest_tag_arg'] = null;     // captures the force_refresh arg
if ( ! function_exists( 'sn_gh_latest_theme_tag' ) ) {
	function sn_gh_latest_theme_tag( $force_refresh = false ) {
		$GLOBALS['__test_latest_tag_arg'] = $force_refresh;
		return $GLOBALS['__test_latest_tag'];
	}
}

// Abilities API stubs - capture registrations so tests can introspect them.
$GLOBALS['__test_registered_categories'] = array();
$GLOBALS['__test_registered_abilities']  = array();

if ( ! function_exists( 'wp_register_ability_category' ) ) {
	function wp_register_ability_category( $slug, $args ) {
		$GLOBALS['__test_registered_categories'][ $slug ] = $args;
		return true;
	}
}
if ( ! function_exists( 'wp_has_ability_category' ) ) {
	function wp_has_ability_category( $slug ) {
		return isset( $GLOBALS['__test_registered_categories'][ $slug ] );
	}
}
if ( ! function_exists( 'wp_register_ability' ) ) {
	function wp_register_ability( $slug, $args ) {
		$GLOBALS['__test_registered_abilities'][ $slug ] = $args;
		return true;
	}
}

// Data-source stubs for the v10.29.0 SEO diagnostics abilities. The SUT
// (abilities-registration.php) does not pull in seo-route-meta.php / llms-txt.php,
// so these stand in for those modules' generators — deterministic fixtures the
// execute_callbacks read at call time.
if ( ! function_exists( 'sn_seo_page_descriptions' ) ) {
	function sn_seo_page_descriptions() {
		return array( 'about' => 'About desc.', 'services' => 'Services desc.', 'music' => 'Music desc.' );
	}
}
if ( ! function_exists( 'sn_llms_txt_recent_notes' ) ) {
	function sn_llms_txt_recent_notes( $limit = 40 ) {
		return array( array( 'title' => 'Note one', 'url' => '/notes/one', 'summary' => 's' ) );
	}
}
if ( ! function_exists( 'sn_llms_txt_body' ) ) {
	function sn_llms_txt_spanish_pages() { return array( array( 'title' => 'Inicio', 'url' => '/inicio/', 'summary' => 's' ) ); }
	function sn_llms_txt_body( $full = false, $notes = array(), $pillars = array(), $topics = array(), $count = null, $spanish = array() ) {
		// #311: the route passes the pillar descriptors as the third argument;
		// the ability must too, or its body lacks the "Pillar essays" section.
		$GLOBALS['__test_llms_body_pillars'] = $pillars;
		$GLOBALS['__test_llms_body_spanish'] = $spanish;
		return $full ? ( "# llms-full\n" . count( (array) $notes ) . ' notes' ) : '# llms index';
	}
}

// --- Load the system under test ---------------------------------------
// Placed AFTER all WP + AI stubs so add_action / wp_register_ability
// calls inside the SUT land on the no-op stubs above. Placed BEFORE the
// harness helpers so test blocks below can introspect $GLOBALS state
// the SUT may have seeded at load time.
// v12.0.0: the ability enumerates every palette the site can present via
// inc/palettes.php. Loaded here with a real theme root so the fixture reads the
// SHIPPED theme.json and styles/*.json, the same files the
// runtime reads. Stubbing the palettes instead would make this suite agree with
// a fixture rather than with the theme, which is the failure mode that let a
// flat one-palette contract survive three shipped palettes.
if ( ! function_exists( 'get_theme_file_path' ) ) {
	function get_theme_file_path( $p = '' ) { return dirname( __DIR__ ) . '/' . ltrim( $p, '/' ); }
}
require_once __DIR__ . '/../inc/palettes.php';

require_once __DIR__ . '/../inc/abilities-registration.php';

// --- Harness -----------------------------------------------------------
$pass = 0; $fail = 0;
function ha_eq( $expected, $actual, $msg ) {
	global $pass, $fail;
	if ( $expected === $actual ) {
		$pass++;
		echo "  PASS: $msg\n";
	} else {
		$fail++;
		echo "  FAIL: $msg\n    Expected: " . var_export( $expected, true ) . "\n    Actual:   " . var_export( $actual, true ) . "\n";
	}
}
function ha_true( $cond, $msg ) {
	global $pass, $fail;
	if ( $cond ) { $pass++; echo "  PASS: $msg\n"; } else { $fail++; echo "  FAIL: $msg\n"; }
}

/** What an ability writes to the PHP error log when the model answers $reply. */
function ha_log_of( $ability, $input, $reply ) {
	$file = tempnam( sys_get_temp_dir(), 'sn-log' );
	$old  = ini_set( 'error_log', $file );
	$GLOBALS['__test_ai_response'] = $reply;
	call_user_func( $ability['execute_callback'], $input );
	ini_set( 'error_log', (string) $old );
	$log = (string) file_get_contents( $file );
	unlink( $file );
	return $log;
}

/**
 * Resets all fixture globals between test blocks. Call at top of each
 * test block in Tasks 3-14 to prevent state bleed (e.g. AI call counter,
 * registered-ability cache, post fixtures from a prior block).
 */
function ha_reset() {
	$GLOBALS['__test_global_settings']       = array();
	$GLOBALS['__test_posts']                  = array();
	$GLOBALS['__test_reading_times']          = array();
	$GLOBALS['__test_block_templates']        = array();
	$GLOBALS['__test_ai_response']            = null;
	$GLOBALS['__test_ai_call_count']          = 0;
	$GLOBALS['__test_ai_last_prompt']         = '';
	$GLOBALS['__test_ai_last_system']         = '';
	$GLOBALS['__test_ai_available']           = true;
	$GLOBALS['__test_ai_helper_disabled']     = false;
	$GLOBALS['__test_registered_categories']  = array();
	$GLOBALS['__test_registered_abilities']   = array();
}

// --- Baseline smoke tests (Task 2) -------------------------------------
// Verifies the SUT loads cleanly, categories register defensively (no
// _doing_it_wrong on double-call), and the abilities-registration
// entry point is callable even before Tasks 3-14 populate it.

echo "\nTest: sn_theme_register_ability_categories registers 3 categories\n";
ha_reset();
sn_theme_register_ability_categories();
ha_eq( 3, count( $GLOBALS['__test_registered_categories'] ), 'three categories registered' );
ha_true( isset( $GLOBALS['__test_registered_categories']['diagnostics'] ), 'diagnostics category present' );
ha_true( isset( $GLOBALS['__test_registered_categories']['content'] ), 'content category present' );
ha_true( isset( $GLOBALS['__test_registered_categories']['ai-generation'] ), 'ai-generation category present' );

echo "\nTest: sn_theme_register_ability_categories is idempotent (no double-registration)\n";
ha_reset();
sn_theme_register_ability_categories();
$first_call_categories = $GLOBALS['__test_registered_categories'];
sn_theme_register_ability_categories();
ha_eq( count( $first_call_categories ), count( $GLOBALS['__test_registered_categories'] ), 'second call does not re-register' );
ha_eq( 3, count( $GLOBALS['__test_registered_categories'] ), 'still exactly three categories after second call' );

echo "\nTest: sn_theme_register_abilities is callable\n";
ha_reset();
ha_true( function_exists( 'sn_theme_register_abilities' ), 'sn_theme_register_abilities function defined' );
sn_theme_register_abilities();
ha_true( count( $GLOBALS['__test_registered_abilities'] ) >= 1, 'at least one ability registered (populated incrementally in Tasks 3-14)' );

echo "\nTest: brand-voice texts defined\n";
ha_true( defined( 'SN_THEME_NOTES_VOICE_SYSTEM' ), 'SN_THEME_NOTES_VOICE_SYSTEM defined' );
ha_true( strlen( sn_theme_brand_voice_system() ) > 200, 'the brand voice has substantive content' );
$served = $GLOBALS['__test_global_settings'];
$GLOBALS['__test_global_settings'] = array(
	'color'      => array( 'palette' => array( 'theme' => array( array( 'slug' => 'blood', 'color' => '#111111' ) ), 'custom' => array( array( 'slug' => 'blood', 'color' => '#123456' ) ) ) ),
	'typography' => array( 'fontFamilies' => array( 'theme' => array( array( 'slug' => 'body', 'name' => 'Inter' ), array( 'slug' => 'heading', 'name' => 'Besley' ), array( 'slug' => 'x', 'name' => 'Other' ) ) ) ),
);
ha_true( str_contains( sn_theme_brand_voice_system(), '(#123456)' ), 'the brand voice names the accent the site serves, a saved copy included' );
ha_true( str_contains( sn_theme_brand_voice_system(), '(Besley + Inter)' ), 'the brand voice names the two fonts the site serves, the heading font first' );
$GLOBALS['__test_global_settings'] = $served;
ha_true( strlen( SN_THEME_NOTES_VOICE_SYSTEM ) > 200, 'notes voice constant has substantive content' );

// --- Per-ability test blocks added in Tasks 3-14 ----------------------

// ─── Test: get-design-tokens ─────────────────────────────────────
echo "\nTest signal-and-noise/get-design-tokens\n";
ha_reset();
// Re-seed the global settings fixture (ha_reset emptied it).
$GLOBALS['__test_global_settings'] = array(
	'color'      => array(
		'palette' => array(
			array( 'slug' => 'void',    'color' => '#ffffff', 'name' => 'Void' ),
			array( 'slug' => 'asphalt', 'color' => '#f5f5f5', 'name' => 'Asphalt' ),
			array( 'slug' => 'bone',    'color' => '#000000', 'name' => 'Bone' ),
			array( 'slug' => 'blood',   'color' => '#e00404', 'name' => 'Blood' ),
		),
	),
	'typography' => array(
		'fontFamilies' => array(
			array( 'slug' => 'heading', 'name' => 'Heading', 'fontFamily' => 'Bebas Neue' ),
			array( 'slug' => 'body',    'name' => 'Body',    'fontFamily' => 'DM Mono' ),
		),
		'fontSizes'    => array(
			array( 'slug' => 'small',  'size' => '0.8rem',  'name' => 'Small' ),
			array( 'slug' => 'medium', 'size' => '1rem',    'name' => 'Medium' ),
			array( 'slug' => 'large',  'size' => '1.25rem', 'name' => 'Large' ),
		),
	),
	'spacing'    => array(
		'spacingScale' => array( 'steps' => 7 ),
		'spacingSizes' => array(
			array( 'slug' => '40', 'size' => '1rem',   'name' => 'Small' ),
			array( 'slug' => '50', 'size' => '1.5rem', 'name' => 'Medium' ),
		),
	),
);
sn_theme_register_abilities();
ha_true(
	isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/get-design-tokens'] ),
	'get-design-tokens is registered'
);
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/get-design-tokens'];
ha_eq( 'diagnostics', $ability['category'], 'category is diagnostics' );
ha_true( is_callable( $ability['execute_callback'] ), 'execute_callback is callable' );

$result = call_user_func( $ability['execute_callback'], array() );
ha_true( is_array( $result ), 'returns array (not WP_Error) in happy path' );
ha_true( isset( $result['colors'] ),     'output has colors key' );
ha_true( isset( $result['typography'] ), 'output has typography key' );
ha_true( isset( $result['spacing'] ),    'output has spacing key' );
ha_true( isset( $result['version'] ),    'output has version key' );
// v12.0.0: origin-flattening is unchanged; it now applies inside `light`.
ha_eq( '#ffffff', $result['colors']['resolved']['void'],  'void color flattened from palette (resolved)' );
ha_eq( '#e00404', $result['colors']['resolved']['blood'], 'blood color flattened from palette (resolved)' );
ha_true( ! isset( $result['colors']['void'] ), 'the old flat colors map is removed' );
ha_eq( 2, count( $result['typography']['fontFamilies'] ), 'typography.fontFamilies passthrough' );

// ─── Test: get-seo-route-meta (v10.29.0) ─────────────────────────
echo "\nTest signal-and-noise/get-seo-route-meta\n";
ha_reset();
sn_theme_register_abilities();
ha_true( isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/get-seo-route-meta'] ), 'get-seo-route-meta is registered' );
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/get-seo-route-meta'];
ha_eq( 'diagnostics', $ability['category'], 'category is diagnostics' );
ha_true( true === ( $ability['meta']['annotations']['readonly'] ?? false ), 'annotated readonly' );
ha_true( is_callable( $ability['execute_callback'] ), 'execute_callback is callable' );
$all = call_user_func( $ability['execute_callback'], array() );
ha_true( is_array( $all ) && isset( $all['routes'], $all['count'] ), 'returns routes + count' );
ha_eq( 3, $all['count'], 'no filter → every route (stub map has 3)' );
ha_eq( '/about', $all['routes'][0]['path'], 'path is /slug' );
ha_eq( 'About desc.', $all['routes'][0]['description'], 'description passed through from the map' );
$one = call_user_func( $ability['execute_callback'], array( 'slug' => '/services' ) );
ha_eq( 1, $one['count'], 'a path-form slug filters to exactly one route' );
ha_eq( 'services', $one['routes'][0]['slug'], 'the filtered route is the requested slug' );
$none = call_user_func( $ability['execute_callback'], array( 'slug' => 'nope' ) );
ha_eq( 0, $none['count'], 'unknown slug → empty (count 0)' );

// ─── Test: get-llms-txt (v10.29.0) ───────────────────────────────
echo "\nTest signal-and-noise/get-llms-txt\n";
ha_reset();
sn_theme_register_abilities();
ha_true( isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/get-llms-txt'] ), 'get-llms-txt is registered' );
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/get-llms-txt'];
ha_eq( 'diagnostics', $ability['category'], 'category is diagnostics' );
ha_true( is_callable( $ability['execute_callback'] ), 'execute_callback is callable' );
$idx = call_user_func( $ability['execute_callback'], array() );
ha_true( is_array( $idx ) && isset( $idx['variant'], $idx['content'], $idx['bytes'] ), 'returns variant + content + bytes' );
ha_eq( 'index', $idx['variant'], 'default variant is index' );
ha_true( strpos( $idx['content'], 'llms index' ) !== false, 'index content comes from the body builder' );
ha_eq( strlen( $idx['content'] ), $idx['bytes'], 'bytes equals content length' );
ha_eq( array( 'Inicio' ), array_column( $GLOBALS['__test_llms_body_spanish'], 'title' ), 'the Spanish pages are passed to the body builder, as the /llms.txt route does' );
$full = call_user_func( $ability['execute_callback'], array( 'full' => true ) );
ha_eq( 'full', $full['variant'], 'full=true → full variant' );
ha_true( strpos( $full['content'], 'llms-full' ) !== false, 'full variant renders the full body' );
ha_true( strpos( $full['content'], '1 notes' ) !== false, 'recent Notes are fetched + passed ONLY for the full variant' );
// Seed the descriptor memo (the seam sn_theme_pillar_descriptors() reads) so
// the pin is non-vacuous; cleared afterwards so later blocks derive their own.
$GLOBALS['sn_theme_pillar_descriptors_memo'] = array(
	array( 'slug' => 'provenance/over-detection', 'title' => 'Provenance Over Detection', 'dek' => 'd', 'last_path' => 'over-detection', 'date' => '2026-05-07', 'designation' => '' ),
);
$GLOBALS['__test_llms_body_pillars'] = null;
$full = call_user_func( $ability['execute_callback'], array( 'full' => true ) );
ha_eq( $GLOBALS['sn_theme_pillar_descriptors_memo'], $GLOBALS['__test_llms_body_pillars'], 'pillar descriptors are passed to the body builder, as the /llms.txt route does (#311)' );
unset( $GLOBALS['sn_theme_pillar_descriptors_memo'] );

// ─── Test: list-block-patterns ───────────────────────────────────
echo "\nTest signal-and-noise/list-block-patterns\n";
ha_reset();
// Re-seed the patterns + categories registry (they live as static
// singletons, so we have to clear + repopulate to isolate this block).
WP_Block_Patterns_Registry::get_instance()->patterns = array(
	array(
		'name'           => 'signal-and-noise/hero-dossier',
		'title'          => 'Hero — Dossier',
		'description'    => 'Title block with industrial spec-sheet header.',
		'categories'     => array( 'signal-noise' ),
		'keywords'       => array( 'hero', 'header' ),
		'viewport_width' => 1200,
		'content'        => '<!-- wp:heading -->{{TITLE}}<!-- /wp:heading -->',
	),
	array(
		'name'           => 'signal-and-noise/section-constrained',
		'title'          => 'Section — Constrained',
		'description'    => 'Constrained-width section block.',
		'categories'     => array( 'signal-noise' ),
		'keywords'       => array( 'section' ),
		'viewport_width' => 1200,
		'content'        => '<!-- wp:paragraph -->{{COPY}}<!-- /wp:paragraph -->',
	),
);
WP_Block_Pattern_Categories_Registry::get_instance()->categories = array(
	array( 'name' => 'signal-noise', 'label' => 'Signal & Noise' ),
);
sn_theme_register_abilities();
ha_true(
	isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/list-block-patterns'] ),
	'list-block-patterns is registered'
);
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/list-block-patterns'];
ha_eq( 'content', $ability['category'], 'category is content' );

$result = call_user_func( $ability['execute_callback'], array() );
ha_true( is_array( $result ), 'returns array' );
ha_true( isset( $result['patterns'] ) && is_array( $result['patterns'] ), 'has patterns array' );
ha_true( isset( $result['categories'] ) && is_array( $result['categories'] ), 'has categories array' );
ha_eq( 2, count( $result['patterns'] ), 'returns 2 patterns from fixture' );
ha_eq( 'signal-and-noise/hero-dossier', $result['patterns'][0]['name'], 'first pattern name passthrough' );
ha_eq( 'Hero — Dossier', $result['patterns'][0]['title'], 'title preserved' );
ha_eq( 1, count( $result['categories'] ), 'returns 1 category from fixture' );

// Category filter input
$filtered = call_user_func( $ability['execute_callback'], array( 'category' => 'signal-noise' ) );
ha_eq( 2, count( $filtered['patterns'] ), 'category=signal-noise returns both fixture patterns' );

$empty = call_user_func( $ability['execute_callback'], array( 'category' => 'nonexistent-cat' ) );
ha_eq( 0, count( $empty['patterns'] ), 'unmatched category returns 0 patterns' );

// ─── Test: get-active-template-structure ─────────────────────────
echo "\nTest signal-and-noise/get-active-template-structure\n";
ha_reset();

// Seed a fixture template.
$GLOBALS['__test_block_templates']['signal-and-noise//page'] = array(
	'slug'    => 'page',
	'id'      => 'signal-and-noise//page',
	'content' => '<!-- wp:template-part {"slug":"header"} /--><!-- wp:post-content /--><!-- wp:template-part {"slug":"footer"} /-->',
);
// #310: a slug-matched template outranks the generic one, as in core's
// hierarchy (page-{post_name} before page). One block, so the two are
// distinguishable by count as well as by slug.
$GLOBALS['__test_block_templates']['signal-and-noise//page-about'] = array(
	'slug'    => 'page-about',
	'id'      => 'signal-and-noise//page-about',
	'content' => '<!-- wp:post-content /-->',
);
// Seed a fixture post resolving to that template.
$GLOBALS['__test_posts'][42] = array(
	'ID'          => 42,
	'post_type'   => 'page',
	'post_status' => 'publish',
	'post_name'   => 'about',
	'post_title'  => 'About',
);

sn_theme_register_abilities();
ha_true(
	isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/get-active-template-structure'] ),
	'get-active-template-structure is registered'
);
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/get-active-template-structure'];
ha_eq( 'diagnostics', $ability['category'], 'category is diagnostics' );

$result = call_user_func( $ability['execute_callback'], array( 'post_id' => 42 ) );
ha_true( is_array( $result ), 'returns array' );
ha_eq( 'page-about', $result['template_slug'], 'resolves template_slug=page-about (slug-matched template wins, #310)' );
ha_true( isset( $result['blocks'] ) && is_array( $result['blocks'] ), 'has blocks array' );
ha_eq( 1, count( $result['blocks'] ), 'blocks come from page-about, not page' );

$result_slug = call_user_func( $ability['execute_callback'], array( 'slug' => 'about', 'post_type' => 'page' ) );
ha_true( is_array( $result_slug ), 'slug input also resolves' );
ha_eq( 'page-about', $result_slug['template_slug'], 'slug->template_slug=page-about' );

// Without a slug-matched template the generic one is the fallback.
unset( $GLOBALS['__test_block_templates']['signal-and-noise//page-about'] );
$result_generic = call_user_func( $ability['execute_callback'], array( 'post_id' => 42 ) );
ha_eq( 'page', $result_generic['template_slug'], 'falls back to page when page-about is absent' );
ha_eq( 3, count( $result_generic['blocks'] ), 'fallback blocks come from page' );

$missing = call_user_func( $ability['execute_callback'], array( 'post_id' => 9999 ) );
ha_true( is_wp_error( $missing ), 'missing post returns WP_Error' );

// ─── Test: get-theme-version ─────────────────────────────────────
echo "\nTest signal-and-noise/get-theme-version\n";
ha_reset();
sn_theme_register_abilities();
ha_true(
	isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/get-theme-version'] ),
	'get-theme-version is registered'
);
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/get-theme-version'];
ha_eq( 'diagnostics', $ability['category'], 'category is diagnostics' );

$result = call_user_func( $ability['execute_callback'], array() );
ha_true( is_array( $result ), 'returns array' );
ha_eq( '9.1.0', $result['theme_version'], 'theme_version from stub' );
ha_eq( 'Signal & Noise', $result['theme_name'], 'theme_name from stub' );
ha_eq( true,  $result['is_block_theme'], 'is_block_theme true' );
ha_eq( true,  $result['supports_fse'],   'supports_fse true' );
ha_eq( '7.0.0', $result['wp_version'],   'wp_version from stub' );
ha_eq( 'signal-and-noise', $result['theme_template'], 'theme_template = stylesheet for non-child' );

// ─── Test: get-page-notes-pillars ────────────────────────────────
echo "\nTest signal-and-noise/get-page-notes-pillars\n";
ha_reset();

// Re-seed reading times (ha_reset cleared them).
$GLOBALS['__test_reading_times'] = array(
	'provenance/over-detection' => '7 min',
	'provenance/as-substrate'   => '6 min',
);

// v10.46.0: descriptors are DERIVED — seed the /provenance/ hub page and its
// published children (the dynamic source), replacing the retired hardcode.
$GLOBALS['__test_posts'][1490] = array(
	'ID' => 1490, 'post_name' => 'provenance', 'post_title' => 'Provenance',
	'post_type' => 'page', 'post_status' => 'publish',
);
$GLOBALS['__test_page_children'] = array(
	(object) array( 'post_name' => 'over-detection', 'post_title' => 'Provenance Over Detection', 'post_excerpt' => "Detection chases what isn't. Provenance proves what is.", 'post_date' => '2026-05-07 12:28:28' ),
	(object) array( 'post_name' => 'as-substrate', 'post_title' => 'Provenance as Substrate', 'post_excerpt' => 'Music files need fingerprints, not name tags.', 'post_date' => '2026-05-07 14:08:50' ),
	(object) array( 'post_name' => 'verify', 'post_title' => 'Verify a Note', 'post_excerpt' => 'How to verify.', 'post_date' => '2026-07-09 13:09:30' ),
);

// Seed the Pages behind the pillar slugs so url + last_modified resolve. They
// are CHILDREN of the hub (post_parent 1490), as every live pillar is (#314).
$GLOBALS['__test_posts'][101] = array(
	'ID'                => 101,
	'post_name'         => 'over-detection',
	'post_parent'       => 1490,
	'post_title'        => 'Provenance Over Detection',
	'post_modified'     => '2026-03-15 12:00:00',
	'post_modified_gmt' => '2026-03-15 12:00:00',
	'post_type'         => 'page',
	'post_status'       => 'publish',
);
$GLOBALS['__test_posts'][102] = array(
	'ID'                => 102,
	'post_name'         => 'as-substrate',
	'post_parent'       => 1490,
	'post_title'        => 'Provenance as Substrate',
	'post_modified'     => '2026-05-10 12:00:00',
	'post_modified_gmt' => '2026-05-10 12:00:00',
	'post_type'         => 'page',
	'post_status'       => 'publish',
);

sn_theme_register_abilities();
ha_true(
	isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/get-page-notes-pillars'] ),
	'get-page-notes-pillars is registered'
);
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/get-page-notes-pillars'];
ha_eq( 'content', $ability['category'], 'category is content' );

$result = call_user_func( $ability['execute_callback'], array() );
ha_true( is_array( $result ),                                'returns array' );
ha_true( isset( $result['pillars'] ),                        'has pillars key' );
ha_eq( 2, count( $result['pillars'] ),                       'returns 2 pillars (project-defined)' );
ha_eq( 'provenance/over-detection', $result['pillars'][0]['slug'], 'pillar 1 slug' );
ha_eq( 'Provenance Over Detection', $result['pillars'][0]['title'], 'pillar 1 title' );
ha_true( false !== strpos( $result['pillars'][0]['url'], '/provenance/over-detection' ), 'pillar 1 url contains slug' );
ha_eq( 'provenance/as-substrate', $result['pillars'][1]['slug'], 'pillar 2 slug' );
ha_true( isset( $result['pillars'][0]['reading_time_minutes'] ), 'reading_time_minutes present' );
// #314: the child Page resolves by its full path, so last_modified is populated.
ha_eq( '2026-03-15', $result['pillars'][0]['last_modified'], 'pillar 1 last_modified resolves through the hub path (#314)' );
ha_eq( '2026-05-10', $result['pillars'][1]['last_modified'], 'pillar 2 last_modified resolves through the hub path (#314)' );
// v10.47.0: designation is additive output — '' on the hub-children fallback
// path this fixture seeds (no _sn_pillar-flagged Pages).
ha_true( isset( $result['pillars'][0]['designation'] ) && '' === $result['pillars'][0]['designation'], 'designation present, empty on the fallback path' );

// ─── Test: get-reading-time-for-slug ─────────────────────────────
echo "\nTest signal-and-noise/get-reading-time-for-slug\n";
ha_reset();

// Re-seed reading times (ha_reset cleared them).
$GLOBALS['__test_reading_times'] = array(
	'provenance/over-detection' => '7 min',
	'provenance/as-substrate'   => '6 min',
);
// v9.15.5: the ability now resolves the page (get_page_by_path) and gates on
// viewability before returning a reading time, so the legitimate happy-path
// slug must resolve to a publicly-viewable page fixture.
$GLOBALS['__test_posts'][1490] = array(
	'ID' => 1490, 'post_name' => 'provenance', 'post_title' => 'Provenance',
	'post_type' => 'page', 'post_status' => 'publish',
);
$GLOBALS['__test_posts']['rt'] = array(
	'ID'          => 770,
	'post_type'   => 'page',
	'post_name'   => 'over-detection',
	'post_parent' => 1490,
	'post_status' => 'publish',
);
// v11.2.2: minutes now come straight from the plugin's sn_get_reading_time
// (225 wpm source of truth) instead of parsing the shortcode string.
$GLOBALS['__test_reading_minutes'] = array( 770 => 7 );
// A real published POST — pre-fix the page-only resolver returned uniform 0.
$GLOBALS['__test_posts']['rt-post'] = array(
	'ID'           => 771,
	'post_type'    => 'post',
	'post_name'    => 'provenance-signs-the-claim-not-the-truth',
	'post_status'  => 'publish',
	'post_content' => implode( ' ', array_fill( 0, 556, 'word' ) ),
);
// A draft POST — the uniform-0 oracle gate must hold for posts too.
$GLOBALS['__test_posts']['rt-draft'] = array(
	'ID'           => 772,
	'post_type'    => 'post',
	'post_name'    => 'secret-draft-post',
	'post_status'  => 'draft',
	'post_content' => implode( ' ', array_fill( 0, 900, 'word' ) ),
);

sn_theme_register_abilities();
ha_true(
	isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/get-reading-time-for-slug'] ),
	'get-reading-time-for-slug is registered'
);
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/get-reading-time-for-slug'];
ha_eq( 'content', $ability['category'], 'category is content' );

$result = call_user_func( $ability['execute_callback'], array( 'slug' => 'provenance/over-detection' ) );
ha_true( is_array( $result ),                          'returns array' );
ha_eq( 'provenance/over-detection', $result['slug'],   'echoes input slug' );
ha_eq( 7, $result['minutes'],                          'parses 7 from "7 min" fixture' );
ha_true( isset( $result['wpm_basis'] ),                'wpm_basis included' );

// Unknown slug returns minutes=0 (fixture stub returns "5 min" default but no real lookup).
$missing = call_user_func( $ability['execute_callback'], array( 'slug' => 'nonexistent' ) );
ha_eq( 'nonexistent', $missing['slug'], 'echoes nonexistent slug' );
ha_true( $missing['minutes'] >= 0, 'minutes is non-negative for unknown slug' );

// v11.2.2: a published POST resolves (556 words / 225 wpm → 3) — pre-fix the
// page-only get_page_by_path gate returned the uniform 0 for every post.
$post_rt = call_user_func( $ability['execute_callback'], array( 'slug' => 'provenance-signs-the-claim-not-the-truth' ) );
ha_eq( 3, is_array( $post_rt ) ? $post_rt['minutes'] : -1, 'published post: minutes computed directly (ceil(556/225)=3)' );
// A draft post keeps the uniform 0 — indistinguishable from a missing slug.
$draft_rt = call_user_func( $ability['execute_callback'], array( 'slug' => 'secret-draft-post' ) );
ha_eq( 0, is_array( $draft_rt ) ? $draft_rt['minutes'] : -1, 'draft post: uniform minutes=0 (oracle gate holds for posts)' );

// ─── Test: get-design-system-summary ─────────────────────────────
echo "\nTest signal-and-noise/get-design-system-summary\n";
ha_reset();
// Re-seed the global settings fixture (ha_reset emptied it).
$GLOBALS['__test_global_settings'] = array(
	'color'      => array(
		'palette' => array(
			array( 'slug' => 'void',    'color' => '#ffffff', 'name' => 'Void' ),
			array( 'slug' => 'asphalt', 'color' => '#f5f5f5', 'name' => 'Asphalt' ),
			array( 'slug' => 'bone',    'color' => '#000000', 'name' => 'Bone' ),
			array( 'slug' => 'blood',   'color' => '#e00404', 'name' => 'Blood' ),
		),
	),
	'typography' => array(
		'fontFamilies' => array(
			array( 'slug' => 'heading', 'name' => 'Heading', 'fontFamily' => 'Bebas Neue' ),
			array( 'slug' => 'body',    'name' => 'Body',    'fontFamily' => 'DM Mono' ),
		),
		'fontSizes'    => array(
			array( 'slug' => 'small',  'size' => '0.8rem',  'name' => 'Small' ),
			array( 'slug' => 'medium', 'size' => '1rem',    'name' => 'Medium' ),
			array( 'slug' => 'large',  'size' => '1.25rem', 'name' => 'Large' ),
		),
	),
	'spacing'    => array(
		'spacingScale' => array( 'steps' => 7 ),
		'spacingSizes' => array(
			array( 'slug' => '40', 'size' => '1rem',   'name' => 'Small' ),
			array( 'slug' => '50', 'size' => '1.5rem', 'name' => 'Medium' ),
		),
	),
);
sn_theme_register_abilities();
ha_true(
	isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/get-design-system-summary'] ),
	'get-design-system-summary is registered'
);
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/get-design-system-summary'];
ha_eq( 'diagnostics', $ability['category'], 'category is diagnostics' );

// Default = markdown.
$md = call_user_func( $ability['execute_callback'], array() );
ha_true( is_array( $md ), 'returns array' );
ha_eq( 'markdown', $md['format'], 'default format is markdown' );
ha_true( false !== strpos( $md['summary'], '## Colors' ),     'markdown has Colors heading' );
ha_true( false !== strpos( $md['summary'], '## Typography' ), 'markdown has Typography heading' );
ha_true( false !== strpos( $md['summary'], 'void'   ),        'markdown lists void color slug' );
ha_true( $md['token_estimate'] > 0,                            'token_estimate computed' );

// Compact-text format.
$compact = call_user_func( $ability['execute_callback'], array( 'format' => 'compact-text' ) );
ha_eq( 'compact-text', $compact['format'], 'compact format echoed' );
ha_true( false !== strpos( $compact['summary'], 'colors:' ), 'compact summary leads with colors:' );
ha_true( $compact['token_estimate'] < $md['token_estimate'], 'compact is smaller than markdown' );

// JSON format = passthrough of get-design-tokens.
$json = call_user_func( $ability['execute_callback'], array( 'format' => 'json' ) );
ha_eq( 'json', $json['format'], 'json format echoed' );
$decoded = json_decode( $json['summary'], true );
ha_true( is_array( $decoded ),                'json summary is parseable' );
ha_true( isset( $decoded['colors']['resolved']['void'] ), 'json contains tokens passthrough (identity-keyed struct)' );

// ─── Test: ai-generate-page-note-summary ─────────────────────────
echo "\nTest signal-and-noise/ai-generate-page-note-summary\n";
ha_reset();

// Seed a post for the summarizer.
$GLOBALS['__test_posts'][200] = array(
	'ID'           => 200,
	'post_title'   => 'Provenance is the substrate',
	'post_content' => 'Music files need fingerprints, not name tags. Provenance is the substrate everything else rides on.',
	'post_type'    => 'post',
	'post_status'  => 'publish',
);

sn_theme_register_abilities();
ha_true(
	isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/ai-generate-page-note-summary'] ),
	'ai-generate-page-note-summary is registered'
);
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/ai-generate-page-note-summary'];
ha_eq( 'ai-generation', $ability['category'], 'category is ai-generation' );

// Scenario 1: AI helper disabled → ai_helper_unavailable.
$GLOBALS['__test_ai_helper_disabled'] = true;
$err = call_user_func( $ability['execute_callback'], array( 'post_id' => 200 ) );
ha_true( is_wp_error( $err ), 'returns WP_Error when AI helper disabled' );
ha_eq( 'ai_helper_unavailable', $err->code, 'error code is ai_helper_unavailable' );
$GLOBALS['__test_ai_helper_disabled'] = false;

// Scenario 2: happy path.
$GLOBALS['__test_ai_response']     = 'Provenance is the catalog substrate music files inherit when fingerprints replace name tags.';
$GLOBALS['__test_ai_call_count']   = 0;
$result = call_user_func( $ability['execute_callback'], array( 'post_id' => 200, 'max_words' => 25 ) );
ha_true( is_array( $result ),                                 'happy path returns array' );
ha_eq( 200,            $result['post_id'],                    'echoes post_id' );
ha_true( '' !== $result['summary'],                            'summary non-empty' );
ha_eq( 1, $GLOBALS['__test_ai_call_count'],                   'AI was called once' );
ha_true( false !== strpos( $GLOBALS['__test_ai_last_system'], 'Signal & Noise /notes' ), 'system instruction is the notes voice constant' );

// Scenario 3: AI returns WP_Error → propagates.
$GLOBALS['__test_ai_response'] = new WP_Error( 'snt_ai_unavailable', 'no key' );
$prop = call_user_func( $ability['execute_callback'], array( 'post_id' => 200 ) );
ha_true( is_wp_error( $prop ),                  'AI WP_Error propagated' );
ha_eq( 'snt_ai_unavailable', $prop->code,        'propagated code preserved' );

// Scenario 4: missing post → post_not_found.
$GLOBALS['__test_ai_response'] = 'irrelevant';
$gone = call_user_func( $ability['execute_callback'], array( 'post_id' => 99999 ) );
ha_true( is_wp_error( $gone ),                  'missing post → WP_Error' );
ha_eq( 'post_not_found', $gone->code,           'error code post_not_found' );

// ─── Test: ai-suggest-block-pattern ──────────────────────────────
echo "\nTest signal-and-noise/ai-suggest-block-pattern\n";
ha_reset();
// Re-seed pattern registry singleton (ha_reset doesn't touch it).
WP_Block_Patterns_Registry::get_instance()->patterns = array(
	array(
		'name'           => 'signal-and-noise/hero-dossier',
		'title'          => 'Hero — Dossier',
		'description'    => 'Title block with industrial spec-sheet header.',
		'categories'     => array( 'signal-noise' ),
		'keywords'       => array( 'hero', 'header' ),
		'viewport_width' => 1200,
		'content'        => '<!-- wp:heading -->{{TITLE}}<!-- /wp:heading -->',
	),
	array(
		'name'           => 'signal-and-noise/section-constrained',
		'title'          => 'Section — Constrained',
		'description'    => 'Constrained-width section block.',
		'categories'     => array( 'signal-noise' ),
		'keywords'       => array( 'section' ),
		'viewport_width' => 1200,
		'content'        => '<!-- wp:paragraph -->{{COPY}}<!-- /wp:paragraph -->',
	),
);
WP_Block_Pattern_Categories_Registry::get_instance()->categories = array(
	array( 'name' => 'signal-noise', 'label' => 'Signal & Noise' ),
);
sn_theme_register_abilities();

ha_true(
	isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/ai-suggest-block-pattern'] ),
	'ai-suggest-block-pattern is registered'
);
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/ai-suggest-block-pattern'];
ha_eq( 'ai-generation', $ability['category'], 'category is ai-generation' );

$draft = 'This is a draft talking about provenance and substrate as the foundation for music files.';

// Helper-unavailable.
$GLOBALS['__test_ai_helper_disabled'] = true;
$err = call_user_func( $ability['execute_callback'], array( 'draft_content' => $draft ) );
ha_true( is_wp_error( $err ),                       'helper unavailable → WP_Error' );
ha_eq( 'ai_helper_unavailable', $err->code,         'ai_helper_unavailable code' );
$GLOBALS['__test_ai_helper_disabled'] = false;

// Happy path — plain JSON.
$GLOBALS['__test_ai_response'] = wp_json_encode( array(
	'suggestions' => array(
		array( 'pattern_name' => 'signal-and-noise/hero-dossier', 'reasoning' => 'Strong header for a manifesto-style draft.', 'confidence' => 'high' ),
		array( 'pattern_name' => 'signal-and-noise/section-constrained', 'reasoning' => 'Body paragraphs fit constrained section.', 'confidence' => 'medium' ),
	),
) );
$result = call_user_func( $ability['execute_callback'], array( 'draft_content' => $draft ) );
ha_true( is_array( $result ),                         'happy path returns array' );
ha_eq( 2, count( $result['suggestions'] ),            'returns 2 suggestions' );
ha_eq( 'signal-and-noise/hero-dossier', $result['suggestions'][0]['pattern_name'], 'first suggestion pattern_name' );
ha_eq( 'high', $result['suggestions'][0]['confidence'], 'confidence preserved' );

// Markdown-fenced JSON (v3.7.0 lesson).
$GLOBALS['__test_ai_response'] = "```json\n" . wp_json_encode( array( 'suggestions' => array(
	array( 'pattern_name' => 'signal-and-noise/hero-dossier', 'reasoning' => 'r', 'confidence' => 'high' ),
) ) ) . "\n```";
$fenced = call_user_func( $ability['execute_callback'], array( 'draft_content' => $draft ) );
ha_true( is_array( $fenced ),                         'fenced JSON parses' );
ha_eq( 1, count( $fenced['suggestions'] ),            'fenced JSON yields 1 suggestion' );

// Malformed JSON → ai_malformed_response.
$GLOBALS['__test_ai_response'] = 'this is not json at all';
$malformed = call_user_func( $ability['execute_callback'], array( 'draft_content' => $draft ) );
ha_true( is_wp_error( $malformed ),                   'malformed → WP_Error' );
ha_eq( 'ai_malformed_response', $malformed->code,     'code is ai_malformed_response' );

// The log quotes the start of the reply as one JSON string: one line per entry.
$log = ha_log_of( $ability, array( 'draft_content' => $draft ), "not json\n[23-Dec-2026] second line\r\xC3" );
ha_eq( 1, substr_count( $log, "\n" ),                                            'a reply with line breaks is one line in the log' );
ha_true( false !== strpos( $log, 'malformed JSON: "not json\n[23-Dec-2026] second line\r\ufffd"' ), 'the log quotes the reply JSON-encoded' );

// Pattern name not in registry → dropped from suggestions.
$GLOBALS['__test_ai_response'] = wp_json_encode( array(
	'suggestions' => array(
		array( 'pattern_name' => 'signal-and-noise/hero-dossier',   'reasoning' => 'ok',  'confidence' => 'high' ),
		array( 'pattern_name' => 'signal-and-noise/does-not-exist', 'reasoning' => 'bad', 'confidence' => 'low' ),
	),
) );
$filtered = call_user_func( $ability['execute_callback'], array( 'draft_content' => $draft ) );
ha_eq( 1, count( $filtered['suggestions'] ),          'unknown pattern dropped' );
ha_eq( 'signal-and-noise/hero-dossier', $filtered['suggestions'][0]['pattern_name'], 'valid pattern kept' );

// Cap at 3.
$GLOBALS['__test_ai_response'] = wp_json_encode( array(
	'suggestions' => array(
		array( 'pattern_name' => 'signal-and-noise/hero-dossier',   'reasoning' => 'a', 'confidence' => 'high' ),
		array( 'pattern_name' => 'signal-and-noise/section-constrained', 'reasoning' => 'b', 'confidence' => 'medium' ),
		array( 'pattern_name' => 'signal-and-noise/hero-dossier',   'reasoning' => 'c', 'confidence' => 'low' ),
		array( 'pattern_name' => 'signal-and-noise/hero-dossier',   'reasoning' => 'd', 'confidence' => 'low' ),
	),
) );
$capped = call_user_func( $ability['execute_callback'], array( 'draft_content' => $draft ) );
ha_eq( 3, count( $capped['suggestions'] ), 'caps at 3 suggestions' );

// ─── Test: ai-validate-brand-alignment ───────────────────────────
echo "\nTest signal-and-noise/ai-validate-brand-alignment\n";
ha_reset();
// Re-seed palette so the SUT's internal call to sn_theme_ability_design_tokens()
// has something to hand back as palette context.
$GLOBALS['__test_global_settings'] = array(
	'color'      => array(
		'palette' => array(
			// One of WordPress's own defaults: every real site hands them over too.
			array( 'slug' => 'vivid-red', 'color' => '#cf2e2e', 'name' => 'Vivid red' ),
			array( 'slug' => 'void',  'color' => '#ffffff', 'name' => 'Void' ),
			array( 'slug' => 'bone',  'color' => '#000000', 'name' => 'Bone' ),
			array( 'slug' => 'blood', 'color' => '#e00404', 'name' => 'Blood' ),
		),
	),
	'typography' => array( 'fontFamilies' => array(), 'fontSizes' => array() ),
	'spacing'    => array( 'spacingScale' => array(), 'spacingSizes' => array() ),
);
sn_theme_register_abilities();

ha_true(
	isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/ai-validate-brand-alignment'] ),
	'ai-validate-brand-alignment is registered'
);
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/ai-validate-brand-alignment'];
ha_eq( 'ai-generation', $ability['category'], 'category is ai-generation' );

$sample_content = str_repeat( 'This is sample content that needs to be evaluated for brand alignment. ', 4 );

// Helper-unavailable.
$GLOBALS['__test_ai_helper_disabled'] = true;
$err = call_user_func( $ability['execute_callback'], array( 'content' => $sample_content ) );
ha_true( is_wp_error( $err ),                'helper unavailable → WP_Error' );
ha_eq( 'ai_helper_unavailable', $err->code,  'ai_helper_unavailable code' );
$GLOBALS['__test_ai_helper_disabled'] = false;

// Happy path.
$GLOBALS['__test_ai_response'] = wp_json_encode( array(
	'overall_score' => 72,
	'findings' => array(
		array( 'dimension' => 'voice',      'verdict' => 'drift',     'note' => 'Tone is too consumer-friendly.' ),
		array( 'dimension' => 'vocabulary', 'verdict' => 'off-brand', 'note' => "Word 'discover' doesn't fit SN." ),
		array( 'dimension' => 'palette_fit', 'verdict' => 'aligned',  'note' => 'No off-palette color references.' ),
	),
) );
$result = call_user_func( $ability['execute_callback'], array( 'content' => $sample_content ) );
ha_true( is_array( $result ),                       'happy path returns array' );
ha_eq( 72, $result['overall_score'],                'overall_score parsed' );
ha_eq( 3,  count( $result['findings'] ),            '3 findings returned' );
ha_eq( 'voice', $result['findings'][0]['dimension'], 'first finding dimension preserved' );
ha_true( false !== strpos( $GLOBALS['__test_ai_last_system'], 'brutalist' ), 'system uses brand voice constant' );
ha_true( false !== strpos( $GLOBALS['__test_ai_last_prompt'], "Brand palette slugs: void,bone,blood\n" ), 'the prompt lists the color names of theme.json, and no others' );

// A failed token read, as an error or as an exception, is the answer: without
// the palette there is nothing to compare with, so the AI is not asked.
$seeded = $GLOBALS['__test_global_settings'];
$asked  = $GLOBALS['__test_ai_call_count'];
$GLOBALS['__test_global_settings'] = array();
$hollow = call_user_func( $ability['execute_callback'], array( 'content' => $sample_content ) );
ha_eq( 'design_tokens_empty', is_wp_error( $hollow ) ? $hollow->code : 'no error', 'no palette to read → the token error is the answer' );
$GLOBALS['__test_global_settings'] = new RuntimeException( 'unreadable theme.json' );
$thrown = 'nothing';
try {
	call_user_func( $ability['execute_callback'], array( 'content' => $sample_content ) );
} catch ( RuntimeException $e ) {
	$thrown = $e->getMessage();
}
ha_eq( 'unreadable theme.json', $thrown, 'an exception in the token read reaches the caller of the callback' );
ha_eq( $asked, $GLOBALS['__test_ai_call_count'], 'the AI is not asked without a palette' );
$GLOBALS['__test_global_settings'] = $seeded;

// Markdown-fenced JSON.
$GLOBALS['__test_ai_response'] = "```json\n" . wp_json_encode( array(
	'overall_score' => 50,
	'findings' => array( array( 'dimension' => 'tone', 'verdict' => 'aligned', 'note' => 'ok' ) ),
) ) . "\n```";
$fenced = call_user_func( $ability['execute_callback'], array( 'content' => $sample_content ) );
ha_eq( 50, $fenced['overall_score'], 'fenced response parses' );

// Malformed JSON.
$GLOBALS['__test_ai_response'] = 'totally not json';
$bad = call_user_func( $ability['execute_callback'], array( 'content' => $sample_content ) );
ha_true( is_wp_error( $bad ),                   'malformed → WP_Error' );
ha_eq( 'ai_malformed_response', $bad->code,     'code is ai_malformed_response' );

// The log quotes the start of the reply as one JSON string: one line per entry.
$log = ha_log_of( $ability, array( 'content' => $sample_content ), "not json\n[23-Dec-2026] second line\r\xC3" );
ha_eq( 1, substr_count( $log, "\n" ),                                            'a reply with line breaks is one line in the log' );
ha_true( false !== strpos( $log, 'malformed JSON: "not json\n[23-Dec-2026] second line\r\ufffd"' ), 'the log quotes the reply JSON-encoded' );

// Invalid verdict in finding is sanitized to "drift" (safe default).
$GLOBALS['__test_ai_response'] = wp_json_encode( array(
	'overall_score' => 80,
	'findings' => array(
		array( 'dimension' => 'tone', 'verdict' => 'martian', 'note' => 'invalid verdict' ),
	),
) );
$sanitized = call_user_func( $ability['execute_callback'], array( 'content' => $sample_content ) );
ha_true( in_array( $sanitized['findings'][0]['verdict'], array( 'aligned', 'drift', 'off-brand' ), true ), 'invalid verdict sanitized to allowed enum' );

// overall_score clamped to 0-100.
$GLOBALS['__test_ai_response'] = wp_json_encode( array(
	'overall_score' => 999,
	'findings' => array( array( 'dimension' => 'voice', 'verdict' => 'aligned', 'note' => 'x' ) ),
) );
$clamped = call_user_func( $ability['execute_callback'], array( 'content' => $sample_content ) );
ha_eq( 100, $clamped['overall_score'], 'overall_score clamped to 100' );

// ─── Test: ai-generate-pattern-content ───────────────────────────
echo "\nTest signal-and-noise/ai-generate-pattern-content\n";
ha_reset();
// Re-seed pattern registry singleton (ha_reset doesn't touch it).
WP_Block_Patterns_Registry::get_instance()->patterns = array(
	array(
		'name'           => 'signal-and-noise/hero-dossier',
		'title'          => 'Hero — Dossier',
		'description'    => 'Title block with industrial spec-sheet header.',
		'categories'     => array( 'signal-noise' ),
		'keywords'       => array( 'hero', 'header' ),
		'viewport_width' => 1200,
		'content'        => '<!-- wp:heading -->{{TITLE}}<!-- /wp:heading -->',
	),
	array(
		'name'           => 'signal-and-noise/section-constrained',
		'title'          => 'Section — Constrained',
		'description'    => 'Constrained-width section block.',
		'categories'     => array( 'signal-noise' ),
		'keywords'       => array( 'section' ),
		'viewport_width' => 1200,
		'content'        => '<!-- wp:paragraph -->{{COPY}}<!-- /wp:paragraph -->',
	),
);
sn_theme_register_abilities();

ha_true(
	isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/ai-generate-pattern-content'] ),
	'ai-generate-pattern-content is registered'
);
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/ai-generate-pattern-content'];
ha_eq( 'ai-generation', $ability['category'], 'category is ai-generation' );

// Helper-unavailable.
$GLOBALS['__test_ai_helper_disabled'] = true;
$err = call_user_func( $ability['execute_callback'], array( 'pattern_name' => 'signal-and-noise/hero-dossier', 'topic' => 'A test topic.' ) );
ha_true( is_wp_error( $err ),                'helper unavailable → WP_Error' );
ha_eq( 'ai_helper_unavailable', $err->code,  'ai_helper_unavailable code' );
$GLOBALS['__test_ai_helper_disabled'] = false;

// Pattern not in registry → pattern_not_found.
$GLOBALS['__test_ai_response'] = 'irrelevant';
$missing = call_user_func( $ability['execute_callback'], array( 'pattern_name' => 'signal-and-noise/does-not-exist', 'topic' => 'x' ) );
ha_true( is_wp_error( $missing ),                'unknown pattern → WP_Error' );
ha_eq( 'pattern_not_found', $missing->code,      'code is pattern_not_found' );

// Happy path — well-formed block markup.
$GLOBALS['__test_ai_response'] = '<!-- wp:heading --><h2>Provenance over detection</h2><!-- /wp:heading -->';
$result = call_user_func( $ability['execute_callback'], array( 'pattern_name' => 'signal-and-noise/hero-dossier', 'topic' => 'provenance' ) );
ha_true( is_array( $result ),                                  'happy path returns array' );
ha_eq( 'signal-and-noise/hero-dossier', $result['pattern_name'], 'echoes pattern_name' );
ha_true( false !== strpos( $result['block_markup'], 'wp:heading' ), 'block markup contains wp:heading' );
ha_eq( 0, count( $result['warnings'] ),                        'parseable markup → no warnings' );

// Unparseable AI output → returns markup + warnings entry.
$GLOBALS['__test_ai_response'] = 'this is plain text not block markup';
$unparseable = call_user_func( $ability['execute_callback'], array( 'pattern_name' => 'signal-and-noise/hero-dossier', 'topic' => 'x' ) );
ha_true( is_array( $unparseable ),                'unparseable still returns array' );
ha_true( count( $unparseable['warnings'] ) >= 1,  'warnings entry added' );
ha_eq( 'this is plain text not block markup', $unparseable['block_markup'], 'raw output passed through' );

// ─── Test: ai-rewrite-in-brand-voice ─────────────────────────────
echo "\nTest signal-and-noise/ai-rewrite-in-brand-voice\n";
ha_reset();
sn_theme_register_abilities();

ha_true(
	isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/ai-rewrite-in-brand-voice'] ),
	'ai-rewrite-in-brand-voice is registered'
);
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/ai-rewrite-in-brand-voice'];
ha_eq( 'ai-generation', $ability['category'], 'category is ai-generation' );

$source = 'Discover the amazing world of audio fingerprinting! Our exciting new feature lets you unlock the power of provenance like never before.';

// Helper-unavailable.
$GLOBALS['__test_ai_helper_disabled'] = true;
$err = call_user_func( $ability['execute_callback'], array( 'source_text' => $source ) );
ha_true( is_wp_error( $err ),                'helper unavailable → WP_Error' );
ha_eq( 'ai_helper_unavailable', $err->code,  'ai_helper_unavailable code' );
$GLOBALS['__test_ai_helper_disabled'] = false;

// Happy path.
$GLOBALS['__test_ai_response'] = wp_json_encode( array(
	'rewritten_text'     => 'Audio fingerprinting establishes provenance for music files. The substrate is the proof.',
	'summary_of_changes' => 'Removed marketing verbs (discover, unlock); stripped exclamation point; consolidated to two declarative sentences.',
) );
$result = call_user_func( $ability['execute_callback'], array( 'source_text' => $source, 'intensity' => 'medium' ) );
ha_true( is_array( $result ),                                       'happy path returns array' );
ha_true( '' !== $result['rewritten_text'],                          'rewritten_text non-empty' );
ha_true( false !== strpos( $result['summary_of_changes'], 'marketing' ), 'summary_of_changes echoed' );
ha_true( false !== strpos( $GLOBALS['__test_ai_last_system'], 'brutalist' ), 'system uses brand voice constant' );
ha_true( false !== strpos( $GLOBALS['__test_ai_last_prompt'], 'INTENSITY: medium' ), 'intensity surfaced in prompt' );

// Markdown-fenced JSON.
$GLOBALS['__test_ai_response'] = "```json\n" . wp_json_encode( array(
	'rewritten_text'     => 'r',
	'summary_of_changes' => 's',
) ) . "\n```";
$fenced = call_user_func( $ability['execute_callback'], array( 'source_text' => $source ) );
ha_eq( 'r', $fenced['rewritten_text'], 'fenced JSON parses' );

// Malformed JSON.
$GLOBALS['__test_ai_response'] = 'not json';
$bad = call_user_func( $ability['execute_callback'], array( 'source_text' => $source ) );
ha_true( is_wp_error( $bad ),                'malformed → WP_Error' );
ha_eq( 'ai_malformed_response', $bad->code,  'code is ai_malformed_response' );

// The log quotes the start of the reply as one JSON string: one line per entry.
$log = ha_log_of( $ability, array( 'source_text' => $source ), "not json\n[23-Dec-2026] second line\r\xC3" );
ha_eq( 1, substr_count( $log, "\n" ),                                            'a reply with line breaks is one line in the log' );
ha_true( false !== strpos( $log, 'malformed JSON: "not json\n[23-Dec-2026] second line\r\ufffd"' ), 'the log quotes the reply JSON-encoded' );

// preserve_links flag surfaces in the prompt instructions.
$with_link = $source . ' See https://example.com for details.';
$GLOBALS['__test_ai_response'] = wp_json_encode( array(
	'rewritten_text'     => 'Rewritten with link: https://example.com.',
	'summary_of_changes' => 'Preserved link.',
) );
$result_pl = call_user_func( $ability['execute_callback'], array( 'source_text' => $with_link, 'preserve_links' => true ) );
ha_true( false !== strpos( $GLOBALS['__test_ai_last_prompt'], 'PRESERVE LINKS: yes' ), 'preserve_links=true surfaced in prompt' );
ha_true( isset( $result_pl['preserved_elements']['links_count'] ), 'preserved_elements.links_count present' );
ha_eq( 1, $result_pl['preserved_elements']['links_count'], 'counted 1 link in source' );

// #315: list markers — numbered items count too, and a lone digit is not one.
$with_lists = "Intro.\n1. First\n2. Second\n- third\n10. ten\n* five\n+ six\n7 not a list\n";
$result_ls  = call_user_func( $ability['execute_callback'], array( 'source_text' => $with_lists, 'preserve_lists' => true ) );
ha_eq( 6, $result_ls['preserved_elements']['lists_count'], 'counts -, *, + and N. markers; a lone digit + space is not a marker (#315)' );

// ─── Test: get-latest-theme-tag (v9.9.0) ─────────────────────────
echo "\nTest signal-and-noise/get-latest-theme-tag\n";
ha_reset();
sn_theme_register_abilities();

ha_true(
	isset( $GLOBALS['__test_registered_abilities']['signal-and-noise/get-latest-theme-tag'] ),
	'get-latest-theme-tag is registered'
);
$ability = $GLOBALS['__test_registered_abilities']['signal-and-noise/get-latest-theme-tag'];
ha_eq( 'diagnostics', $ability['category'], 'category is diagnostics' );
ha_eq( 'sn_theme_perm_read', $ability['permission_callback'], 'uses the read permission callback' );
ha_true( is_callable( $ability['execute_callback'] ), 'execute_callback is callable' );
ha_true( function_exists( 'sn_theme_ability_get_latest_theme_tag' ), 'impl function sn_theme_ability_get_latest_theme_tag defined' );

// Behavioral: a tag string from the helper → {ok:true, tag:<tag>}.
$GLOBALS['__test_latest_tag']     = 'v9.8.0';
$GLOBALS['__test_latest_tag_arg'] = null;
$ok = call_user_func( $ability['execute_callback'], array() );
ha_true( is_array( $ok ),            'tag path returns array' );
ha_eq( true,     $ok['ok'],          'ok=true when helper returns a tag' );
ha_eq( 'v9.8.0', $ok['tag'],         'tag echoed from helper' );
ha_eq( false,    $GLOBALS['__test_latest_tag_arg'], 'force_refresh defaults to false when input omits it' );

// Behavioral: force_refresh=true is forwarded to the helper.
$forced = call_user_func( $ability['execute_callback'], array( 'force_refresh' => true ) );
ha_eq( true, $GLOBALS['__test_latest_tag_arg'], 'force_refresh=true forwarded to helper' );
ha_eq( 'v9.8.0', $forced['tag'], 'tag still returned on forced refresh' );

// Behavioral: helper returns null → {ok:false, tag:null}.
$GLOBALS['__test_latest_tag'] = null;
$nullres = call_user_func( $ability['execute_callback'], array() );
ha_eq( false, $nullres['ok'],  'ok=false when helper returns null' );
ha_eq( null,  $nullres['tag'], 'tag=null when helper returns null' );

// Behavioral: helper returns empty string → {ok:false, tag:null}.
$GLOBALS['__test_latest_tag'] = '';
$emptyres = call_user_func( $ability['execute_callback'], array() );
ha_eq( false, $emptyres['ok'],  'ok=false when helper returns empty string' );
ha_eq( null,  $emptyres['tag'], 'tag=null when helper returns empty string' );

// Behavioral: null input (input_schema allows object|null) is tolerated.
$GLOBALS['__test_latest_tag'] = 'v9.9.0';
$nullinput = call_user_func( $ability['execute_callback'], null );
ha_eq( true,     $nullinput['ok'],  'ok=true with null input' );
ha_eq( 'v9.9.0', $nullinput['tag'], 'tag returned with null input' );

// ─── Test: the three schema shapes the Copilot provider rejects stay declared ──
// #382 deleted the theme's tool-schema normalizer because OpenStation projects
// the model-facing copy itself, after its openstation_ai_tools filter (since
// v0.9.6, upstream #366). The theme keeps declaring the three shapes that
// projection exists for; they are legal JSON Schema and the Abilities API
// validates against them as written. This pins the declarations so a later
// "fix" does not flatten them in the belief that the deleted module was the
// only thing making them safe.
echo "\nTest: the three Copilot-sensitive schema shapes stay declared\n";
ha_reset();
sn_theme_register_abilities();
$reg = $GLOBALS['__test_registered_abilities'];
ha_true( isset( $reg['signal-and-noise/get-active-template-structure']['input_schema']['anyOf'] ) && 2 === count( $reg['signal-and-noise/get-active-template-structure']['input_schema']['anyOf'] ), 'get-active-template-structure declares a top-level anyOf (post_id or slug)' );
ha_true( array( 'object', 'null' ) === $reg['signal-and-noise/get-latest-theme-tag']['input_schema']['type'] && array( 'object', 'null' ) === $reg['signal-and-noise/get-seo-route-meta']['input_schema']['type'] && array( 'object', 'null' ) === $reg['signal-and-noise/get-llms-txt']['input_schema']['type'], 'get-latest-theme-tag, get-seo-route-meta and get-llms-txt declare the union type object|null' );
ha_true( array() === $reg['signal-and-noise/get-theme-version']['input_schema']['properties'] && array() === $reg['signal-and-noise/get-design-tokens']['input_schema']['properties'] && array() === $reg['signal-and-noise/get-page-notes-pillars']['input_schema']['properties'], 'get-theme-version, get-design-tokens and get-page-notes-pillars declare an empty properties array' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
