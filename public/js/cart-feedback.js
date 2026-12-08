/* Shared feedback for cards, featured products, and product purchase controls. */
(() => {
  'use strict';
  for (const panel of document.querySelectorAll('.atc-drawer, .ck-order-actions, .shop-filter-panel')) {
    const glass = document.createElement('span');
    glass.className = 'nav-glass';
    glass.setAttribute('aria-hidden', 'true');
    panel.prepend(glass);
  }

  // Filtered shop pages also receive deferred images in paginated results.
  if (document.getElementById('infinite-product-grid') &&
      !document.querySelector('script[src*="/js/product-image-loading.js"]')) {
    const loader = document.createElement('script');
    loader.src = new URL('product-image-loading.js', document.currentScript.src).href;
    document.head.append(loader);
  }

  const pending = new WeakMap();

  function announce(message) {
    const status = document.getElementById('cart-request-status');
    if (status) status.textContent = message;
  }

  function begin(button, label) {
    if (!button) return true;
    if (pending.has(button)) return false;
    pending.set(button, {
      children: [...button.childNodes],
      disabled: button.disabled,
      busy: button.getAttribute('aria-busy'),
      label: button.getAttribute('aria-label'),
    });
    const content = document.createElement('span');
    content.className = 'cart-button-content';
    const spinner = document.createElement('span');
    spinner.className = 'cart-button-spinner';
    spinner.setAttribute('aria-hidden', 'true');
    const text = document.createElement('span');
    text.textContent = label;
    content.append(spinner, text);
    button.replaceChildren(content);
    button.classList.add('cart-button-pending');
    button.dataset.adding = 'true';
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    button.setAttribute('aria-label', [pending.get(button).label, label].filter(Boolean).join(' — '));
    announce(label);
    return true;
  }

  function end(button) {
    const previous = button && pending.get(button);
    if (!previous) return;
    button.replaceChildren(...previous.children);
    button.disabled = previous.disabled;
    button.classList.remove('cart-button-pending');
    delete button.dataset.adding;
    for (const [name, value] of [['aria-busy', previous.busy], ['aria-label', previous.label]]) {
      if (value === null) button.removeAttribute(name);
      else button.setAttribute(name, value);
    }
    pending.delete(button);
  }

  async function request(url, payload, csrfToken) {
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 30000);
    try {
      const response = await fetch(url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: JSON.stringify(payload),
        signal: controller.signal,
      });
      if (response.status === 401 || response.status === 419) {
        const error = new Error('Session expired');
        error.status = response.status;
        throw error;
      }
      return await response.json();
    } finally {
      clearTimeout(timeout);
    }
  }

  window.CartFeedback = { begin, end, announce, request };
})();

/* Checkout keeps a single form so details and payment state survive step changes. */
(() => {
  const form = document.getElementById('checkout-form');
  if (!form) return;

  const page = form.closest('.checkout-page');
  const layout = page.querySelector('.checkout-layout');
  const contact = form.querySelector('.ck-section');
  const shipping = form.querySelector('.checkout-shipping-section');
  const payment = form.querySelector('#checkout-payment');
  const actions = form.querySelector('.ck-order-actions');
  const summary = layout.querySelector('.ck-summary');
  const terms = actions?.nextElementSibling;
  const notes = form.querySelector('textarea[name="notes"]')?.closest('.ck-section');
  const paymentLink = form.querySelector('#checkout-action-payment');
  if (!contact || !shipping || !payment || !actions || !summary || !terms) return;

  const arabic = page.dir === 'rtl';
  const steps = [
    { title: arabic ? 'التوصيل' : 'Delivery', panels: [shipping, contact] },
    { title: arabic ? 'الدفع' : 'Payment', panels: [payment] },
    { title: arabic ? 'المراجعة' : 'Review', panels: [summary, notes, actions, terms].filter(Boolean) },
  ];
  const last = steps.length - 1;
  const progress = document.createElement('ol');
  progress.className = 'ck-progress';
  progress.setAttribute('role', 'list');
  progress.setAttribute('aria-label', arabic ? 'خطوات إتمام الطلب' : 'Checkout progress');
  const progressSteps = steps.map(({ title }) => {
    const item = document.createElement('li');
    item.tabIndex = -1;
    const marker = document.createElement('span');
    marker.className = 'ck-progress-marker';
    marker.setAttribute('aria-hidden', 'true');
    const label = document.createElement('span');
    label.textContent = title;
    item.append(marker, label);
    progress.append(item);
    return { item, marker };
  });
  const controls = document.createElement('div');
  controls.className = 'ck-step-controls';
  const back = document.createElement('button');
  back.type = 'button';
  back.className = 'btn ck-step-back';
  back.textContent = arabic ? 'رجوع' : 'Back';
  const next = document.createElement('button');
  next.type = 'button';
  next.className = 'btn btn-dark';
  next.textContent = arabic ? 'التالي' : 'Continue';
  controls.append(back, next);
  layout.before(progress);
  form.after(controls);
  form.insertBefore(shipping, contact);
  steps.flatMap(step => step.panels).forEach(panel => panel.classList.add('ck-step-panel'));

  const fieldValue = name => String(form.elements.namedItem(name)?.value || '').trim();
  function updateReview() {
    form.querySelector('[data-review-contact]').textContent = [fieldValue('first_name'), fieldValue('last_name')].filter(Boolean).join(' ');
    const governorate = form.elements.namedItem('state');
    form.querySelector('[data-review-address]').textContent = [
      fieldValue('address'), fieldValue('address_note'), fieldValue('city'),
      governorate?.selectedOptions[0]?.textContent.trim(),
    ].filter(Boolean).join('، ');
    form.querySelector('[data-review-phone]').textContent = fieldValue('phone');
    form.querySelector('[data-review-payment]').textContent = form.elements.namedItem('payment_method')?.selectedOptions[0]?.textContent.trim() || '';
  }

  const mapShell = form.querySelector('#checkout-map-shell');
  const mapToggle = form.querySelector('.ck-map-toggle');
  if (mapShell && mapToggle) {
    function setMapOpen(open) {
      mapShell.hidden = !open;
      if (!open) {
        const note = form.querySelector('#location-mode-note');
        if (note) note.textContent = arabic ? 'تم تحديد مكان التوصيل. راجع العنوان تحت.' : 'Location selected. Check your address below.';
      }
      mapToggle.setAttribute('aria-expanded', String(open));
      mapToggle.textContent = open
        ? (arabic ? 'إخفاء الخريطة' : 'Hide map')
        : (arabic ? 'تغيير المكان على الخريطة' : 'Change location on map');
      if (open) requestAnimationFrame(() => window.dispatchEvent(new Event('resize')));
    }
    const hasLocation = () => Boolean(fieldValue('latitude') && fieldValue('longitude'));
    mapToggle.hidden = !hasLocation();
    setMapOpen(!hasLocation());
    mapToggle.addEventListener('click', () => setMapOpen(mapShell.hidden));
    form.addEventListener('checkout:location-change', () => {
      if (!hasLocation()) return;
      mapToggle.hidden = false;
      setMapOpen(false);
    });
  }

  let current = 0;
  function showStep(index, focus = true) {
    current = index;
    if (index === last) updateReview();
    controls.classList.toggle('is-review', index === last);
    steps.forEach(({ panels }, step) => panels.forEach(panel => { panel.hidden = step !== index; }));
    layout.classList.toggle('ck-single-step', index !== last);
    progressSteps.forEach(({ item, marker }, step) => {
      item.dataset.state = step < index ? 'complete' : step === index ? 'current' : 'upcoming';
      if (step === index) item.setAttribute('aria-current', 'step');
      else item.removeAttribute('aria-current');
      marker.textContent = step < index ? '✓' : new Intl.NumberFormat(arabic ? 'ar-EG' : 'en').format(step + 1);
    });
    back.hidden = index === 0;
    next.hidden = index === last;
    if (focus) {
      progressSteps[index].item.focus({ preventScroll: true });
      page.scrollIntoView({ block: 'start' });
    }
    if (index === 0) requestAnimationFrame(() => window.dispatchEvent(new Event('resize')));
  }

  function advance() {
    const invalid = Array.from(form.elements).find(field =>
      field.willValidate && !field.validity.valid &&
      steps[current].panels.some(panel => panel.contains(field)) && field.getClientRects().length
    );
    if (invalid) {
      invalid.reportValidity();
      return;
    }
    showStep(current + 1);
  }

  form.querySelectorAll('[data-checkout-step]').forEach(button => {
    button.addEventListener('click', () => showStep(Number(button.dataset.checkoutStep)));
  });
  next.addEventListener('click', advance);
  back.addEventListener('click', () => showStep(current - 1));
  paymentLink?.addEventListener('click', event => {
    event.preventDefault();
    showStep(1);
    form.querySelector('#checkout-payment-method').focus();
  });
  form.addEventListener('keydown', event => {
    if (current < last && event.key === 'Enter' && event.target.matches('input:not([type="checkbox"]):not([type="radio"])')) {
      event.preventDefault();
      advance();
    }
  });
  form.addEventListener('submit', event => {
    if (current === last) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    advance();
  }, true);
  form.addEventListener('invalid', event => {
    if (current !== last) return;
    const index = steps.findIndex(({ panels }) => panels.some(panel => panel.contains(event.target)));
    if (index >= 0 && index < last) showStep(index);
  }, true);

  const errorStep = steps.findIndex(({ panels }) => panels.some(panel => panel.querySelector('.err')));
  showStep(Math.max(0, errorStep), false);
})();

document.addEventListener('DOMContentLoaded', () => {
  const filters = document.querySelector('#shop-filter-alert');
  if (!filters || !matchMedia('(max-width: 860px)').matches) return;
  const saved = typeof getWidgetState === 'function' ? getWidgetState() : {};
  for (const widget of filters.querySelectorAll('#widget-categories, #widget-brands')) {
    const active = widget.querySelector('.shop-category-check:checked, .cat-parent-btn.active');
    if (!active && saved?.[widget.id] === undefined) widget.classList.add('collapsed');
    const header = widget.querySelector('.widget-header');
    const body = widget.querySelector('.widget-body');
    body.id = widget.id + '-options';
    header.setAttribute('role', 'button');
    header.tabIndex = 0;
    header.setAttribute('aria-controls', body.id);
    const sync = () => header.setAttribute('aria-expanded', String(!widget.classList.contains('collapsed')));
    header.addEventListener('click', sync);
    header.addEventListener('keydown', event => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        header.click();
      }
    });
    queueMicrotask(sync);
  }
});

(() => {
  const select = document.querySelector('#shop-filter-alert #sort-form .sort-select');
  if (!select) return;
  const form = select.form;
  const header = form.closest('.widget').querySelector('.widget-header-left');
  header.id = 'shop-sort-label';
  const choices = document.createElement('div');
  choices.className = 'shop-sort-options';
  choices.setAttribute('role', 'radiogroup');
  choices.setAttribute('aria-labelledby', header.id);
  for (const option of select.options) {
    const label = document.createElement('label');
    const radio = document.createElement('input');
    radio.type = 'radio';
    radio.name = select.name;
    radio.value = option.value;
    radio.checked = option.selected;
    radio.addEventListener('change', () => form.requestSubmit());
    label.append(radio, document.createTextNode(option.text));
    choices.append(label);
  }
  select.replaceWith(choices);
})();
