/**
 * Signal & Noise — keyboard navigation for single notes (C5).
 *
 * j = next note, k = previous note (the neighbors the page's head names),
 * ? = a keyboard cheat-sheet overlay. All skipped while typing in a
 * form field (the same isFormField guard as the command palette, from
 * sn-keys.js). Pure progressive enhancement: the
 * prev/next links and the palette work with this script absent. On the first
 * or last note the head names no neighbor there, and j or k is a no-op.
 *
 * Buildless ES5 IIFE. The overlay's fade is gated in CSS under
 * prefers-reduced-motion: no-preference; it still appears instantly under
 * reduced motion. Labels are written with textContent only — never innerHTML.
 *
 * 2026.10 (WCAG 2.1.4 Character Key Shortcuts): j, k, ? and the palette's /
 * can be turned off with the checkbox in the cheat-sheet (or the row in the
 * palette, reachable on every page with Cmd/Ctrl-K or the Search button).
 * The choice is one localStorage key per browser, no cookie, no identifier;
 * on is the default. singleKeysOn()/setSingleKeys() and isFormField live in
 * sn-keys.js, which both this file and command-palette.js depend on.
 *
 * @since theme v10.7.0
 */
( function () {
	'use strict';

	// sn-keys.js is this script's dependency. A page the edge has not revalidated
	// since an install can pair its old HTML (no sn-keys.js) with this file under
	// the old ?ver URL: do nothing then, rather than throw half-built (2026-10-31).
	if ( ! window.snKeys ) {
		return;
	}

	var sheet, panel, toggle, lastFocus;
	var isOpen = false;

	// The form-field test and the single-key shortcut preference (WCAG 2.1.4)
	// live in sn-keys.js, shared with command-palette.js (2026-10-31): one
	// switch for both, read at keydown time, failing safe to on.
	var isFormField = window.snKeys.isFormField;
	var singleKeysOn = window.snKeys.singleKeysOn;
	var setSingleKeys = window.snKeys.setSingleKeys;

	// ── j / k navigation ─────────────────────────────────────────────────────

	// Core names both neighbors in the page's head (inc/keyboard-nav.php), so a
	// link in the note's text is never one of them.
	function go( rel ) {
		var link = document.head.querySelector( 'link[rel="' + rel + '"]' );
		if ( link ) {
			window.location.assign( link.href );
		}
	}

	// ── Cheat-sheet overlay ──────────────────────────────────────────────────

	var SHORTCUTS = [
		{ k: 'J', d: 'Next note' },
		{ k: 'K', d: 'Previous note' },
		{ k: '/', d: 'Search & jump' },
		{ k: '⌘K', d: 'Search & jump' },
		{ k: '?', d: 'Shortcuts (this)' },
		{ k: 'Esc', d: 'Close' }
	];

	function build() {
		if ( sheet ) { return; }

		// A native modal dialog (2026-10-31): the page behind is inert.
		sheet = document.createElement( 'dialog' );
		sheet.className = 'sn-kbdn';
		sheet.setAttribute( 'aria-label', 'Keyboard shortcuts' );
		// Queued, so it can arrive after a quick reopen: act only on a closed one.
		sheet.addEventListener( 'close', function () { if ( ! sheet.open ) { close(); } } );

		var backdrop = document.createElement( 'div' );
		backdrop.className = 'sn-kbdn-backdrop';
		backdrop.setAttribute( 'data-close', '' );
		sheet.appendChild( backdrop );

		panel = document.createElement( 'div' );
		panel.className = 'sn-kbdn-panel';
		panel.setAttribute( 'tabindex', '-1' );
		panel.setAttribute( 'autofocus', '' ); // showModal() focuses it first (Firefox would pass through the switch).

		var title = document.createElement( 'p' );
		title.className = 'sn-kbdn-title';
		title.textContent = 'Keyboard';
		panel.appendChild( title );

		var dl = document.createElement( 'dl' );
		dl.className = 'sn-kbdn-list';
		for ( var i = 0; i < SHORTCUTS.length; i++ ) {
			var dt = document.createElement( 'dt' );
			var key = document.createElement( 'kbd' );
			key.textContent = SHORTCUTS[ i ].k;
			dt.appendChild( key );
			var dd = document.createElement( 'dd' );
			dd.textContent = SHORTCUTS[ i ].d;
			dl.appendChild( dt );
			dl.appendChild( dd );
		}
		panel.appendChild( dl );

		// The off switch. A native checkbox in a label: Space toggles it, the
		// whole label row is the target, and the name is the visible text.
		var row = document.createElement( 'label' );
		row.className = 'sn-kbdn-toggle';
		toggle = document.createElement( 'input' );
		toggle.type = 'checkbox';
		toggle.checked = singleKeysOn();
		toggle.addEventListener( 'change', function () { setSingleKeys( toggle.checked ); } );
		row.appendChild( toggle );
		var rowText = document.createElement( 'span' );
		rowText.textContent = 'Single-key shortcuts (J, K, /, ?)';
		row.appendChild( rowText );
		panel.appendChild( row );

		sheet.appendChild( panel );
		document.body.appendChild( sheet );

		backdrop.addEventListener( 'click', close );
	}

	function open() {
		build();
		if ( isOpen ) { return; }
		lastFocus = document.activeElement;
		isOpen = true;
		toggle.checked = singleKeysOn();
		sheet.showModal();
		panel.focus();
	}

	// Also run by the dialog's close event (see build): a close the browser
	// makes itself (Escape's cancel, Android back) lands here too.
	function close() {
		if ( ! isOpen ) { return; }
		isOpen = false;
		if ( sheet.open ) { sheet.close(); }
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
	}

	// ── Global key handling ──────────────────────────────────────────────────

	function onKeydown( e ) {
		// Composition keys belong to the IME, including Enter and Escape.
		if ( e.isComposing || e.keyCode === 229 ) { return; }
		// Never hijack a browser/OS chord.
		if ( e.metaKey || e.ctrlKey || e.altKey ) { return; }

		// While the overlay is open it owns the keyboard: Escape (or ?) closes,
		// Tab is trapped on the switch (the one control). j/k do not fire.
		if ( isOpen ) {
			if ( e.key === 'Escape' || e.keyCode === 27 || e.key === '?' ) {
				e.preventDefault();
				close();
			} else if ( e.key === 'Tab' || e.keyCode === 9 ) {
				e.preventDefault();
				toggle.focus();
			}
			return;
		}

		// Closed: the reader turned single-key shortcuts off (WCAG 2.1.4).
		if ( ! singleKeysOn() ) { return; }
		// Closed: don't fire while typing.
		if ( isFormField( document.activeElement ) ) { return; }

		var k = e.key;
		if ( k === 'j' || e.keyCode === 74 ) {
			e.preventDefault();
			go( 'next' );
		} else if ( k === 'k' || e.keyCode === 75 ) {
			e.preventDefault();
			go( 'prev' );
		} else if ( k === '?' ) {
			e.preventDefault();
			open();
		}
	}

	document.addEventListener( 'keydown', onKeydown );
} )();
