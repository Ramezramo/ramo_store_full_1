/* Fetch Shop photos just ahead of the shopper, including newly inserted cards. */
(() => {
  'use strict';
  const observers = new WeakMap();
  const viewportRoot = {};
  const observed = new WeakMap();

  function startPhoto(photo) {
    const source = photo.getAttribute('data-photo-src');
    if (!source) return;
    photo.removeAttribute('data-photo-src');
    // IntersectionObserver already supplies the preloading distance.
    photo.loading = 'eager';
    photo.src = source;
  }

  function observerFor(root) {
    const key = root || viewportRoot;
    if (!observers.has(key)) {
      observers.set(key, new IntersectionObserver(entries => {
        for (const entry of entries) {
          if (!entry.target.isConnected) {
            observers.get(key).unobserve(entry.target);
            observed.delete(entry.target);
          } else if (entry.isIntersecting) {
            observers.get(key).unobserve(entry.target);
            observed.delete(entry.target);
            startPhoto(entry.target);
          }
        }
      }, { root, rootMargin: '600px 0px', threshold: 0 }));
    }
    return observers.get(key);
  }

  function prepare(root = document) {
    const scope = root && typeof root.querySelectorAll === 'function' ? root : document;
    scope.querySelectorAll('img[data-photo-src]').forEach(photo => {
      if (!photo.isConnected) return;
      if (typeof IntersectionObserver !== 'function') {
        startPhoto(photo);
        return;
      }
      const view = photo.closest('[data-catalog-view]');
      const scrollRoot = view && document.documentElement.classList.contains('catalog-keep-alive') ? view : null;
      const observer = observerFor(scrollRoot);
      if (observed.get(photo) === observer) return;
      observed.get(photo)?.unobserve(photo);
      observed.set(photo, observer);
      observer.observe(photo);
    });
  }

  // Release replaced batches without retaining their images in an observer.
  window.releaseProductImages = root => {
    root.querySelectorAll('img[data-photo-src]').forEach(photo => {
      observed.get(photo)?.unobserve(photo);
      observed.delete(photo);
    });
  };
  window.prepareProductImages = prepare;
  document.addEventListener('catalog:shown', () => prepare());
  document.addEventListener('DOMContentLoaded', () => prepare());
  if (document.readyState !== 'loading') prepare();
})();
