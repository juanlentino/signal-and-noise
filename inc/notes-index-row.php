<?php
/**
 * Signal & Noise theme — /notes index ROW + YEAR-SPINE rendering (v11.10.0).
 *
 * Extracted from inc/page-notes-render.php, which was carrying the markup for
 * two near-identical rows (the pinned Start-here row and the chronological
 * row) that had already drifted apart once.
 *
 * The index reads as a MANIFEST, not a feed:
 *   - one dense ledger line per Note (date | title | stamp);
 *   - the excerpt stays in the DOM for crawlers, AEO and screen readers, and
 *     is collapsed visually so the titles — aphorisms that read as a
 *     manifesto in sequence — can actually be read in sequence;
 *   - row differentiators are EDITORIAL ONLY: reading time, tags, provenance
 *     version. Never traffic or decay. Publishing per-note performance would
 *     cut against the ML kernel's refusals and turn a reading list into a
 *     leaderboard.
 *
 * @package SignalNoise
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One index row.
 *
 * @param WP_Post $p    The post.
 * @param array   $args {
 *     @type bool $pinned    Render the blood "Start here" flag.
 *     @type bool $show_type Render the corpus-type label (search mode).
 *     @type bool $es        A row of the Spanish list (inc/notes-es-list.php).
 * }
 * @return void Echoes.
 */
function sn_notes_render_row( $p, $args = array() ) {
	if ( ! $p ) {
		return;
	}
	$pinned    = ! empty( $args['pinned'] );
	$show_type = ! empty( $args['show_type'] );
	// On the Spanish list the row shows the Spanish note; without one it shows
	// this note, and says what in it is English: the title, and the summary
	// when it has none in Spanish.
	$es    = ! empty( $args['es'] );
	$shown = $es ? sn_notes_es_shown( $p ) : $p;
	$lang  = $es && $shown === $p ? ' lang="en"' : '';

	$excerpt = $es ? sn_notes_es_summary( $p ) : get_the_excerpt( $p );
	// v13.0.0: in search mode the plugin may answer with the sentence that
	// matched, query words in <mark>. Anything that is not literally the
	// excerpt came from the filter and is trusted for exactly one tag.
	$term    = $es ? '' : sn_notes_search_term();
	$snippet = ( '' !== $term ) ? (string) apply_filters( 'sn_notes_search_snippet', $excerpt, (int) $p->ID, $term ) : $excerpt;
	$tags    = $pinned ? array() : sn_notes_row_tags( $p->ID, 2, $es );
	// The signed text is the English one.
	$version = $es ? 0 : sn_notes_prov_version( $p->ID );

	echo '<li class="sn-notes-row' . ( $pinned ? ' is-pinned' : '' ) . '">';

	echo '<div class="sn-notes-row-spec">';
	if ( $pinned ) {
		echo '<span class="sn-notes-row-pin">' . esc_html__( 'Start here', 'signal-and-noise' ) . '</span>';
	}
	// The catalog number (2026.10): the note's place among published notes.
	// Decorative to a screen reader, which already has the list order.
	$no = $pinned ? 0 : sn_notes_catalog_number( $p->ID );
	if ( $no > 0 ) {
		echo '<span class="sn-notes-row-no" aria-hidden="true">' . esc_html( sprintf( '%03d', $no ) ) . '</span>';
	}
	echo '<time class="sn-notes-row-date" datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">'
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helper returns esc_html()'d output; escaping again would double-encode.
		. sn_notes_render_date( $p )
		. '</time>';
	echo '</div>';

	echo '<div class="sn-notes-row-content">';
	// v11.12.0: the SOURCE half of the title morph. This row replaced a
	// core/post-title block in the v11.10.0 redesign, which silently took the
	// row out of render_block_core/post-title's reach — the note's hero kept its
	// name, the row lost one, and a morph with a named destination and an
	// unnamed source is just the root cross-fade. Same helper, same string.
	$sn_vt = function_exists( 'sn_view_transition_name' ) ? sn_view_transition_name( $shown->ID ) : '';
	// H2, not H3. The page's only heading above a row is the H1 headline
	// (inc/page-notes-render.php) -- the section label beneath it is a <p>
	// wired through aria-labelledby, so an H3 here skipped a level on every
	// index, tag archive and search view (WCAG 1.3.1). The same row on the 404
	// page has been an H2 since it was built; the cited-by and related-notes
	// footers keep H3 because they sit under an H2 of their own.
	echo '<h2 class="sn-notes-row-title"';
	if ( '' !== $sn_vt ) {
		echo ' style="view-transition-name: ' . esc_attr( $sn_vt ) . ';"';
	}
	echo '><a href="' . esc_url( get_permalink( $shown ) ) . '"' . ( $lang ? ' hreflang="en"' . $lang : '' ) . '>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $lang is one of two literals.
		. esc_html( get_the_title( $shown ) ) . '</a></h2>';
	// Search mode: where the term occurs across this note (inc/search-marker-lane.php).
	if ( '' !== $term && function_exists( 'sn_notes_row_lane_html' ) ) {
		$plain = wp_strip_all_tags( sn_visible_content( get_post_field( 'post_content', $p ) ) );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the helper escapes every value it emits.
		echo sn_notes_row_lane_html( sn_notes_term_positions( $plain, $term ) );
	}
	echo '</div>';

	echo '<div class="sn-notes-row-meta">';
	echo '<span class="sn-notes-row-rt">' . esc_html( sn_notes_render_reading_time( $shown->ID ) ) . '</span>';
	if ( $show_type ) {
		echo '<span class="sn-notes-row-sep" aria-hidden="true">&middot;</span>';
		echo '<span class="sn-notes-row-type">' . esc_html( sn_notes_result_type_label( $p ) ) . '</span>';
	}
	foreach ( $tags as $tag ) {
		echo '<span class="sn-notes-row-sep" aria-hidden="true">&middot;</span>';
		$tag_lang = 'en' === $tag['lang'] ? ' lang="en"' : '';
		if ( '' !== $tag['url'] ) {
			echo '<a class="sn-notes-row-tags" href="' . esc_url( $tag['url'] ) . '"' . $tag_lang . '>' . esc_html( $tag['name'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tag_lang is one of two literals.
		} else {
			echo '<span class="sn-notes-row-tags"' . $tag_lang . '>' . esc_html( $tag['name'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tag_lang is one of two literals.
		}
	}
	// v2+ only. "Signed once" is true of nearly every Note, so rendering v1
	// thirty times costs a column and says nothing; from v2 it reports what
	// the date cannot — this argument was revisited, and the revision signed.
	if ( sn_notes_prov_version_is_notable( $version ) ) {
		echo '<span class="sn-notes-row-sep" aria-hidden="true">&middot;</span>';
		echo '<span class="sn-notes-row-prov" title="' . esc_attr__( 'Substantively revised and signed this many times', 'signal-and-noise' ) . '">'
			. esc_html( sprintf( 'v%d', (int) $version ) ) . '</span>';
	}
	echo '</div>';

	if ( $excerpt || $snippet ) {
		echo '<div class="sn-notes-row-excerpt-wrap">';
		if ( $snippet !== $excerpt ) {
			// wp_kses strips every attribute and every other tag; it does NOT balance
			// tags, so force_balance_tags closes a <mark> a buggy filter left open first, and kses (outermost, as WPCS requires) strips the rest —
			// styling bleed at worst, but one line closes it.
			echo '<p class="sn-notes-row-excerpt">' . wp_kses( force_balance_tags( $snippet ), array( 'mark' => array() ) ) . '</p>';
		} else {
			echo '<p class="sn-notes-row-excerpt"' . ( $lang && '' === sn_notes_es_known_summary( $p ) ? $lang : '' ) . '>' . esc_html( wp_strip_all_tags( $excerpt ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $lang is one of two literals.
		}
		echo '</div>';
	}

	echo '</li>';
}

/**
 * Rows for one year, subdivided by month, with surplus months collapsed.
 *
 * THE YEAR IS THE WRONG BOUNDING UNIT ON ITS OWN. At the observed cadence —
 * 22 Notes scheduled across ten weeks, ~114/year — a single open year reaches
 * ~4,900px by December, which is the exact wall this redesign removed. The year
 * spine can only collapse whole years, so it does nothing until January. The
 * month is the finer unit that bounds growth INSIDE a year.
 *
 * So the same rule runs at both granularities: expand newest-first until the
 * page carries substance, then collapse the surplus. $shown is shared by
 * reference across years and months, so the budget is spent once, globally —
 * the page holds roughly a screen and a half of rows no matter how large the
 * corpus grows.
 *
 * Month bands are deliberately QUIETER than year bands — no rule. The year band
 * divides; the month band only marks where you are.
 *
 * @param array $posts
 * @param array $args  Passed through to sn_notes_render_row().
 * @param int   $shown Running count of rows already expanded (by reference).
 * @return void Echoes.
 */
function sn_notes_render_months( $posts, $args = array(), &$shown = null ) {
	$local = 0;
	if ( null === $shown ) {
		$shown = &$local;
	}
	if ( ! sn_notes_month_dividers_are_useful( count( (array) $posts ) ) ) {
		sn_notes_render_row_list( $posts, $args );
		$shown += count( (array) $posts );
		return;
	}
	foreach ( sn_notes_group_by_month( $posts ) as $key => $month_posts ) {
		$count = count( $month_posts );
		$label = empty( $args['es'] ) ? date_i18n( 'F', strtotime( $key . '-01 00:00:00' ) ) : sn_notes_es_month( (int) substr( $key, 5 ) );
		$band  = '<p class="sn-notes-month-band"><span class="sn-notes-month-m">' . esc_html( $label )
			. '</span><span class="sn-notes-month-sep" aria-hidden="true">&middot;</span><span class="sn-notes-month-n">'
			. esc_html( number_format_i18n( $count ) ) . '</span></p>';

		if ( $shown < SN_NOTES_SPINE_MIN_VISIBLE ) {
			echo $band; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- assembled from esc_html() above.
			sn_notes_render_row_list( $month_posts, $args );
			$shown += $count;
			continue;
		}
		echo '<details class="sn-notes-month">';
		echo '<summary>' . $band . '</summary>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- assembled from esc_html() above.
		sn_notes_render_row_list( $month_posts, $args );
		echo '</details>';
	}
}

/**
 * A flat <ol> of rows.
 *
 * @param array $posts
 * @param array $args Passed through to sn_notes_render_row().
 * @return void Echoes.
 */
function sn_notes_render_row_list( $posts, $args = array() ) {
	echo '<ol class="sn-notes-index-list">';
	foreach ( (array) $posts as $p ) {
		sn_notes_render_row( $p, $args );
	}
	echo '</ol>';
}

/**
 * How many rows the spine must leave visible before it starts collapsing.
 *
 * The spine's job is to bound a long page, NOT to hide the corpus. Collapsing
 * strictly by "newest year open, everything else closed" fails on the only
 * distribution this site will ever actually have: the corpus began in
 * 2026-04, so the spine's FIRST real activation is January 2027 — a year
 * holding one or two Notes, sitting above a year holding thirty-plus. That
 * rule would have shown a reader two rows and folded the entire argument
 * behind a closed line, on the exact day it switched on.
 *
 * So years expand newest-first until this many rows are showing. The year that
 * crosses the line stays open; only genuine surplus collapses.
 */
const SN_NOTES_SPINE_MIN_VISIBLE = 24;

/**
 * Rows in a year before it gets month dividers.
 *
 * A divider that fires on four rows is texture, not structure. Below this, a
 * year reads fine as one run and chopping it works against the reason the rows
 * were made dense — the titles are meant to be read in sequence.
 */
const SN_NOTES_MONTH_DIVIDER_MIN = 12;

/**
 * The year spine: enough years open to carry the page, the rest collapsed.
 *
 * This is what bounds the visible page permanently. Pagination was the wrong
 * instrument — you reach for it when a list has no structure but recency, and
 * it hides the corpus behind numbered pages that say nothing about what is on
 * them. A year band says what it is holding.
 *
 * Falls back to a flat list when the corpus spans a single year, so the
 * structure appears the moment it discriminates rather than drawing a
 * decorative band that restates the count already in the section header.
 *
 * @param array $posts
 * @param array $args Passed through to sn_notes_render_row().
 * @return void Echoes.
 */
function sn_notes_render_year_spine( $posts, $args = array() ) {
	$grouped = sn_notes_group_by_year( $posts );
	$shown   = 0;
	if ( ! sn_notes_year_spine_is_useful( $grouped ) ) {
		// The state the site is actually in and will stay in through 2026: one
		// year, no year spine. The MONTH dividers carry the whole structure
		// here, which is why they must be able to collapse on their own.
		sn_notes_render_months( $posts, $args, $shown );
		return;
	}
	foreach ( $grouped as $year => $year_posts ) {
		$count = count( $year_posts );
		$band  = '<p class="sn-notes-year-band"><span class="sn-notes-year-y">' . esc_html( (string) $year )
			. '</span><span class="sn-notes-year-sep" aria-hidden="true">&middot;</span><span class="sn-notes-year-n">'
			. esc_html( number_format_i18n( $count ) ) . '</span></p>';

		// Open while the page is still thin. The check runs BEFORE this year's
		// rows are counted, so the year that crosses the threshold is itself
		// open — a reader always lands on a page with substance on it.
		if ( $shown < SN_NOTES_SPINE_MIN_VISIBLE ) {
			echo '<section class="sn-notes-year">';
			echo $band; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- assembled from esc_html() above.
			sn_notes_render_months( $year_posts, $args, $shown );
			echo '</section>';
			continue;
		}
		echo '<details class="sn-notes-year">';
		echo '<summary>' . $band . '</summary>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- assembled from esc_html() above.
		sn_notes_render_row_list( $year_posts, $args );
		echo '</details>';
	}
}
