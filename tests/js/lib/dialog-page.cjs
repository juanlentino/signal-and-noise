// One page for the scripts that open a modal <dialog> (command-palette.js and
// keyboard-nav.js), under a fake DOM. The dialog does what a browser does, so a
// test sees what the scripts leave to it: showModal() remembers focus, goes on
// top and makes everything outside it inert; close() gives focus back and QUEUES
// its close event (the HTML "close the dialog" steps fire it in a later task);
// Escape closes the top dialog, unless a script prevents the key or the key
// belongs to a text composition.
'use strict';
const { readFileSync } = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const read = (file) => readFileSync(path.join(__dirname, '../../../assets/js', file), 'utf8');

function page(...files) {
  const nodes = [], handlers = [], navigations = [], queue = [], top = [];
  const inert = (n) => top.length > 0 && !top.at(-1).contains(n);
  function node(tagName) {
    const el = { tagName: tagName.toUpperCase(), children: [], attributes: {}, handlers: {}, open: false, modalCalls: 0,
      classList: { add() {}, remove() {} },
      appendChild(child) { this.children.push(child); child.parentNode = this; },
      contains(n) { while (n && n !== this) n = n.parentNode; return !!n; },
      setAttribute(k, v) { this.attributes[k] = v; },
      getAttribute(k) { return this.attributes[k] || null; },
      removeAttribute(k) { delete this.attributes[k]; },
      addEventListener(type, fn) { (this.handlers[type] ||= []).push(fn); },
      focus(options) { if (!inert(this)) { document.activeElement = this; this.focusOptions = options; } }, scrollIntoView() {},
      showModal() { this.opener = document.activeElement; this.open = true; this.modalCalls++; top.push(this); },
      close() {
        if (!this.open) return;
        this.open = false;
        top.splice(top.indexOf(this), 1);
        this.opener.focus();
        queue.push(() => { for (const fn of this.handlers.close || []) fn({ type: 'close' }); });
      },
    };
    nodes.push(el);
    return el;
  }
  const trigger = node('button');
  const document = { readyState: 'complete', body: node('body'), createElement: node,
    head: { querySelector() { return { href: '/next' }; } },
    querySelector(sel) { return sel === '.sn-cmdk-trigger' ? trigger : null; },
    addEventListener(type, fn) { if (type === 'keydown') handlers.push(fn); },
    removeEventListener(type, fn) { const i = handlers.indexOf(fn); if (i >= 0) handlers.splice(i, 1); },
  };
  document.activeElement = document.body;
  // sn-keys.js (shared helper, 2026-10-31) first, as the scripts declare.
  const ctx = { document, window: { location: { assign(url) { navigations.push(url); } } } };
  for (const file of ['sn-keys.js', ...files]) vm.runInNewContext(read(file), ctx);

  // A key goes to the focused element, then to the document, then to the browser.
  function key(name, extra = {}) {
    const e = { key: name, keyCode: 0, target: document.activeElement, prevented: false, preventDefault() { this.prevented = true; }, ...extra };
    for (const fn of [...(e.target.handlers.keydown || []), ...handlers]) fn(e);
    if (name === 'Escape' && !e.prevented && !e.isComposing && e.keyCode !== 229 && top.length) top.at(-1).close();
    return e;
  }
  return { nodes, trigger, document, navigations, key,
    find: (cls) => nodes.find((n) => n.className === cls),
    flush: () => { while (queue.length) queue.shift()(); } };
}

module.exports = { page };
