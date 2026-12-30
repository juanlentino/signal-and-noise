<?php
/**
 * Signal & Noise — /notes full PHP renderer.
 *
 * Included by the `template_redirect` hook in inc/page-notes-template.php for
 * /notes, its search, the tag archives, and the Spanish list at /notas/ with its
 * tags. It prints the whole HTML document: WordPress does not pick a block
 * template for these views. On a Spanish one ($sn_es) sn_theme_t() gives the
 * words in Spanish, and inc/notes-es-list.php the notes; the markup is one.
 *
 * Layout direction: "Industrial Catalog". The page is a directory listing: note
 * rows in mono, with the date and meta column on the left like a magazine spec
 * line. The colors are the theme.json palette. (The numbered pillar-essay rail
 * is the signal-noise/pillar-essays block, blocks/pillar-essays/, which the
 * owner places.)
 *
 * @package SignalNoise
 * @since 7.0.x
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// The pure helpers this renderer calls (sn_notes_query_posts,
// sn_notes_search_term, sn_notes_hero_stats, …) are loaded by
// inc/notes-index-helpers.php. This file is RENDER PATH ONLY: including it
// prints the full document, so the tests require the helpers module instead.

// ── BEGIN PAGE OUTPUT ──────────────────────────────────────────
$sn_es        = sn_notes_es_is_view();
$sn_term      = $sn_es ? sn_notes_es_search_term() : sn_notes_search_term();
$query        = $sn_es ? sn_notes_es_query( $sn_term, sn_notes_current_tag_id() ) : sn_notes_query_posts();
$sn_index_url = $sn_es ? sn_notes_es_list_url() : home_url( '/notes/' );
$sn_searching = ( '' !== $sn_term );
$sn_quoted    = static fn( $html ) => $sn_es ? '&laquo;' . $html . '&raquo;' : '&ldquo;' . $html . '&rdquo;'; // Escaped in, escaped out.
// Hero meta (browse mode only): corpus-level stats via the testable helper —
// found_posts, not the per-page post_count, so "N entries" is the whole corpus
// on every page; "Last updated" shows only when posts[0] is genuinely newest.
$sn_hero_stats = sn_notes_hero_stats( $query );
$entry_count   = $sn_hero_stats['count'];
$latest_date   = $sn_hero_stats['latest_date'];

// Tag-archive context. $sn_filtered (search OR tag) hides the hero corpus
// stats and the Start-here pinned card (both mislabel filtered results).
$sn_tag_id   = sn_notes_current_tag_id();
$sn_tag      = ( $sn_tag_id > 0 );
$sn_tag_obj  = null;
$sn_tag_html = ''; // The tag's name, escaped.
if ( $sn_tag ) {
	$sn_tag_obj  = get_queried_object();
	$sn_tag_name = ( $sn_tag_obj && isset( $sn_tag_obj->name ) ) ? $sn_tag_obj->name : '';
	$sn_tag_html = $sn_es ? sn_notes_es_tag_html( $sn_tag_obj ) : esc_html( $sn_tag_name );
}
$sn_filtered      = $sn_searching || $sn_tag;
$sn_start_here_id = $sn_filtered ? 0 : sn_notes_start_here_id();
if ( $sn_es ) {
	$sn_start_here_id = 0; // No card on the Spanish list: the note is a row, in its place by date.
}

// The stickied note is floated to the TOP of the index (page 1) and is
// excluded from $query (post__not_in) so it never appears twice; page 2+ does
// not repeat it — standard WP sticky semantics, which a secondary WP_Query
// does not provide on its own. Add it back into the displayed corpus count.
$sn_pin_on_page1 = ( $sn_start_here_id > 0 && sn_notes_current_page() <= 1 );
if ( $sn_start_here_id > 0 ) {
	$entry_count += 1;
}

// The router only short-circuits a tag archive for a REAL term, so force
// HTTP 200 here — even a valid-but-empty tag archive should be 200, not the
// 404 WP may have committed before template_redirect.
if ( $sn_tag ) {
	status_header( 200 );
}

// PRE-RENDER the header and footer template parts so their block-
// layout CSS (e.g. `.wp-container-core-group-is-layout-... { flex-
// wrap, justify-content, … }`) gets registered with WP_Style_Engine
// BEFORE wp_head() runs. Without this two-pass, the layout styles
// for the .sn-header / .sn-footer flex containers are queued AFTER
// wp_head() has already printed its stylesheet — they end up nowhere
// in the document, and the header nav packs left instead of right
// (no space-between), the footer copyright packs left instead of
// right, etc. Output buffer captures the markup; WP's style-engine
// receives the side effects.
//
// This pass MUST run BEFORE wp_head().
ob_start();
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- do_blocks() output is trusted rendered block HTML (the theme's own header template part); escaping it would corrupt the markup. Captured here only to register block-layout styles before wp_head().
echo do_blocks( '<!-- wp:template-part {"slug":"header","area":"header"} /-->' );
$sn_header_html = ob_get_clean();

ob_start();
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- do_blocks() output is trusted rendered block HTML (the theme's own footer template part); must not be escaped.
echo do_blocks( '<!-- wp:template-part {"slug":"footer","area":"footer"} /-->' );
$sn_footer_html = ob_get_clean();

// OWNER SLOT: the Notes Page's own content, printed at the top of the hero's
// side column. On a wide screen a block there adds no height until that column
// is taller than the one beside it; between the hero and the index it would
// push every row down.
//
// Pre-rendered with the header and footer for the same reason they are: a
// block's stylesheet is queued WHEN IT RENDERS, so this pass MUST run BEFORE
// wp_head().
$sn_slot_html = '';
$sn_slot_page = get_page_by_path( 'notes' );
if ( $sn_es ) {
	$sn_slot_page = sn_notes_es_slot_page( $sn_slot_page );
}
// Printed while the page is published and has no password.
if ( $sn_slot_page && 'publish' === $sn_slot_page->post_status && '' === $sn_slot_page->post_password ) {
	$sn_slot_raw = (string) get_post_field( 'post_content', $sn_slot_page );
	if ( '' !== trim( $sn_slot_raw ) ) {
		ob_start();
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- do_blocks() output is trusted rendered block HTML from the owner's own Page body, the same trust model as any other WP page render.
		echo do_blocks( $sn_slot_raw );
		$sn_slot_html = ob_get_clean();
	}
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php
// Core prints the <title> in wp_head(), with the text of the
// pre_get_document_title filter in inc/page-notes-template.php. Do not print
// one here: the page would have two.
wp_head();
?>
</head>
<body <?php body_class( 'sn-notes-body' ); ?>>
<?php wp_body_open(); ?>
<?php sn_skip_link_outside_block_templates(); ?>

<?php
// Header was pre-rendered above (before wp_head ran) so the block-
// layout styles registered correctly. Now we just echo the captured
// HTML.
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $sn_header_html is trusted do_blocks() output captured above; must not be re-escaped.
echo $sn_header_html;
?>

<main class="sn-notes-page<?php echo $sn_es ? ' sn-notes-page--summaries' : ''; ?>" id="wp--skip-link--target">

	<header class="sn-notes-hero">
		<?php // The eyebrow is a kicker across the grid and the dek reads under the
		      // title. The side column holds the owner slot and the feed line; the
		      // corpus figures are in the index header below. ?>
		<p class="sn-notes-eyebrow"><?php if ( $sn_tag ) : ?><?php echo esc_html( sn_theme_t( 'Topic', 'Tema' ) ); ?> &middot; <?php echo $sn_tag_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?><?php else : ?><?php echo esc_html( sn_theme_t( 'Index', 'Índice' ) ); ?> &middot; <?php echo esc_html( wp_date( 'Y' ) ); ?><?php endif; ?></p>
		<div class="sn-notes-hero-title">
			<h1 class="sn-notes-headline"><?php echo esc_html( sn_theme_t( 'Notes.', 'Notas.' ) ); ?></h1>
			<?php
			// A tag archive that carries its own description says THAT; every
			// other view keeps the corpus dek, and so does a tag with no
			// description written yet.
			$sn_tag_desc = sn_notes_tag_description();
			?>
			<?php if ( '' !== $sn_tag_desc ) : ?>
			<p class="sn-notes-dek"><?php echo $sn_es ? sn_notes_es_text_html( $sn_tag_obj->description ) : esc_html( $sn_tag_desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sn_notes_es_text_html() escapes. ?></p>
			<?php else : ?>
			<p class="sn-notes-dek"><?php if ( $sn_es ) : ?>Notas de trabajo sobre música, IA y la infraestructura que hay detrás. Escribo cuando hay algo que vale la pena contar.<?php else : ?>Working notes on music, AI, and the infrastructure underneath. Written when there&rsquo;s something worth writing.<?php endif; ?></p>
			<?php endif; ?>
			<?php
			// Start Here is a PAGE under /notes/, so it is absent from the post
			// query that builds the index below — without this link the corpus
			// has no route to its own front door. Rendered unconditionally
			// (unlike the corpus meta, which is filtered-state suppressed):
			// wayfinding is most useful precisely when a newcomer landed on a
			// tag or search view. Resolver returns 0 if the page is gone, so a
			// missing page removes the link rather than serving a 404.
			$sn_start_here_page = $sn_es ? sn_notes_es_start_here_page_id() : sn_notes_start_here_page_id();
			?>
			<?php // The wayfinding row shows on every view, tag archives and searches too:
			      // a reader who has just opened a tag is the one who wants the tag
			      // index. (The corpus figures below are left out there, because they
			      // would not describe that list.) Deliberately NOT in the header menu:
			      // a secondary index does not rank beside Home and About. The Spanish
			      // list has the row when the companion plugin serves its tag pages.
			if ( ! $sn_es || sn_notes_es_pages_ready() ) : ?>
			<div class="sn-notes-wayfinding">
				<?php if ( $sn_start_here_page ) : ?>
				<p class="sn-notes-start-here">
					<a href="<?php echo esc_url( get_permalink( $sn_start_here_page ) ); ?>"><?php echo esc_html( sn_theme_t( 'First time? Start here', '¿Primera vez? Empezá acá' ) ); ?><span class="sn-notes-start-here-arrow" aria-hidden="true">&rarr;</span></a>
				</p>
				<?php endif; ?>
				<?php // Quiet by design: Start Here is a bordered target (v11.9.4) and
				      // a second identical box would rank the glossary as an equal call
				      // to action. Same mono/blood voice, underline instead of a border. ?>
				<p class="sn-notes-all-tags">
					<a href="<?php echo esc_url( $sn_es ? home_url( '/notas/etiquetas/' ) : home_url( '/notes/tags/' ) ); ?>"><?php echo esc_html( sn_theme_t( 'All tags', 'Todas las etiquetas' ) ); ?></a>
				</p>
			</div><?php endif; ?>

		</div>
		<div class="sn-notes-hero-side">
			<?php
			// The owner slot leads the column: the program above, the feed
			// address below it. Empty body renders nothing at all.
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $sn_slot_html is trusted do_blocks() output captured above; must not be re-escaped.
			echo $sn_slot_html;
			?>
			<?php // The two feed addresses. Both come from their accessors, never a literal:
			      // inc/feed-subscribe-page.php and inc/feed-json.php each hold one. The
			      // old /notes/subscribe/ page redirects to this index.
			      //
			      // The reader names are plain text, not links: this page sends no one to
			      // them. "among others" is deliberate: other people's software changes.
			if ( ! $sn_es ) : ?>
			<p class="sn-notes-subscribe">
				Every note lands in whatever reader you already use, the day it goes up:
				<a href="<?php echo esc_url( sn_subscribe_feed_url() ); ?>">RSS</a> or <a href="<?php echo esc_url( sn_feed_json_pretty_url() ); ?>">JSON Feed</a>. No reader yet? NetNewsWire, Reeder and Feedbin read both, among others.<span class="sn-notes-cursor" aria-hidden="true"></span>
			</p>
			<p class="sn-notes-subscribe-privacy">Nothing is sent to me, and nothing about you is collected: a reader fetches the file the same way a browser fetches a page.</p>
			<?php // The line above is its own paragraph on purpose: on a site about what
			      // gets recorded about people, how the feed behaves is the point.
			else : // One sentence in Spanish. A feed that carries the English notes says so on its link.
				$sn_es_feed = sn_notes_es_feed_url(); ?>
			<p class="sn-notes-subscribe">Las notas llegan a tu lector de feeds el día que salen: <a href="<?php echo esc_url( '' !== $sn_es_feed ? $sn_es_feed : sn_subscribe_feed_url() ); ?>"<?php echo '' !== $sn_es_feed ? '' : ' hreflang="en"'; ?>>RSS</a> o <a href="<?php echo esc_url( sn_feed_json_pretty_url() ); ?>" hreflang="en">JSON Feed</a>.<span class="sn-notes-cursor" aria-hidden="true"></span></p>
			<?php endif; ?>
		</div>
	</header>

	<?php if ( ! $sn_searching ) : ?>
	<hr class="sn-notes-rule" aria-hidden="true">
	<?php endif; ?>

	<section class="sn-notes-index-section" aria-labelledby="sn-index-heading">

		<search>
		<form class="sn-notes-search" method="get" action="<?php echo esc_url( $sn_index_url ); ?>">
			<label class="screen-reader-text" for="sn-notes-q"><?php echo esc_html( sn_theme_t( 'Search notes', 'Buscar notas' ) ); ?></label>
			<input type="search" id="sn-notes-q" name="<?php echo $sn_es ? 'buscar' : 's'; ?>" value="<?php echo esc_attr( $sn_term ); ?>" placeholder="<?php echo esc_attr( sn_theme_t( 'Search notes', 'Buscar notas' ) ); ?>" autocomplete="off" />
			<button type="submit" aria-label="<?php echo esc_attr( sn_theme_t( 'Search', 'Buscar' ) ); ?>"><span aria-hidden="true">&rarr;</span></button>
		</form>
		</search>

		<div class="sn-notes-section-wrap">
			<?php if ( $sn_searching ) : ?>
				<p class="sn-notes-section-label" id="sn-index-heading"><?php echo esc_html( sn_theme_t( 'Notes: Search', 'Notas: búsqueda' ) ); ?> &middot; <?php echo $sn_quoted( esc_html( $sn_term ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped here; the marks are entities. ?></p>
				<a class="sn-notes-section-clear" href="<?php echo esc_url( $sn_index_url ); ?>"><?php echo esc_html( sn_theme_t( 'Clear', 'Borrar' ) ); ?> &times;</a>
			<?php elseif ( $sn_tag ) : ?>
				<p class="sn-notes-section-label" id="sn-index-heading"><?php echo esc_html( sn_theme_t( 'Notes: Tag', 'Notas: etiqueta' ) ); ?> &middot; <?php echo $sn_quoted( $sn_tag_html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></p>
				<a class="sn-notes-section-clear" href="<?php echo esc_url( $sn_index_url ); ?>"><?php echo esc_html( sn_theme_t( 'All notes', 'Todas las notas' ) ); ?></a>
			<?php else : ?>
				<p class="sn-notes-section-label" id="sn-index-heading"><?php echo esc_html( sn_theme_t( 'Notes: Index', 'Notas: índice' ) ); ?></p>
				<?php // The corpus figures: the number of notes and the newest note's date.
				      // Only in this branch, the unfiltered index: on a tag or search view
				      // they would not describe the list shown. ?>
				<span class="sn-notes-section-count"><?php
					echo esc_html( sprintf( '%02d', (int) $entry_count ) );
					if ( $latest_date ) {
						echo ' ';
						echo '<span class="sn-notes-meta-bullet" aria-hidden="true">&middot;</span> ';
						echo esc_html( sprintf( sn_theme_t( 'Last updated %s', 'Actualizado el %s' ), $latest_date ) );
					}
				?></span>
			<?php endif; ?>
		</div>

		<?php if ( $sn_searching ) : ?>
			<p class="sn-notes-search-summary"><?php echo esc_html( sprintf( sn_theme_t( _n( '%d note found', '%d notes found', (int) $query->found_posts, 'signal-and-noise' ), 1 === (int) $query->found_posts ? '%d nota encontrada' : '%d notas encontradas' ), (int) $query->found_posts ) ); ?></p>
		<?php elseif ( $sn_tag ) : ?>
			<p class="sn-notes-search-summary"><?php echo esc_html( sprintf( sn_theme_t( _n( '%d note tagged', '%d notes tagged', (int) $query->found_posts, 'signal-and-noise' ), 1 === (int) $query->found_posts ? '%d nota con esta etiqueta' : '%d notas con esta etiqueta' ), (int) $query->found_posts ) ); ?></p>
		<?php endif; ?>

		<?php if ( $query->have_posts() || $sn_pin_on_page1 ) : ?>
			<?php
			// v11.10.0: rows and the year spine render from inc/notes-index-row.php.
			// The pinned Start-here row and the chronological rows are the SAME
			// markup through one function — they had already drifted apart once.
			$sn_rows = array();
			if ( $sn_pin_on_page1 ) {
				$sn_pin_post = get_post( $sn_start_here_id );
				if ( $sn_pin_post ) {
					$sn_rows[] = array( 'post' => $sn_pin_post, 'pinned' => true );
				}
			}
			while ( $query->have_posts() ) {
				$query->the_post();
				$sn_rows[] = array( 'post' => get_post(), 'pinned' => false );
			}
			wp_reset_postdata();

			$sn_row_args = array( 'show_type' => $sn_searching && ! $sn_es, 'es' => $sn_es );
			// $sn_searching, NOT $sn_filtered: a tag archive is ordered by date, like
			// the index, so it keeps the year spine.
			if ( $sn_searching ) {
				// Search stays flat: a result set is ordered by relevance to the
				// query, and folding it by year would impose a spine on a list
				// whose structure is the QUERY, not the calendar.
				sn_notes_render_row_list( wp_list_pluck( $sn_rows, 'post' ), $sn_row_args );
			} else {
				// Browse mode. The pinned row sits ABOVE the spine — it is
				// deliberately out of date order, so filing it under a year would
				// contradict the reason it is pinned.
				$sn_pinned_rows = array();
				$sn_chrono      = array();
				foreach ( $sn_rows as $sn_r ) {
					if ( $sn_r['pinned'] ) {
						$sn_pinned_rows[] = $sn_r['post'];
					} else {
						$sn_chrono[] = $sn_r['post'];
					}
				}
				if ( $sn_pinned_rows ) {
					sn_notes_render_row_list( $sn_pinned_rows, array( 'pinned' => true ) );
				}
				sn_notes_render_year_spine( $sn_chrono, $sn_row_args );
			}
			?>
		<?php elseif ( $sn_searching && $sn_es ) : ?>
			<p class="sn-notes-empty">Ninguna nota coincide con &laquo;<?php echo esc_html( $sn_term ); ?>&raquo;. Se buscó en los títulos y en los resúmenes.</p>
		<?php elseif ( $sn_searching ) : ?>
			<p class="sn-notes-empty">Nothing matches &ldquo;<?php echo esc_html( $sn_term ); ?>&rdquo;. Notes, essays, and pages all searched.</p>
		<?php elseif ( $sn_tag ) : ?>
			<p class="sn-notes-empty"><?php echo esc_html( sn_theme_t( 'No notes tagged', 'Ninguna nota con la etiqueta' ) ); ?> <?php echo $sn_quoted( $sn_tag_html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>.</p>
		<?php else : ?>
			<p class="sn-notes-empty"><?php echo esc_html( sn_theme_t( 'No notes published yet. Check back soon.', 'Todavía no hay notas publicadas. Volvé pronto.' ) ); ?></p>
		<?php endif; ?>

		<?php if ( $query->max_num_pages > 1 ) : ?>
			<nav class="sn-notes-pagination" aria-label="Notes pages">
				<?php
				$sn_notes_links = paginate_links( array(
					'base'      => esc_url_raw( add_query_arg( 'paged', '%#%', sn_notes_pagination_base() ) ),
					'format'    => '',
					'current'   => sn_notes_current_page(),
					'total'     => (int) $query->max_num_pages,
					'add_args'  => sn_notes_pagination_add_args( $sn_term ),
					'type'      => 'array',
					'prev_text' => '&larr;',
					'next_text' => '&rarr;',
					'mid_size'  => 2,
					'end_size'  => 1,
				) );
				if ( is_array( $sn_notes_links ) ) {
					foreach ( $sn_notes_links as $sn_link ) {
						// paginate_links() returns pre-escaped, controlled
						// <a>/<span> markup (WP core helper). Echo as-is;
						// wrapping in esc_html would mangle the anchors.
						echo $sn_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- paginate_links() output is trusted WP-core-generated markup.
					}
				}
				?>
			</nav>
		<?php endif; ?>
	</section>

</main>

<?php
// Footer pre-rendered above. Echo the captured HTML.
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $sn_footer_html is trusted do_blocks() output captured above; must not be re-escaped.
echo $sn_footer_html;
?>

<?php wp_footer(); ?>
</body>
</html>
