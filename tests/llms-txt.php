<?php
/**
 * Standalone fixture tests for the /llms.txt + /llms-full.txt routes (v10.19.0).
 *
 * inc/llms-txt.php serves the llmstxt.org AEO discoverability file via a
 * template_redirect virtual route (basic = curated key pages; full = + a Notes
 * section). Mirrors humans-txt.php / security-txt.php: pure body builder + a
 * send handler, answered on the sn_machine query var (inc/machine-routes.php).
 *
 * @since theme v10.19.0
 */

// SECURITY: CLI-only fixture.
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', '/' ); }
define( 'SN_LLMS_TXT_TEST', true ); // suppress template_redirect wiring on require

ob_start(); // buffer so the real header() in send() does not warn after PASS lines

$pass = 0; $fail = 0;
function ok( $cond, $msg ) { global $pass, $fail; if ( $cond ) { $pass++; echo "PASS: $msg\n"; } else { $fail++; echo "FAIL: $msg\n"; } }

// --- Stub WP primitives the module touches ---
$GLOBALS['__status'] = 0;
function add_action() { return true; }
function add_filter() { return true; }
function status_header( $code ) { $GLOBALS['__status'] = (int) $code; }
function get_option( $k, $d = false ) { return 'blog_charset' === $k ? 'UTF-8' : $d; }
function home_url( $p = '' ) { return 'https://juanlentino.com' . $p; }
function get_bloginfo( $k = '' ) { return 'name' === $k ? 'Signal & Noise' : ''; }

function sn_lang_spanish_url_for( $path ) { return ''; } // tests/pages-es-chrome.php has the Spanish pages.
require __DIR__ . '/../inc/llms-txt.php';

// --- Variant matcher (pure helper) ---
ok( sn_llms_txt_variant( 'llms' ) === 'basic', 'sn_machine=llms is the basic variant' );
ok( sn_llms_txt_variant( 'llms-full' ) === 'full', 'sn_machine=llms-full is the full variant' );
ok( sn_llms_txt_variant( '/llms.txt' ) === '' && sn_llms_txt_variant( '/llms-full.txt' ) === '', 'the REQUEST_URI paths alone no longer match (fallback removed)' );
ok( sn_llms_txt_variant( 'humans' ) === '', 'rejects another machine file' );
ok( sn_llms_txt_variant( '' ) === '', 'rejects an empty query var' );

// --- Body builder (pure) ---
$body = sn_llms_txt_body( false );
ok( strpos( $body, '# ' ) === 0, 'basic body starts with an H1 heading' );
ok( strpos( $body, 'https://juanlentino.com/notes/' ) !== false, 'links the Notes index' );
ok( strpos( $body, 'https://juanlentino.com/about/' ) !== false, 'links the About page' );
ok( strpos( $body, "\n## " ) !== false, 'has at least one H2 section' );
// 13.2.6: the summary names the SUBJECT, and the hub is the first key page.
// It used to say "writer, music producer, and audio engineer. Long-form notes
// on craft" and never the word provenance: the first paragraph a generative
// engine reads about the site described a different site.
$sn_summary = substr( $body, 0, strpos( $body, "\n## " ) );
ok( false !== strpos( $sn_summary, 'provenance' ) && false !== strpos( $sn_summary, 'AI detection' ), 'the summary names the subject: provenance, against AI detection' );
ok( false !== strpos( $sn_summary, 'orcid.org/0009-0006-8151-5920' ) || false !== strpos( $sn_summary, 'ORCID 0009-0006-8151-5920' ), 'the summary carries the ORCID' );
ok( false === strpos( $sn_summary, 'Long-form notes on craft' ), 'the old craft blurb is gone' );
ok( strpos( $body, '- [Provenance](https://juanlentino.com/provenance/)' ) !== false && strpos( $body, '- [Provenance](' ) < strpos( $body, '- [Notes](' ), 'the Provenance hub is the FIRST key page, before Notes' );
ok( substr( $body, -1 ) === "\n", 'body ends with a trailing newline' );

// --- v10.21.0 surface-list contract: real routes only ---
ok( strpos( $body, 'https://juanlentino.com/about/uses/' ) !== false, 'Uses line points at the REAL route /about/uses (bare /uses/ 404s)' );
ok( strpos( $body, '](https://juanlentino.com/uses/)' ) === false, 'stale bare /uses/ link is gone' );
ok( strpos( $body, '[Now](https://juanlentino.com/now/)' ) !== false, 'Now surface listed' );
ok( strpos( $body, '[Accessibility](https://juanlentino.com/accessibility/)' ) !== false, 'Accessibility surface listed' );
// 2026-11-01 (owner yes): Key pages name /services/ and the Spanish CV, by the
// pages' own titles; the other Spanish twins are not listed, so neither is /servicios/.
$sn_key = substr( $body, strpos( $body, '## Key pages' ), strpos( $body, "\n## ", strpos( $body, '## Key pages' ) + 1 ) - strpos( $body, '## Key pages' ) );
ok( false !== strpos( $sn_key, "- [Services](https://juanlentino.com/services/): " ) && false !== strpos( $sn_key, "- [Curriculum vitae](https://juanlentino.com/cv/): " ), 'Key pages list Services and the Spanish CV (Curriculum vitae)' );
ok( false !== strpos( $sn_key, "- [Music & Production](https://juanlentino.com/services/music/): " ) && false !== strpos( $sn_key, "- [Consulting](https://juanlentino.com/services/consulting/): " ), 'Key pages list both services doors' );
ok( false === strpos( $sn_key, '/servicios/' ), 'the Spanish service pages stay out, like the other Spanish twins' );
$sn_key_lines = explode( "\n", $sn_key );
$sn_resume_at = array_search( true, array_map( static function ( $l ) { return 0 === strpos( $l, '- [Résumé](' ); }, $sn_key_lines ), true );
ok( false !== $sn_resume_at && 0 === strpos( (string) ( $sn_key_lines[ $sn_resume_at + 1 ] ?? '' ), '- [Curriculum vitae](' ), 'the CV line comes directly after the Résumé it translates' );

// ── Rights section (v10.50.0) ──
ok( strpos( $body, '## Rights' ) !== false, 'Rights section present' );
ok( strpos( $body, 'https://juanlentino.com/license.xml' ) !== false, 'RSL license linked' );
ok( strpos( $body, 'https://juanlentino.com/tdm-policy/' ) !== false, 'TDM policy linked' );

// ── v11.5.2: the Rights section states the RESERVATION, not just the grant ──
// The links being present was the whole contract, so the copy beside them
// drifted into announcing a conditional training licence as though it were a
// standing permission — the grant without the gate, while Content-Signal and
// the TDM reservation both say ai-train=no by default. Substance is pinned
// now, not just link presence.
ok( strpos( $body, 'reserved by default' ) !== false, 'AI training is stated as RESERVED by default, before any permission is mentioned' );
ok( strpos( $body, 'permitted only under the attribution conditions' ) !== false, 'the training licence is stated as conditional, and points at the conditions' );
ok( strpos( $body, 'AI training permitted with attribution' ) === false, 'the bare grant phrasing is gone — it read as a standing permission' );
// Ordering is the claim: a machine that stops reading early must hit the
// reservation first, never the exception.
ok( strpos( $body, 'reserved by default' ) < strpos( $body, 'permitted only under' ), 'the reservation is stated BEFORE the exception it gates' );

// --- v10.37.0: Machine surfaces section points at the discovery manifest ---
ok( strpos( $body, "\n## Machine surfaces\n" ) !== false, 'has a Machine surfaces H2 section' );
ok( strpos( $body, 'https://juanlentino.com/.well-known/agents.json' ) !== false, 'Machine surfaces links the discovery manifest (/.well-known/agents.json)' );
ok( strpos( $body, 'https://juanlentino.com/wp-json/wp-abilities/v1/abilities' ) !== false, 'Machine surfaces links the Abilities API' );
ok( strpos( $body, 'append `.md` to a note URL (https://juanlentino.com/notes/<slug>.md)' ) !== false, 'Machine surfaces names the note Markdown URL convention' );

// --- 2026.10 (live audit): theme-written copy states facts in the house style ---
// The endpoint answers 401 to an anonymous request, so the line says it needs
// authentication rather than inviting anyone to "discover and run" it.
ok( 1 === preg_match( '/\[Abilities API\]\([^)]*\): [^\n]*authenticat/', $body ) && false === strpos( $body, 'discover and run site abilities' ), 'the Abilities API line says it requires authentication, not "discover and run"' );
// The Spotify players on /music/ set their own cookies by the owner's choice;
// the line matches the Privacy Policy instead of claiming no tracking cookies.
// 2026-10-15 (owner-approved wording): the owner's enrolled devices carry an
// owner-only marker, so the line no longer says "no cookies of its own".
ok( false !== strpos( $body, "the site sets no cookies on readers; the owner's own enrolled devices carry an owner-only marker, and embedded third-party players (such as Spotify) may set their own cookies" ) && false === strpos( $body, 'no cookies of its own' ), 'the cookie sentence says none on readers and names the owner-only marker' );
ok( false === strpos( $body, 'sets no advertising or cross-site tracking cookies' ) && false !== strpos( $body, 'may set their own cookies' ), 'the cookie sentence says the site sets none of its own and third-party players may set theirs' );
// American English and no em dashes in the copy this file writes. Tag
// descriptions and note summaries are the owner's content and come from the
// database, so the check runs on a body built with none.
ok( false === strpos( $body, "\u{2014}" ), 'no em dash in the theme-written llms.txt copy' );
ok( 0 === preg_match( '/licence(?!-)/i', str_replace( 'TDM-Licence-', '', $body ) ), 'license, not licence (the TDM-Licence-* header name is a real header and stays)' );

// --- Full variant appends a Notes section from injected rows (no WP_Query in tests) ---
$rows = array(
	array( 'title' => 'A Test Note', 'url' => 'https://juanlentino.com/notes/a-test-note/', 'summary' => 'A short summary.' ),
);
$full = sn_llms_txt_body( true, $rows );
// 13.2.8: the search title leads a note's row when it exists; the topics
// section lists hub tags (three or more notes) with their descriptions.
$rows_st = array(
	array( 'title' => 'The pen is not the notary', 'seo_title' => 'The pen is not the notary: DAW makers and music provenance', 'url' => 'https://juanlentino.com/notes/pen/', 'summary' => 'S.' ),
	array( 'title' => 'Bare note', 'seo_title' => '', 'url' => 'https://juanlentino.com/notes/bare/', 'summary' => '' ),
);
$topics_fx = array(
	array( 'name' => 'Music Metadata', 'url' => 'https://juanlentino.com/tag/music-metadata/', 'count' => 10, 'description' => 'The codes a recording carries.' ),
	array( 'name' => 'Writing', 'url' => 'https://juanlentino.com/tag/writing/', 'count' => 1, 'description' => 'Thin.' ),
	array( 'name' => 'Nameless', 'url' => '', 'count' => 9, 'description' => 'x' ),
);
$st = sn_llms_txt_body( true, $rows_st, array(), $topics_fx );
ok( strpos( $st, '- [The pen is not the notary: DAW makers and music provenance](https://juanlentino.com/notes/pen/): S.' ) !== false, '13.2.8: a note row leads with its search title when it has one' );
ok( strpos( $st, '- [Bare note](https://juanlentino.com/notes/bare/)' ) !== false, 'a note without a search title keeps its aphorism' );
ok( strpos( $st, "\n## Topics\n" ) !== false && strpos( $st, '- [Music Metadata](https://juanlentino.com/tag/music-metadata/): The codes a recording carries.' ) !== false, 'the Topics section lists a hub tag with its description' );
ok( strpos( $st, 'tag/writing' ) === false, 'a tag under three notes is not a topic' );
ok( strpos( $st, 'Nameless' ) === false, 'a topic without a URL is dropped' );
ok( strpos( $st, '## Topics' ) < strpos( $st, '## Notes' ), 'Topics come before Notes: the hubs first, then the corpus' );
ok( strpos( sn_llms_txt_body( false, array(), array(), $topics_fx ), '## Topics' ) === false, 'the basic variant carries no Topics section' );
ok( strpos( sn_llms_txt_body( true, $rows_st, array(), array() ), '## Topics' ) === false, 'no topics, no section (honest empty)' );
ok( strpos( $full, 'A Test Note' ) !== false, 'full body includes injected note titles' );
ok( strpos( $full, 'https://juanlentino.com/notes/a-test-note/' ) !== false, 'full body includes injected note URLs' );
ok( strpos( sn_llms_txt_body( false ), 'A Test Note' ) === false, 'basic body does NOT include the notes list' );

// --- v10.49.0: Pillar essays section derives from injected descriptors ---
$pillars = array(
	array( 'slug' => 'provenance/over-detection', 'title' => 'On Provenance: Over-detection', 'dek' => 'The verification problem.', 'designation' => '1.00' ),
	array( 'slug' => 'provenance/cheap-option', 'title' => 'The Cheap Option', 'dek' => '', 'designation' => '' ),
);
$pb = sn_llms_txt_body( false, array(), $pillars );
ok( strpos( $pb, "\n## Pillar essays\n" ) !== false, 'pillar body has a Pillar essays H2 section' );
ok( strpos( $pb, '№ 1.00 · On Provenance: Over-detection' ) !== false, 'designated essay renders with its № designation (block-card vocabulary)' );
ok( strpos( $pb, 'https://juanlentino.com/provenance/over-detection/' ) !== false, 'pillar row links the essay Page (slug → home URL, trailing slash)' );
ok( strpos( $pb, '): The verification problem.' ) !== false, 'pillar dek rides as the row description' );
ok( strpos( $pb, '- [The Cheap Option](https://juanlentino.com/provenance/cheap-option/)' ) !== false, 'undesignated essay renders its bare title and omits the empty dek' );
$pb_pos_pillar = strpos( $pb, '## Pillar essays' );
ok( $pb_pos_pillar > strpos( $pb, '## Key pages' ) && $pb_pos_pillar < strpos( $pb, '## Feeds' ), 'Pillar essays section sits between Key pages and Feeds' );
// Empty descriptor set (or none injected) → section omitted entirely.
ok( strpos( sn_llms_txt_body( false ), '## Pillar essays' ) === false, 'no Pillar essays section when no descriptors are injected' );
ok( strpos( sn_llms_txt_body( false, array(), array() ), '## Pillar essays' ) === false, 'an explicitly empty descriptor set omits the section entirely' );
// The full variant carries it too (both routes emit the shared body).
$pf = sn_llms_txt_body( true, $rows, $pillars );
ok( strpos( $pf, '## Pillar essays' ) !== false && strpos( $pf, 'A Test Note' ) !== false, 'llms-full carries the Pillar essays section alongside the Notes corpus' );
// Malformed descriptor rows (no slug/title) are skipped, never fatal.
$pm = sn_llms_txt_body( false, array(), array( array( 'dek' => 'orphan' ), array( 'slug' => 'x', 'title' => 'X Row', 'dek' => '', 'designation' => '' ) ) );
ok( strpos( $pm, 'orphan' ) === false && strpos( $pm, '[X Row](https://juanlentino.com/x/)' ) !== false, 'malformed descriptor rows are skipped; valid rows still render' );

// --- send() leaves the status to core: the sn_machine rewrite route is not a 404 ---
ob_start(); sn_llms_txt_send( false ); ob_end_clean();
ok( $GLOBALS['__status'] === 0, 'send() leaves the status to core (the rewrite route resolves as 200)' );

$report = ob_get_clean();
echo $report;
// ── v10.51.1 (hardening gate): /llms-full.txt must not trim a password-
// protected post's raw content into a public file read by LLM crawlers.
$sn_llms_src = (string) file_get_contents( __DIR__ . '/../inc/llms-txt.php' );
ok( false !== strpos( $sn_llms_src, "'has_password'        => false," ), 'the recent-notes query excludes password-protected posts' );
ok( false !== strpos( $sn_llms_src, "if ( '' !== (string) ( \$post->post_password ?? '' ) ) {" ), 'and the row loop carries the defense-in-depth belt' );

// ── v12.12.0: the signed-agent handshake is DISCOVERABLE ──────────────────────
//
// sn-rights-signals v1.24.0 answers a VERIFIED agent with the licence terms in
// `TDM-Licence-*` response headers, keyed to the identity it proved. Without a
// line here that behaviour is undiscoverable: only an agent that ALREADY signs
// would ever see the headers, so the agents most worth reaching — the ones
// deciding whether signing is worth implementing — never learn it exists.
ok( strpos( $body, 'TDM-Licence' ) !== false, 'the Rights section names the licence headers a verified agent receives' );
ok( strpos( $body, 'Web Bot Auth' ) !== false, 'and names the mechanism that earns them' );

// THE ANTI-MISREADING PIN, and the direct descendant of the v11.5.2 lesson
// above. There the copy drifted into announcing a conditional licence as a
// standing permission. The same misreading is available here and is worse:
// proving WHO you are is not meeting C1-C5, and an agent that concluded
// "signed, therefore licensed" would take a licence it does not hold.
ok( strpos( $body, 'does not satisfy' ) !== false, 'and says outright that signing satisfies none of the conditions' );

// Ordering again: a machine that stops reading early must hit the reservation
// before anything that sounds like a permission.
ok( strpos( $body, 'reserved by default' ) < strpos( $body, 'TDM-Licence' ), 'the reservation is stated BEFORE the handshake that offers terms under it' );

// Every entry is one line of the file: white space inside a title, a search
// title, a designation, a dek, a tag name or a description becomes one space.
$ws   = " One\r\n## Two\t three\u{2028}\u{2029}\u{0085}\u{00A0}four \n";
$flat = 'One ## Two three four';
$rows = static fn( $t ) => sn_llms_txt_body(
	true,
	array( array( 'title' => $t, 'url' => 'https://x.test/a/', 'summary' => $t ), array( 'title' => 'T', 'seo_title' => $t, 'url' => 'https://x.test/b/', 'summary' => '' ) ),
	array( array( 'slug' => 'p', 'title' => $t, 'designation' => $t, 'dek' => $t ) ),
	array( array( 'name' => $t, 'url' => 'https://x.test/t/', 'count' => 3, 'description' => $t ) )
);
ok( $rows( "Caf\xE9 two" ) === $rows( "Caf\xE9 \n two" ) && false !== strpos( $rows( "Caf\xE9" ), "Caf\xE9" ), 'text that is not valid UTF-8 keeps its words and gets one space' );
ok( $rows( $flat ) === $rows( $ws ), 'white space inside a title, search title, designation, dek, tag name or description is one space' );
ok( false === strpos( $rows( $ws ), "\n## Two" ) && false !== strpos( $rows( $ws ), '- [№ ' . $flat . ' · ' . $flat . '](https://juanlentino.com/p/): ' . $flat . "\n" ), 'a line break in a title starts no line of its own' );

// ── #335: sn_llms_txt_recent_notes() decodes entities in the title ──
// get_the_title() returns entity-encoded text (WordPress stores "&" as
// "&#038;"); this function ships titles into a text/plain file read by LLM
// crawlers, so an undecoded title reads as literal "&#038;" there.
// None of the tests above touched the function, so this is the first
// exercise of the actual query path.
class WP_Query {
	public $posts;
	public $found_posts = 51;
	public static $args;
	public function __construct( $args ) { self::$args = $args; $this->posts = $GLOBALS['__llms_query_posts'] ?? array(); }
}
function get_the_title( $p ) { return is_object( $p ) ? $p->post_title : ''; }
function get_permalink( $p ) { return 'https://juanlentino.com/notes/' . ( is_object( $p ) ? $p->ID : $p ) . '/'; }
function has_excerpt( $p ) { return false; }
function get_the_excerpt( $p ) { return $GLOBALS['__excerpts'][ $p->ID ] ?? ''; }
function wp_trim_words( $s, $n, $more ) { $w = preg_split( '/\s+/', trim( (string) $s ) ); return count( $w ) > $n ? implode( ' ', array_slice( $w, 0, $n ) ) . $more : implode( ' ', $w ); }
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
function wp_reset_postdata() { return true; }

$GLOBALS['__llms_query_posts'] = array(
	(object) array( 'ID' => 1, 'post_title' => 'Signal &#038; Noise', 'post_content' => 'body', 'post_password' => '' ),
);
$recent = sn_llms_txt_recent_notes( 10 );
ok( 'Signal & Noise' === ( $recent[0]['title'] ?? null ),
	'recent-notes title decodes HTML entities before it reaches the text/plain body — got: ' . var_export( $recent[0]['title'] ?? null, true ) );

// 2026-11-10: the summary comes from core's excerpt pipeline (get_the_excerpt,
// which drops shortcodes and the blocks core leaves out of an excerpt), never
// from raw post_content; a password-protected post never reaches the file.
$GLOBALS['__llms_query_posts'] = array(
	(object) array( 'ID' => 2, 'post_title' => 'Open', 'post_content' => 'RAW body [sn_shortcode] with <!-- wp:html -->markup<!-- /wp:html -->', 'post_password' => '' ),
	(object) array( 'ID' => 3, 'post_title' => 'Locked', 'post_content' => 'PROTECTED body text', 'post_password' => 'pw' ),
);
$GLOBALS['__excerpts'] = array( 2 => 'Core&#8217;s excerpt of the open note, ' . implode( ' ', array_fill( 0, 40, 'word' ) ), 3 => 'PROTECTED excerpt' );
$recent = sn_llms_txt_recent_notes( 10 );
$sum    = (string) ( $recent[0]['summary'] ?? '' );
ok( 0 === strpos( $sum, "Core\u{2019}s excerpt" ) && false === strpos( $sum, 'RAW' ) && false === strpos( $sum, 'sn_shortcode' ), 'the summary is core\'s excerpt, decoded for text/plain, not raw post_content: ' . $sum );
ok( 28 === count( explode( ' ', $sum ) ) && '…' === mb_substr( $sum, -1 ), 'and it is trimmed to 28 words' );
ok( 1 === count( $recent ) && false === strpos( serialize( $recent ), 'PROTECTED' ), 'a password-protected post never reaches llms-full.txt, even if the query let it through' );
ok( 'publish' === WP_Query::$args['post_status'] && false === WP_Query::$args['has_password'], 'the recent-notes query asks for published, unprotected posts only' );
unset( $GLOBALS['__excerpts'] );


// --- 2026-10-10: Start Here and Objections listed; the summary counts derived ---
$px = array(
	array( 'slug' => 'provenance/over-detection', 'title' => 'Provenance Over Detection', 'designation' => '1.01' ),
	array( 'slug' => 'provenance/as-substrate', 'title' => 'Provenance as Substrate', 'designation' => '1.02' ),
	array( 'slug' => 'provenance/without-institutions', 'title' => 'Provenance Without Institutions', 'designation' => '1.03' ),
);
$lv = sn_llms_txt_body( false, array(), $px, array(), 51 );
$lv_sum = substr( $lv, 0, strpos( $lv, "\n## " ) );
ok( false !== strpos( $lv, "- [Objections](https://juanlentino.com/provenance/objections/): " ) && strpos( $lv, '- [Provenance](' ) < strpos( $lv, '- [Objections](' ) && strpos( $lv, '- [Objections](' ) < strpos( $lv, '- [Notes](' ), 'Objections is listed directly after Provenance' );
ok( false !== strpos( $lv, "- [Start Here](https://juanlentino.com/notes/start-here/): " ) && strpos( $lv, '- [Notes](' ) < strpos( $lv, '- [Start Here](' ) && strpos( $lv, '- [Start Here](' ) < strpos( $lv, '- [About](' ), 'Start Here is listed directly after Notes' );
ok( 1 === substr_count( $lv, '/provenance/objections/' ) && strpos( $lv, '/provenance/objections/' ) < strpos( $lv, '## Pillar essays' ), 'Objections appears once, in Key pages, not swept in with the pillar essays' );
ok( false !== strpos( $lv_sum, '51 notes, three SSRN papers, a verifier' ), 'the summary states the counts it was given: 51 notes, three papers (one per listed pillar)' );
ok( false === strpos( $lv, 'Forty-plus' ) && false === strpos( $lv, 'two SSRN papers' ), 'the hand-written "Forty-plus notes, two SSRN papers" is gone' );
ok( false !== strpos( sn_llms_txt_body( false, array(), array_slice( $px, 0, 2 ), array(), 52 ), '52 notes, two SSRN papers' ), 'the counts follow the corpus: 52 notes and two pillars read as such' );
$unknown = sn_llms_txt_body( false );
ok( 1 === preg_match( '/anchor music rights\. A verifier that runs in the reader\'s browser\. Also/', $unknown ), 'with no count and no pillars the summary states no number at all, never a guess' );
ok( sn_llms_txt_body( false, array(), $px, array(), 51 ) === $lv, 'deterministic: the same corpus gives the same bytes' );
foreach ( array( $lv, sn_llms_txt_body( false ) ) as $variant_body ) {
	$rights = substr( $variant_body, strpos( $variant_body, "## Rights\n" ) );
	ok( $rights === (string) file_get_contents( __DIR__ . '/fixtures/llms-rights.txt' ), 'the Rights section is byte-identical to the fixture taken before this change' );
}
$fullx = sn_llms_txt_body( true, array(), $px, array(), 51 );
ok( false !== strpos( $fullx, '/notes/start-here/' ) && false !== strpos( $fullx, '/provenance/objections/' ) && false !== strpos( $fullx, '51 notes, three SSRN papers' ), 'the full variant carries the same key pages and summary' );
ok( false !== strpos( (string) file_get_contents( __DIR__ . '/../inc/llms-txt.php' ), 'sn_llms_txt_body( $full, $notes, $pillars, $topics, sn_llms_txt_note_count(), sn_llms_txt_spanish_pages() )' ), 'the route passes the derived note count' );
ok( false !== strpos( (string) file_get_contents( __DIR__ . '/../inc/abilities-diagnostics-seo-llms.php' ), 'sn_llms_txt_body( $full, $notes, $pillars, $topics, $count, $spanish )' ), 'the get-llms-txt ability passes the same inputs as the route (count, Spanish pages, and Topics for full)' );

// The count's corpus: every published, non-password post (what /notes/ lists), filters off.
ok( 51 === sn_llms_txt_note_count() && 'post' === WP_Query::$args['post_type'] && 'publish' === WP_Query::$args['post_status'] && false === WP_Query::$args['has_password'] && ! isset( WP_Query::$args['category_name'] ) && true === WP_Query::$args['suppress_filters'], 'the note count is the published, non-password posts /notes/ lists: no category filter, filters suppressed' );
ok( false !== strpos( sn_llms_txt_body( false, array(), array( $px[0] ), array(), 1 ), '1 note, one SSRN paper' ), 'one note and one paper read in the singular' );

// The résumé's formats (signal-and-noise-tools sn_resume_formats()), one line
// under Machine surfaces, only when the plugin publishes them.
function sn_resume_formats( $slug ) {
	return 'resume' === $slug ? array( 'html' => 'https://juanlentino.com/resume/', 'markdown' => 'https://juanlentino.com/resume.md', 'pdf' => 'https://juanlentino.com/r.pdf', 'json_resume' => 'https://juanlentino.com/resume/json-resume.json', 'vcard' => 'https://juanlentino.com/resume/contact.vcf' ) : array();
}
$rl = sn_llms_txt_resume_line( sn_resume_formats( 'resume' ) );
ok( 0 === strpos( $rl, '- Résumé formats: [Markdown](https://juanlentino.com/resume.md), [JSON Resume](https://juanlentino.com/resume/json-resume.json), [PDF](https://juanlentino.com/r.pdf), [vCard](https://juanlentino.com/resume/contact.vcf)' ), 'the résumé formats line names each format' );
ok( false === strpos( $rl, 'authorship proof' ), 'no proof claim unless the page is anchored (live 2026-10-18: /resume has none)' );
ok( false !== strpos( sn_llms_txt_resume_line( sn_resume_formats( 'resume' ), true ), 'authorship proof' ), 'an anchored résumé says its formats link the authorship proof' );
ok( '' === sn_llms_txt_resume_line( array() ), 'no formats, no line' );
$lanes = sn_llms_txt_resume_line( sn_resume_formats( 'resume' ) + array( 'markdown_operations' => 'https://juanlentino.com/resume.md?lane=operations', 'pdf_operations' => 'https://juanlentino.com/resume/JuanLentino_Resume_Operations.pdf', 'json_resume_operations' => 'https://juanlentino.com/resume/json-resume.json?lane=operations' ) );
ok( $lanes === $rl && false === strpos( $lanes, 'operations' ), 'one résumé (2026-11-12): a stale *_operations format key is not named; the line is the one résumé\'s formats' );
$mbody = sn_llms_txt_body( false );
ok( false !== strpos( $mbody, $rl ) && strpos( $mbody, '## Machine surfaces' ) < strpos( $mbody, $rl ) && strpos( $mbody, $rl ) < strpos( $mbody, '## Rights' ), 'the line sits under Machine surfaces' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
