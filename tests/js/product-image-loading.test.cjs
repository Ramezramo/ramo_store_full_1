const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const { runInNewContext } = require('node:vm');
const { test } = require('node:test');

function fixture({ supported = true, connected = true } = {}) {
  const view = {};
  const photos = [1, 2, 3].map(id => ({
    isConnected: connected,
    attributes: new Map([['data-photo-src', '/photo-' + id + '.jpg']]),
    getAttribute(name) { return this.attributes.get(name); },
    removeAttribute(name) { this.attributes.delete(name); },
    closest() { return view; },
  }));
  const scope = { querySelectorAll: () => photos.filter(p => p.attributes.has('data-photo-src')) };
  const observers = [];
  class Observer {
    constructor(callback, options) {
      this.callback = callback;
      this.options = options;
      this.targets = new Set();
      observers.push(this);
    }
    observe(photo) { this.targets.add(photo); }
    unobserve(photo) { this.targets.delete(photo); }
    enter(photo) { this.callback([{ target: photo, isIntersecting: true }]); }
  }
  const document = {
    readyState: 'complete',
    querySelectorAll: scope.querySelectorAll,
    documentElement: { classList: { contains: () => true } },
    addEventListener() {},
  };
  const window = {};
  const context = { window, document };
  if (supported) context.IntersectionObserver = Observer;
  runInNewContext(readFileSync(resolve(__dirname, '../../public/js/product-image-loading.js'), 'utf8'), context);
  return { window, scope, photos, observers, view };
}

test('offscreen photos stay deferred and load at the preloading boundary with the latest variation image', () => {
  const f = fixture();
  assert.equal(f.observers.length, 1);
  const observer = f.observers[0];
  assert.equal(observer.options.root, f.view);
  assert.equal(observer.options.rootMargin, '600px 0px');
  assert.ok(f.photos.every(p => p.src === undefined));
  f.photos[1].attributes.set('data-photo-src', '/new-color.jpg');
  observer.enter(f.photos[1]);
  assert.equal(f.photos[1].src, '/new-color.jpg');
  assert.equal(f.photos[1].loading, 'eager');
  assert.equal(f.photos[0].src, undefined);
  assert.equal(f.photos[2].src, undefined);
  assert.equal(observer.targets.has(f.photos[1]), false);
});

test('newly inserted batches are observed once and released when replaced', () => {
  const f = fixture({ connected: false });
  assert.equal(f.observers.length, 0);
  f.photos.forEach(p => { p.isConnected = true; });
  f.window.prepareProductImages(f.scope);
  f.window.prepareProductImages(f.scope);
  assert.equal(f.observers.length, 1);
  assert.equal(f.observers[0].targets.size, 3);
  f.window.releaseProductImages(f.scope);
  assert.equal(f.observers[0].targets.size, 0);
});

test('browsers without IntersectionObserver still display product photos', () => {
  const f = fixture({ supported: false });
  assert.ok(f.photos.every(p => p.src && p.loading === 'eager'));
});
