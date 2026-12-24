// 2026-10-31: the search palette and the shortcut sheet are native modal
// dialogs. showModal() makes the rest of the page inert, so VoiceOver's
// cursor cannot wander behind the overlay (aria-modal on a div does not stop
// it in Safari). The browser gives focus back, and a close it makes itself
// (Android back) must leave each script closed, like its own close. Drives the
// REAL files under a fake DOM whose dialog does what a browser's does.
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { page } = require('./lib/dialog-page.cjs');

for (const [file, cls, openKey, closeKey] of [['command-palette.js', 'sn-cmdk', '/', ['k', { ctrlKey: true }]], ['keyboard-nav.js', 'sn-kbdn', '?', ['?']]]) {
  test(`${file}: the overlay is a <dialog> opened with showModal()`, () => {
    const p = page(file);
    p.key(openKey);
    const d = p.find(cls);
    assert.ok(d, 'built on first open');
    assert.equal(d.tagName, 'DIALOG');
    assert.equal(d.open, true);
    assert.equal(d.modalCalls, 1, 'modal, so the page behind is inert');
    assert.equal(d.getAttribute('aria-modal'), null, 'no ARIA stand-in for what the element does');
    assert.equal(d.getAttribute('role'), null);
  });

  test(`${file}: its own close (Escape, its key, a click on the backdrop) closes the dialog and returns focus`, () => {
    const p = page(file);
    p.trigger.focus();
    for (const close of [
      () => assert.equal(p.key('Escape').prevented, true, 'the key does nothing else (on macOS one that is not taken can end full screen)'),
      () => p.key(...closeKey),
      () => p.find(cls).children[0].handlers.click[0](),
    ]) {
      p.key(openKey);
      assert.equal(p.find(cls).open, true);
      close();
      assert.equal(p.find(cls).open, false);
      assert.equal(p.document.activeElement, p.trigger);
    }
  });

  test(`${file}: a close the browser makes leaves it closed, focus returned, and it opens again`, () => {
    const p = page(file);
    p.trigger.focus();
    p.key(openKey);
    const d = p.find(cls);
    assert.equal(p.key('Tab').prevented, true, 'Tab stays on the one control');
    assert.equal(p.document.activeElement.tagName, 'INPUT');
    d.close();
    p.flush();
    assert.equal(p.document.activeElement, p.trigger, 'focus back on the opener');
    assert.equal(p.key('Tab').prevented, false, 'the trap let go');
    p.key(openKey);
    assert.equal(d.open, true, 'opens again: the script knew it was closed');
    assert.equal(d.modalCalls, 2);
  });
}

// Safari gives a clicked button no focus, so the script does: the dialog gives
// focus back to what had it when it opened.
test('the footer button that opened the palette gets focus back, also when a click gave it none', () => {
  const p = page('command-palette.js');
  assert.equal(p.document.activeElement, p.document.body, 'nothing focused');
  p.trigger.handlers.click[0]();
  assert.equal(p.find('sn-cmdk').open, true);
  assert.equal(p.trigger.focusOptions.preventScroll, true, 'the page does not move under the click');
  p.key('Escape');
  assert.equal(p.document.activeElement, p.trigger);
  p.trigger.handlers.click[0]();
  p.trigger.handlers.click[0]();
  assert.equal(p.find('sn-cmdk').open, false, 'a second click closes it');
});

// Both scripts in ONE document (review of #620).
const both = () => page('command-palette.js', 'keyboard-nav.js');

test('a real ? (Shift+/, keyCode 191) opens the shortcut sheet, not the palette', () => {
  const p = both();
  p.key('?', { keyCode: 191, shiftKey: true });
  assert.ok(p.find('sn-kbdn') && p.find('sn-kbdn').open, 'the sheet, which holds the WCAG 2.1.4 switch');
  assert.ok(!p.find('sn-cmdk') || !p.find('sn-cmdk').open, 'not the palette');
  const q = both();
  q.key('/', { keyCode: 191 });
  assert.ok(q.find('sn-cmdk').open, '/ still opens the palette');
});

test('the palette over the sheet: its keys are its own, and each Escape closes one', () => {
  const p = both();
  p.trigger.focus();
  p.key('?', { keyCode: 191, shiftKey: true });
  const sheet = p.find('sn-kbdn');
  const inSheet = p.document.activeElement;
  p.key('k', { ctrlKey: true });
  const palette = p.find('sn-cmdk');
  const input = p.document.activeElement;
  p.key('Tab');
  assert.equal(p.document.activeElement, input);
  assert.equal(p.key('?', { keyCode: 191, shiftKey: true }).prevented, false, 'a ? is typed in the field');
  assert.equal(sheet.open, true);
  p.key('Escape');
  assert.deepEqual([palette.open, sheet.open], [false, true], 'the palette first');
  assert.equal(p.document.activeElement, inSheet, 'focus back in the sheet');
  p.key('Escape');
  assert.deepEqual([palette.open, sheet.open], [false, false], 'then the sheet');
  assert.equal(p.document.activeElement, p.trigger);
});

test('a close event that arrives after a reopen does not close the new session', () => {
  const p = both();
  p.key('/', { keyCode: 191 });
  p.key('Escape', { keyCode: 27 });
  p.key('/', { keyCode: 191 });
  p.flush();
  assert.equal(p.find('sn-cmdk').open, true, 'still open');
  p.key('Escape', { keyCode: 27 });
  p.flush();
  assert.equal(p.find('sn-cmdk').open, false, 'and a real close still closes');
});

test('the sheet too: a late close event after a quick reopen leaves it open; its panel autofocuses', () => {
  const p = both();
  p.key('?', { keyCode: 191, shiftKey: true });
  const sheet = p.find('sn-kbdn');
  const panel = sheet.children.find((c) => c.className === 'sn-kbdn-panel');
  assert.ok('autofocus' in panel.attributes, 'showModal() focuses the panel first (Firefox would pass through the switch)');
  p.key('Escape', { keyCode: 27 });
  p.key('?', { keyCode: 191, shiftKey: true });
  p.flush();
  assert.equal(sheet.open, true, 'still open');
});
