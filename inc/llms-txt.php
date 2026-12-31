<?php
/**
 * Signal & Noise — llms.txt + llms-full.txt (llmstxt.org AEO discoverability).
 *
 * Serves a flat /llms.txt (curated key pages + feeds) and /llms-full.txt (the
 * same, plus a Notes section listing recent published posts) for LLM answer
 * engines. The reader-facing complement to robots.txt's AI-crawler policy: where
 * robots.txt says *who* may crawl, llms.txt says *what's worth reading*.
 *
 * Routed like /humans.txt and /.well-known/security.txt: a rewrite rule and the
 * sn_machine query var (inc/machine-routes.php), answered at template_redirect
 * priority 0. Body is built from home_url() + get_bloginfo() so it stays
 * portable.
 *
 * @package SignalNoise
 * @since 10.19.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which llms file is being requested? Pure helper (takes the sn_machine query
 * var, inc/machine-routes.php) so it is testable without WordPress.
 *
 * @param string $route The sn_machine query var.
 * @return string 'basic' for /llms.txt, 'full' for /llms-full.txt, '' otherwise.
 */
function sn_llms_txt_variant( $route ) {
	if ( 'llms' === $route ) {
		return 'basic';
	}
	if ( 'llms-full' === $route ) {
		return 'full';
	}
	return '';
}

/**
 * Build the llms.txt markdown body. Trusted by construction: home_url() +
 * get_bloginfo() values + (for the full variant) published post titles/permalinks
 * + (v10.49.0) the curated pillar descriptors.
 *
 * @param bool  $full    Append the Notes corpus section.
 * @param array $notes   Rows of array{title,url,summary} (injected; queried in send()).
 * @param array $pillars Pillar descriptors array{slug,title,dek,designation}
 *                       (injected in send() from sn_theme_pillar_descriptors();
 *                       parameterized so this builder stays standalone-testable,
 *                       mirroring $notes). Empty set = section omitted entirely.
 * @param array $topics  Rows of sn_llms_txt_topics().
 * @param int|null $note_count Published notes, or null when unknown.
 * @param array $spanish Rows of sn_llms_txt_spanish_pages(). Empty = no section.
 * @return string
 */
function sn_llms_txt_body( $full = false, $notes = array(), $pillars = array(), $topics = array(), $note_count = null, $spanish = array() ) {
	// Each entry is one line of the file, so a run of white space is one space.
	$one_line = static fn( $row ) => array_map( static fn( $v ) => is_string( $v ) ? trim( preg_replace( '/\s+/u', ' ', $v ) ?? (string) preg_replace( '/\s+/', ' ', $v ) ) : $v, $row );
	$notes    = array_map( $one_line, $notes );
	$pillars  = array_map( $one_line, $pillars );
	$topics   = array_map( $one_line, $topics );

	$name = (string) get_bloginfo( 'name' );
	if ( '' === $name ) {
		$name = 'Signal & Noise';
	}
	$home = rtrim( home_url( '/' ), '/' );

	$lines = array(
		'# ' . $name,
		'',
		// 13.2.6: the summary names the SUBJECT. It used to read "writer, music
		// producer, and audio engineer. Long-form notes on craft" and never said
		// the word provenance; for a generative engine this is the first, often
		// only, paragraph read about the site. Research register, no product.
		// 2026-10-10: the counts are derived (sn_llms_txt_summary_facts()). The
		// hand-written "Forty-plus notes, two SSRN papers" disagreed with the
		// corpus and with this file's own Pillar essays section.
		'> Music provenance research by Juan Lentino (ORCID 0009-0006-8151-5920): why cryptographic records of authorship made at creation, not AI detection after the fact, should anchor music rights. ' . sn_llms_txt_summary_facts( $note_count, $pillars ) . ' Also a producer\'s discography and background.',
		'',
		// 2026.10: the cookie clause follows the Privacy Policy. The Spotify
		// players on /music/ load with the page by the owner's choice and set
		// their own cookies, so "no cross-site tracking cookies" was not true.
		// 2026-10-15: the owner's enrolled devices carry an owner-only marker
		// (traffic lanes), so "no cookies of its own" became "none on readers".
		'Content is hand-written. Analytics are first-party and cookieless; the site sets no cookies on readers; the owner\'s own enrolled devices carry an owner-only marker, and embedded third-party players (such as Spotify) may set their own cookies, governed by that provider\'s privacy policy.',
		'',
		'## Key pages',
		'',
		'- [Provenance](' . $home . '/provenance/): the research hub: the argument, the papers, the verifier.',
		// 2026-10-10: listed on purpose, not derived from /provenance/'s children
		// (the pillar essays have their own section below).
		'- [Objections](' . $home . '/provenance/objections/): the common objections to music provenance, each answered briefly with a link to the full note.',
		'- [Notes](' . $home . '/notes/): every note, one every few days, each signed and anchored (primary writing).',
		'- [Start Here](' . $home . '/notes/start-here/): the map of what a note is, how to verify one, and where to begin.',
		'- [About](' . $home . '/about/): who Juan Lentino is: background and identity.',
		'- [Résumé](' . $home . '/resume/): professional experience and credentials.',
		'- [Curriculum vitae](' . $home . '/cv/): the résumé in Spanish.',
		'- [Services](' . $home . '/services/): two ways to work with Juan: on a record, or on a business.',
		'- [Music & Production](' . $home . '/services/music/): production, mixing, songwriting, mastering, and artist and producer development.',
		'- [Consulting](' . $home . '/services/consulting/): strategy, pricing, operations, and AI adoption for small businesses and creative companies.',
		'- [Music](' . $home . '/music/): discography and featured work.',
		'- [Uses](' . $home . '/about/uses/): tools, gear, and software.',
		'- [Now](' . $home . '/now/): what Juan is focused on right now.',
		'- [Accessibility](' . $home . '/accessibility/): accessibility statement and conformance notes.',
		'- [Contact](' . $home . '/contact/): how to get in touch.',
		'',
	);

	// v10.49.0: the curated pillar essays — the site's cornerstone long-form
	// work (signal-noise/pillar-essays block, command palette, and the
	// get-page-notes-pillars Ability all derive from the same descriptors).
	// The "№ 1.01 · Title" shape mirrors the block cards' vocabulary. An
	// empty descriptor set omits the whole section (honest empty).
	if ( is_array( $pillars ) && array() !== $pillars ) {
		$pillar_lines = array();
		foreach ( $pillars as $pillar ) {
			if ( empty( $pillar['slug'] ) || empty( $pillar['title'] ) ) {
				continue;
			}
			$label = (string) $pillar['title'];
			if ( ! empty( $pillar['designation'] ) ) {
				$label = '№ ' . $pillar['designation'] . ' · ' . $label;
			}
			$row = '- [' . $label . '](' . $home . '/' . trim( (string) $pillar['slug'], '/' ) . '/)';
			if ( ! empty( $pillar['dek'] ) ) {
				$row .= ': ' . $pillar['dek'];
			}
			$pillar_lines[] = $row;
		}
		if ( array() !== $pillar_lines ) {
			$lines[] = '## Pillar essays';
			$lines[] = '';
			$lines   = array_merge( $lines, $pillar_lines );
			$lines[] = '';
		}
	}

	if ( $spanish ) {
		$lines[] = '## In Spanish';
		$lines[] = '';
		foreach ( $spanish as $page ) {
			$lines[] = '- [' . $page['title'] . '](' . $page['url'] . '): ' . $page['summary'];
		}
		$lines[] = '';
	}

	$lines = array_merge( $lines, array(
		'## Feeds',
		'',
		'- [RSS feed](' . $home . '/feed/): subscribe to new Notes.',
		'- [JSON Feed](' . $home . '/feed/json/): machine-readable Notes feed.',
		'',
		'## Machine surfaces',
		'',
		'- [Discovery manifest](' . $home . '/.well-known/agents.json): a JSON index of every machine surface (feeds, sitemap, abilities, and provenance verification) for agents and crawlers.',
		// 2026.10: the endpoint answers 401 without a signed-in user; say so.
		'- [Abilities API](' . $home . '/wp-json/wp-abilities/v1/abilities): the agent and automation surface. It requires an authenticated WordPress user; an anonymous request gets 401.',
		'- Notes as Markdown: append `.md` to a note URL (' . $home . '/notes/<slug>.md) for the note as Markdown.',
	) );
	// The résumé's formats come from the plugin (sn_resume_formats()); no plugin
	// or no published résumé, no line.
	$resume_page = function_exists( 'get_page_by_path' ) ? get_page_by_path( 'resume' ) : null;
	$resume_line = sn_llms_txt_resume_line(
		function_exists( 'sn_resume_formats' ) ? (array) sn_resume_formats( 'resume' ) : array(),
		$resume_page && function_exists( 'sn_prov_machine_pointers_manifest' ) && null !== sn_prov_machine_pointers_manifest( (int) $resume_page->ID )
	);
	if ( '' !== $resume_line ) {
		$lines[] = $resume_line;
	}
	$lines = array_merge( $lines, array(
		'',
		'## Rights',
		'',
		// The default and the exception must travel together. An earlier
		// version of this line said only "AI training permitted with
		// attribution", which is the grant without the gate: a machine
		// reading llms.txt alone would have taken a conditional licence for
		// a standing permission, while Content-Signal and the TDM
		// reservation both say ai-train=no by default. Nothing here may
		// state a permission without the reservation it is an exception to,
		// and "with attribution" may not stand in for the conditions —
		// license.xml deliberately points <standard> at the policy rather
		// than at CC BY 4.0, precisely so the weaker half cannot be read as
		// the whole term. Substance is pinned in tests/llms-txt.php.
		'- [RSL license](' . $home . '/license.xml): machine-readable terms. Search and AI input are permitted unconditionally and free. AI training is reserved by default and permitted only under the attribution conditions stated in the TDM policy.',
		'- [TDM policy](' . $home . '/tdm-policy/): the text-and-data-mining reservation behind the TDM-Reservation headers and [tdmrep.json](' . $home . '/.well-known/tdmrep.json), and the conditions a training license requires.',
		// v12.12.0. sn-rights-signals v1.24.0 answers a VERIFIED agent with the
		// terms in its response headers, keyed to the identity it proved. Stated
		// here because otherwise the behaviour is undiscoverable: only an agent
		// that ALREADY signs would ever see those headers, so the agents most
		// worth reaching — the ones deciding whether signing is worth
		// implementing — would never learn it exists.
		//
		// The final clause is load-bearing and must not be trimmed. It is the
		// v11.5.2 lesson in a new place: there the copy drifted into announcing a
		// conditional licence as a standing permission. The same misreading is
		// available here and is worse — proving WHO you are is not meeting the
		// conditions, and an agent concluding "signed, therefore licensed" would
		// take a licence it does not hold. Pinned in tests/llms-txt.php.
		'- **Identified agents**: a request signed with [Web Bot Auth](https://datatracker.ietf.org/doc/html/draft-meunier-web-bot-auth-architecture-02) and verified at the edge is answered with the license terms in its `TDM-Licence-*` response headers, keyed to the identity it proved. That is an offer addressed to a known party, not a grant: proving who you are does not satisfy the training conditions, which apply in full.',
		'',
	) );

	// 13.2.8: the topics. Every tag carries an owner-written description, and
	// a tag with three or more notes is a real page about its subject; those
	// are the hubs an engine should know before the notes. Same line as the
	// plugin's sitemap rule (SN_SITEMAP_TAG_MIN_NOTES, 15.10.0).
	if ( $full ) {
		$topic_lines = array();
		foreach ( (array) $topics as $topic ) {
			if ( empty( $topic['name'] ) || empty( $topic['url'] ) || (int) ( $topic['count'] ?? 0 ) < 3 ) {
				continue;
			}
			$row = '- [' . $topic['name'] . '](' . $topic['url'] . ')';
			if ( ! empty( $topic['description'] ) ) {
				$row .= ': ' . $topic['description'];
			}
			$topic_lines[] = $row;
		}
		if ( array() !== $topic_lines ) {
			$lines[] = '## Topics';
			$lines[] = '';
			$lines   = array_merge( $lines, $topic_lines );
			$lines[] = '';
		}
	}

	if ( $full && ! empty( $notes ) ) {
		$lines[] = '## Notes';
		$lines[] = '';
		foreach ( $notes as $note ) {
			if ( empty( $note['title'] ) || empty( $note['url'] ) ) {
				continue;
			}
			// 13.2.8: the search title leads when it exists ("Aphorism: plain
			// words"); the aphorism alone otherwise.
			$label = ! empty( $note['seo_title'] ) ? $note['seo_title'] : $note['title'];
			$row   = '- [' . $label . '](' . $note['url'] . ')';
			if ( ! empty( $note['summary'] ) ) {
				$row .= ': ' . $note['summary'];
			}
			$lines[] = $row;
		}
		$lines[] = '';
	}

	return implode( "\n", $lines ) . "\n";
}

/**
 * The Machine surfaces line for the résumé's formats, or '' when there are none.
 *
 * @param array<string,string> $f      Format name => URL (signal-and-noise-tools sn_resume_formats()).
 * @param bool                 $signed Whether /resume has an anchored version; only then is the proof named.
 * @return string
 */
function sn_llms_txt_resume_line( array $f, $signed = false ) {
	$names = array( 'markdown' => 'Markdown', 'json_resume' => 'JSON Resume', 'pdf' => 'PDF', 'vcard' => 'vCard' );
	$links = array();
	foreach ( $names as $k => $label ) {
		if ( ! empty( $f[ $k ] ) ) {
			$links[] = '[' . $label . '](' . $f[ $k ] . ')';
		}
	}
	if ( array() === $links ) {
		return '';
	}
	return '- Résumé formats: ' . implode( ', ', $links ) . '. One source, the same facts as the page'
		. ( $signed ? '; the Markdown front matter and the JSON Resume meta link the page\'s Bitcoin-anchored authorship proof.' : '.' );
}

/**
 * Collect recent published posts for /llms-full.txt. Not exercised by the
 * standalone fixture (which injects rows) — it needs a live WP_Query.
 *
 * @param int $limit Max posts.
 * @return array<int,array{title:string,url:string,summary:string}>
 */
function sn_llms_txt_recent_notes( $limit = 40 ) {
	$notes = array();
	$query = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			// v10.51.1 (hardening gate): a password-protected post IS
			// status=publish. The summary comes from get_the_excerpt(), whose
			// post_password_required() guard depends on the reader's cookie;
			// this gate does not. /llms-full.txt is read by LLM
			// crawlers, so ingestion is irreversible. Matches feed-json's gate.
			'has_password'        => false,
			'posts_per_page'      => (int) $limit,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'orderby'             => 'date',
			'order'               => 'DESC',
		)
	);
	foreach ( $query->posts as $post ) {
		// Defense in depth: the query gate above is the fix; this is the belt
		// (feed-json carries the same pair).
		if ( '' !== (string) ( $post->post_password ?? '' ) ) {
			continue;
		}
		// Core's excerpt pipeline, not raw post_content: get_the_excerpt() drops
		// shortcodes and the blocks core leaves out of an excerpt, and applies
		// post_password_required(). A manual excerpt is kept whole. Decoded,
		// because wptexturize's entities would read literally in text/plain.
		$summary = get_the_excerpt( $post );
		$summary = html_entity_decode( wp_strip_all_tags( has_excerpt( $post ) ? $summary : wp_trim_words( $summary, 28, '…' ) ), ENT_QUOTES, 'UTF-8' );
		// 13.2.8: the search title ("Aphorism: plain words", the plugin's
		// _sn_seo_title override) rides beside the H1 when it exists, so an
		// engine reading this index gets both names for every note.
		$seo_title = function_exists( 'get_post_meta' ) ? (string) get_post_meta( $post->ID, '_sn_seo_title', true ) : '';
		$notes[] = array(
			// html_entity_decode() BEFORE stripping tags: get_the_title()
			// returns entity-encoded text (WordPress stores "&" as "&#038;"),
			// and this ships into a text/plain file read by LLM crawlers (#335).
			'title'     => wp_strip_all_tags( html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) ),
			'seo_title' => wp_strip_all_tags( html_entity_decode( $seo_title, ENT_QUOTES, 'UTF-8' ) ),
			'url'       => get_permalink( $post ),
			'summary'   => $summary,
		);
	}
	wp_reset_postdata();
	return $notes;
}

/**
 * The tags as topics: name, archive URL, note count, owner-written description.
 *
 * @since 13.2.8
 * @return array
 */
function sn_llms_txt_topics() {
	$terms = get_terms( array( 'taxonomy' => 'post_tag', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );
	if ( ! is_array( $terms ) ) {
		return array();
	}
	$topics = array();
	foreach ( $terms as $term ) {
		if ( ! is_object( $term ) ) {
			continue;
		}
		$link = get_term_link( $term );
		if ( ! is_string( $link ) ) {
			continue;
		}
		$topics[] = array(
			'name'        => wp_strip_all_tags( html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' ) ),
			'url'         => $link,
			'count'       => (int) $term->count,
			'description' => wp_strip_all_tags( html_entity_decode( (string) $term->description, ENT_QUOTES, 'UTF-8' ) ),
		);
	}
	return $topics;
}

/**
 * The ways into the Spanish site: its home, its notes and its research hub,
 * each when it is published and does not wait to be read (the plugin says which
 * pages wait).
 *
 * @return array<int,array{title:string,url:string,summary:string}>
 */
function sn_llms_txt_spanish_pages() {
	$doors = array(
		'/'           => array( 'Inicio', 'the home page.' ),
		'/notes'      => array( 'Notas', 'the notes, translated by AI, each with a link to the English original.' ),
		'/provenance' => array( 'Firma de Origen', 'the research hub, translated by AI.' ),
	);
	$rows  = array();
	foreach ( $doors as $path => list( $title, $summary ) ) {
		$url = sn_lang_spanish_url_for( $path );
		if ( '' === $url || ( function_exists( 'sn_note_es_is_unread' ) && sn_note_es_is_unread( (int) sn_lang_spanish_page_id( $path ) ) ) ) {
			continue;
		}
		$rows[] = array( 'title' => $title, 'url' => $url, 'summary' => $summary );
	}
	return $rows;
}

/**
 * Emit the text/plain header + body. Split from the handler so it is testable
 * without exit(). No forced status: the sn_machine rewrite route
 * (inc/machine-routes.php) already resolves as 200, not a 404.
 *
 * @param bool $full Serve the full corpus variant.
 */
function sn_llms_txt_send( $full = false ) {
	header( 'Content-Type: text/plain; charset=' . get_option( 'blog_charset', 'UTF-8' ) );
	// The shared-cache lifetime (inc/cache-headers.php); anonymous only.
	if ( function_exists( 'sn_edge_cache_send_machine' ) ) {
		sn_edge_cache_send_machine();
	}
	$notes = $full ? sn_llms_txt_recent_notes() : array();
	// v10.49.0: the curated pillar essays ride both variants. Memoized +
	// hardened derivation (inc/abilities-helpers.php, v10.48.0) — safe to
	// call per request; degrades to array() (section omitted) standalone.
	$pillars = function_exists( 'sn_theme_pillar_descriptors' ) ? (array) sn_theme_pillar_descriptors() : array();
	$topics = $full ? sn_llms_txt_topics() : array();
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain-text markdown from home_url() + published post titles/permalinks + the curated pillar descriptors + the tag descriptions; esc_html would corrupt the "&" and markdown punctuation in a text/plain document.
	echo sn_llms_txt_body( $full, $notes, $pillars, $topics, sn_llms_txt_note_count(), sn_llms_txt_spanish_pages() );
}

/**
 * template_redirect handler: serve the requested llms file, then exit.
 */
function sn_llms_txt_maybe_serve() {
	$req     = (string) get_query_var( 'sn_machine' );
	$variant = sn_llms_txt_variant( $req );
	if ( '' === $variant ) {
		return;
	}
	sn_llms_txt_send( 'full' === $variant );
	exit;
}

if ( ! defined( 'SN_LLMS_TXT_TEST' ) || ! SN_LLMS_TXT_TEST ) {
	add_action( 'template_redirect', 'sn_llms_txt_maybe_serve', 0 );
}

/**
 * The summary's counts, derived so the sentence cannot disagree with the
 * corpus. PURE. A count that is unknown is left out, never guessed.
 *
 * @param int|null $note_count Published notes (sn_llms_txt_note_count()), or null.
 * @param array    $pillars    The pillar descriptors the Pillar essays section lists.
 * @return string
 */
function sn_llms_txt_summary_facts( $note_count, $pillars ) {
	$words  = array( 1 => 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine' );
	$papers = 0;
	foreach ( is_array( $pillars ) ? $pillars : array() as $p ) {
		$papers += ( ! empty( $p['slug'] ) && ! empty( $p['title'] ) ) ? 1 : 0;
	}
	$facts = array();
	if ( is_int( $note_count ) && $note_count > 0 ) {
		$facts[] = $note_count . ' ' . ( 1 === $note_count ? 'note' : 'notes' );
	}
	if ( $papers > 0 ) {
		$facts[] = ( $words[ $papers ] ?? (string) $papers ) . ' SSRN ' . ( 1 === $papers ? 'paper' : 'papers' );
	}
	$facts[] = 'a verifier that runs in the reader\'s browser';
	return ucfirst( implode( ', ', $facts ) ) . '.';
}

/**
 * Published, non-password posts: the count the summary states. The same
 * corpus /notes/ and the Notes section list (sn_notes_query_posts(),
 * sn_llms_txt_recent_notes()): the theme's notes are every published post,
 * not a category. `suppress_filters` keeps other code's posts_* filters out of
 * the count. null when the query carries no count.
 *
 * @return int|null
 */
function sn_llms_txt_note_count() {
	$q = new WP_Query( array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'has_password'        => false,
		'fields'              => 'ids',
		'posts_per_page'      => 1,
		'ignore_sticky_posts' => true,
		'suppress_filters'    => true,
	) );
	return isset( $q->found_posts ) ? (int) $q->found_posts : null;
}
