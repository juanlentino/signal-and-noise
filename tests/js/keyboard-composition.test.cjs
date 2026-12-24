const { test } = require('node:test');
const assert = require('node:assert/strict');
const { page } = require('./lib/dialog-page.cjs');

for (const flags of [{ isComposing: true }, { keyCode: 229 }]) {
  test(`composition cannot open shortcuts or navigate: ${JSON.stringify(flags)}`, () => {
    for (const file of ['command-palette.js', 'keyboard-nav.js']) {
      const f = page(file);
      const initial = f.nodes.length;
      for (const k of ['/', '?', 'j', 'k']) assert.equal(f.key(k, flags).prevented, false);
      assert.equal(f.nodes.length, initial);
      assert.deepEqual(f.navigations, []);
    }
  });
  test(`composition cannot select or close a search result: ${JSON.stringify(flags)}`, () => {
    const f = page('command-palette.js');
    f.trigger.handlers.click[0]();
    const dialog = f.nodes.find(n => n.id === 'sn-cmdk');
    for (const k of ['Enter', 'Escape', 'ArrowDown', 'ArrowUp', 'Tab']) {
      assert.equal(f.key(k, flags).prevented, false);
      assert.equal(dialog.open, true);
    }
    assert.deepEqual(f.navigations, []);
    f.key('Escape');
    assert.equal(dialog.open, false, 'ordinary Escape still closes');
  });
}
