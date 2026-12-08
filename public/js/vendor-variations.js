// Shared by Add Product, Edit Product and the Variations section.
// Inputs are the source of truth. Adding a size never rebuilds an existing row.
(() => {
  const root = document.querySelector('[data-variation-editor]');
  if (!root) return;
  const form = root.form;
  const get = (el, key) => el.querySelector('[data-' + key + ']');
  const all = (el, selector) => Array.from(el.querySelectorAll(selector));
  const clone = key => get(root, key + '-template').content.firstElementChild.cloneNode(true);
  const groups = get(root, 'groups');
  const option = get(root, 'option');
  const custom = get(root, 'custom').querySelector('input');
  const sized = get(root, 'sized');
  const enabled = form.elements.namedItem('has_variations');
  const simple = form.querySelector('#simple-panel,#simple-panel-show');
  const discount = () => Number(form.elements.namedItem('discount_percentage')?.value || 0);
  const initial = JSON.parse(document.getElementById('variation-initial-data').textContent);
  const field = (group, key) => group.querySelector('[data-field="' + key + '"]');
  const rows = group => Array.from(get(group, 'lines').children);
  const optionName = () => option.value === 'custom' ? custom.value.trim() : option.value;
  const choices = () => Array.from(groups.children);
  const lineFields = new WeakMap();
  let nextIndex = 0;
  const label = size => size === 'Default' ? 'No size' : size;
  const message = (box, text) => {
    box.hidden = !text;
    if (box.textContent !== text) box.textContent = text;
  };
  const known = new Set(['Color', 'Material', 'Storage', 'RAM']);
  const originalOption = data => data.type === 'attribute' ? String(data.attribute_name || '') : 'Color';
  const axes = new Set(initial.map(originalOption));
  const axis = initial.length ? originalOption(initial[0]) : 'Color';
  option.value = axes.size > 1 ? '' : known.has(axis) ? axis : 'custom';
  if (option.value === 'custom') custom.value = axis;
  sized.checked = !initial.length || initial.some(data => data.sizes?.some(size => size !== 'Default'));

  function sizeError(size) {
    if (!size || size === 'Default') return 'Enter a size or turn off “Also offer sizes”.';
    if (size.length > 25 || /[\[\]<>]/.test(size)) return 'Use up to 25 characters without brackets.';
    return '';
  }

  function setNames(group, line) {
    const {size, maps} = lineFields.get(line);
    const key = sized.checked ? size.value.trim() : 'Default';
    if (line.dataset.boundSize === key && line.dataset.sized === String(sized.checked)) return key;
    line.dataset.boundSize = key;
    line.dataset.sized = String(sized.checked);
    const base = 'colors[' + group.dataset.colorIdx + ']';
    size.name = base + '[sizes][]';
    size.closest('label').hidden = !sized.checked;
    get(line, 'remove-size').hidden = !sized.checked;
    get(line, 'remove-size').setAttribute('aria-label', 'Remove size ' + key);
    for (const [map, input] of Object.entries(maps)) {
      input.name = base + '[' + map + '][' + key + ']';
      input.dataset.size = key;
    }
    return key;
  }

  function addLine(group, size, data = {}) {
    const line = clone('line');
    const extra = clone('advanced');
    const input = get(line, 'size-field');
    input.value = size === 'Default' && sized.checked ? '' : size;
    const maps = {};
    for (const el of [...all(line, '[data-map]'), ...all(extra, '[data-map]')]) {
      const key = el.dataset.map;
      maps[key] = el;
      const value = data[key]?.[size];
      if (value != null && typeof value !== 'object') el.value = value;
      if (key === 'existing_variations') el.disabled = !el.value;
    }
    lineFields.set(line, {size:input, extra, maps});
    get(group, 'lines').append(line);
    get(group, 'extras').append(extra);
    setNames(group, line);
    get(line, 'remove-size').onclick = () => {
      if ((maps.existing_variations.value || maps.price_map.value || Number(maps.stock.value)) &&
        !confirm('Remove size ' + input.value + ' and its price and stock from this product?')) return;
      extra.remove();
      line.remove();
      get(group, 'undo').hidden = true;
      refresh();
    };
    maps.stock.dataset.last = maps.stock.value;
    return line;
  }

  function addSizes(group, text) {
    const values = text.split(/[,،;\n]+/).map(s => s.trim()).filter(Boolean);
    const existing = new Set(rows(group).map(line => lineFields.get(line).size.value.trim().toLowerCase()));
    const pending = [];
    for (const value of values) {
      const problem = sizeError(value);
      if (problem) return problem;
      if (!existing.has(value.toLowerCase())) pending.push(value);
      existing.add(value.toLowerCase());
    }
    const blanks = rows(group).map(line => lineFields.get(line).size).filter(input => !input.value.trim());
    const increase = Math.max(0, pending.length - blanks.length);
    if (rows(group).length + increase > 50 || root.querySelectorAll('.ve-line').length + increase > 500)
      return 'Use up to 50 sizes in one group and 500 variations per product.';
    for (const input of blanks) {
      if (pending.length) input.value = pending.shift();
    }
    pending.forEach(size => addLine(group, size));
    return '';
  }

  function commit(group) {
    const entry = get(group, 'entry');
    if (!sized.checked || !entry.value.trim()) return '';
    const problem = addSizes(group, entry.value);
    if (!problem) entry.value = '';
    message(get(group, 'message'), problem);
    refresh();
    return problem;
  }

  function setStockStatus(maps) {
    if (Number(maps.stock.dataset.last) === 0 && Number(maps.stock.value) > 0 &&
        maps.stock_status_map.value === 'outofstock') maps.stock_status_map.value = 'instock';
    maps.stock.dataset.last = maps.stock.value;
  }

  function copyValues(group, key) {
    const [first, ...rest] = rows(group).map(line => lineFields.get(line).maps);
    const source = first[key];
    if (!source.value || !source.checkValidity()) {
      source.focus();
      source.reportValidity();
      return;
    }
    const changed = rest.filter(maps => maps[key].value !== source.value);
    if (!changed.length) return;
    const previous = changed.map(maps => [maps, maps[key].value, maps.stock_status_map.value]);
    for (const maps of changed) {
      maps[key].value = source.value;
      if (key === 'stock') setStockStatus(maps);
    }
    const undo = get(group, 'undo');
    undo.hidden = false;
    undo.onclick = () => {
      for (const [maps, value, status] of previous) {
        maps[key].value = value;
        if (key === 'stock') {
          maps.stock.dataset.last = value;
          maps.stock_status_map.value = status;
        }
      }
      undo.hidden = true;
      refresh();
    };
    refresh();
  }

  function photos(group, data, idx) {
    const box = get(group, 'existing');
    const file = group.querySelector('[type=file]');
    const urls = group.querySelector('textarea');
    const count = () => {
      const n = box.children.length + file.files.length + urls.value.split(/\r?\n/).filter(v => v.trim()).length;
      get(group, 'photo-count').textContent = n ? n + ' selected' : 'Optional';
    };
    file.name = 'variation_images[' + idx + '][]';
    file.id = 'color-img-' + idx;
    file.parentElement.id = 'color-img-drop-' + idx;
    get(group, 'preview').id = 'color-img-previews-' + idx;
    file.onchange = () => {
      if (window.previewColorImages) window.previewColorImages(file, idx);
      count();
    };
    urls.name = 'variation_image_urls[' + idx + ']';
    urls.value = data.image_urls || '';
    urls.oninput = count;
    if (urls.value) get(group, 'images').open = true;
    for (const path of (Array.isArray(data.images) ? data.images : [])) {
      if (typeof path !== 'string') continue;
      const item = document.createElement('div');
      const img = new Image();
      img.alt = 'Existing photo';
      img.loading = 'lazy';
      img.src = /^https?:\/\//i.test(path) ? path : root.dataset.imageBase + path.replace(/^\/?storage\//, '').replace(/^\/+/, '');
      const keep = document.createElement('input');
      keep.type = 'hidden';
      keep.name = 'colors[' + idx + '][existing_images][]';
      keep.value = path;
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.textContent = '×';
      remove.setAttribute('aria-label', 'Remove photo');
      remove.onclick = () => { item.remove(); count(); };
      item.append(img, keep, remove);
      box.append(item);
    }
    count();
  }

  function addGroup(data = {}, focus = false) {
    const group = clone('group');
    const idx = nextIndex++;
    group.dataset.colorIdx = idx;
    for (const el of all(group, '[data-field]')) {
      const key = el.dataset.field;
      el.name = 'colors[' + idx + '][' + key + ']';
      if (data[key] != null && key !== 'retain_existing_images') el.value = data[key];
    }
    group.dataset.original = originalOption(data);
    group.dataset.initialValue = data.name || '';
    group.dataset.saved = String(Boolean(data.existing_variations));
    photos(group, data, idx);
    const sizes = Array.isArray(data.sizes) ? data.sizes.map(String) : [];
    if (!sized.checked && !sizes.length) sizes.push('Default');
    sizes.forEach(size => addLine(group, size, data));
    const entry = get(group, 'entry');
    entry.onkeydown = event => {
      if (event.isComposing || !['Enter', ',', '،'].includes(event.key)) return;
      event.preventDefault();
      commit(group);
    };
    get(group, 'commit').onclick = () => {
      if (!entry.value.trim()) { entry.focus(); return; }
      if (!commit(group)) rows(group).find(line => !lineFields.get(line).maps.price_map.value)
        ?.querySelector('[data-role=regular]').focus();
    };
    for (const button of all(group, '[data-preset]')) {
      button.onclick = () => {
        message(get(group, 'message'), addSizes(group, button.dataset.preset));
        refresh();
      };
    }
    for (const button of all(group, '[data-copy]')) button.onclick = () => copyValues(group, button.dataset.copy);
    get(group, 'remove-group').onclick = () => {
      if (rows(group).length && !confirm('Remove this group and all its sizes from the product?')) return;
      group.remove();
      refresh();
    };
    get(group, 'duplicate').onclick = () => {
      if (commit(group)) return;
      const copy = {sizes:[], price_map:{}, sale_price_map:{}, sale_price:field(group, 'sale_price').value};
      for (const line of rows(group)) {
        const {size, maps} = lineFields.get(line);
        const key = size.value.trim();
        if (sized.checked && sizeError(key)) { size.focus(); return; }
        copy.sizes.push(key);
        copy.price_map[key] = maps.price_map.value;
        copy.sale_price_map[key] = maps.sale_price_map.value;
      }
      const added = addGroup(copy, true);
      get(added, 'copy-note').hidden = false;
    };
    groups.append(group);
    if (focus) {
      refresh();
      field(group, 'name').focus();
    }
    return group;
  }

  function refresh(validate = false) {
    const issues = [];
    const name = optionName();
    const color = option.value === 'Color';
    const pct = discount();
    const seen = new Set();
    let total = 0, stock = 0, missing = 0;
    const prices = [];
    const list = choices();
    get(root, 'custom').hidden = option.value !== 'custom';
    let warning = '';
    if (!option.value) warning = 'This product mixes ' + [...axes].join(' and ') + '. Choose one option above, then check each value below. Your prices and stock will stay in place.';
    else if (option.value === 'custom' && (!name || /[:_]/.test(name) || /^(color|size|0)$/i.test(name)))
      warning = 'Enter a name such as Finish. Use the controls above for color or size.';
    if (warning) issues.push(warning);
    message(get(root, 'warning'), warning);
    const example = ({Color:'Navy', Material:'Cotton', Storage:'128 GB', RAM:'8 GB'})[name] || 'Matte';
    const hint = !option.value ? '' : sized.checked
      ? (name === 'Color' ? 'Navy in S, M and L makes 3 variations.' : 'Each size has its own price and stock. Turn sizes off if you only sell by ' + (name.toLowerCase() || 'option') + '.')
      : 'Enter a separate price and stock count for each ' + (name.toLowerCase() || 'option') + '.';
    message(get(root, 'example'), hint);
    const target = color ? 'color' : 'option';
    const count = root.querySelectorAll('.ve-line').length;
    get(root, 'add').textContent = '+ Add another ' + target;
    get(root, 'add').disabled = list.length >= 50 || (count >= 500);
    for (const [i, group] of list.entries()) {
      const value = field(group, 'name').value.trim();
      const title = value || (color ? 'Color ' : 'Option ') + (i + 1);
      const items = rows(group);
      const groupSale = Number(field(group, 'sale_price').value);
      const isColor = option.value ? color : group.dataset.original === 'Color';
      const groupName = option.value ? name : group.dataset.original;
      field(group, 'type').value = isColor ? 'color' : 'attribute';
      field(group, 'attribute_name').value = groupName;
      field(group, 'attribute_name').disabled = isColor;
      field(group, 'color_code').disabled = !isColor;
      get(group, 'swatch').hidden = !isColor;
      get(group, 'name-label').textContent = isColor ? 'Color name (optional)' : (groupName || 'Option') + ' value';
      field(group, 'name').placeholder = 'e.g. ' + example;
      const review = group.dataset.saved === 'true' && option.value && groupName !== group.dataset.original && value === group.dataset.initialValue;
      message(get(group, 'review-name'), review ? 'Previously listed under ' + group.dataset.original + '. Check this value before saving.' : '');
      field(group, 'name').required = !isColor;
      get(group, 'heading').textContent = (i + 1) + ' · ' + title;
      get(group, 'remove-group').hidden = list.length === 1;
      get(group, 'sizes').hidden = !sized.checked;
      if (items.length && get(group, 'message').textContent.startsWith('Choose at least')) message(get(group, 'message'), '');
      get(group, 'pricing').hidden = !items.length;
      get(group, 'fill').hidden = items.length < 2;
      const duplicate = get(group, 'duplicate');
      duplicate.hidden = !items.length;
      duplicate.disabled = list.length >= 50 || count + items.length > 500;
      duplicate.textContent = '+ Copy ' + (sized.checked ? 'sizes and prices' : 'price') + ' to another ' + target;
      get(group, 'sale-hint').textContent = pct > 0 ? 'The ' + pct + '% product discount overrides sale prices.' : 'A sale price for a size takes priority over the group sale price.';
      const errors = [];
      if (!isColor && !value) errors.push('Enter a value for ' + (groupName || 'this option') + '.');
      if (!items.length) errors.push('Choose at least one size or turn off “Also offer sizes”.');
      if (validate) message(get(group, 'message'), errors.join(' '));
      if (errors.length) issues.push(title + ' · ' + errors.join(' '));
      const selected = new Set();
      for (const line of items) {
        const {extra, maps, size} = lineFields.get(line);
        const key = setNames(group, line);
        selected.add(key);
        const identity = JSON.stringify([title.toLowerCase(), key.toLowerCase()]);
        const regular = Number(maps.price_map.value);
        const sale = Number(maps.sale_price_map.value);
        const quantity = Number(maps.stock.value);
        const price = vendorEffectivePrice(regular, sale, pct, groupSale);
        const problem = (sized.checked && sizeError(key)) ||
          (seen.has(identity) && 'This choice already exists. Change the name or size.') ||
          vendorPriceError(regular, sale, pct, groupSale) ||
          (!maps.stock.value && 'Enter stock, or use 0 if sold out.');
        seen.add(identity);
        get(extra, 'label').textContent = sized.checked ? 'Size ' + key : title;
        line.querySelector('.eff-price-cell').textContent = problem ? '—' : price.toFixed(2) + ' EGP';
        get(line, 'stock-note').textContent = maps.status_map.value === 'draft' ? 'Disabled'
          : maps.stock_status_map.value === 'onbackorder' ? 'On backorder'
          : !quantity || maps.stock_status_map.value === 'outofstock' ? 'Out of stock' : '';
        if (problem) {
          missing++;
          issues.push(title + (sized.checked ? ' · ' + label(key) : '') + ' · ' + problem);
          if (validate && (sale > regular || groupSale > regular)) get(group, 'extra').open = true;
        } else prices.push(price);
        message(get(line, 'problem'), problem && (validate || maps.price_map.value || size.value === '') ? problem : '');
        total++;
        stock += quantity;
      }
      for (const button of all(group, '[data-preset]'))
        button.setAttribute('aria-pressed', String(button.dataset.preset.split(', ').every(s => selected.has(s))));
    }
    if (!list.length) issues.push('Add at least one variation.');
    if (stock > 2147483647) issues.push('Total stock must be below 2,147,483,648.');
    get(root, 'total').textContent = total + (total === 1 ? ' variation' : ' variations') + ' · ' + stock + ' units';
    const min = Math.min(...prices), max = Math.max(...prices);
    get(root, 'summary').textContent = missing ? missing + (missing === 1 ? ' variation needs' : ' variations need') + ' attention.'
      : total ? 'Customer price · ' + min.toFixed(2) + (min === max ? '' : ' – ' + max.toFixed(2)) + ' EGP' : '';
    return issues;
  }

  function toggle(on) {
    simple.style.display = on ? 'none' : '';
    simple.querySelectorAll('input').forEach(input => { input.disabled = on; });
    root.parentElement.style.display = on ? '' : 'none';
    root.disabled = !on;
    if (on && !groups.children.length) addGroup();
    if (on) refresh();
  }

  function issues() {
    const pending = choices().map(commit).filter(Boolean);
    const errors = refresh(true);
    const limit = Number(root.dataset.fieldLimit);
    if (limit > 0 && [...new FormData(form).values()].filter(v => typeof v === 'string').length >= limit)
      errors.push('This form exceeds the server field limit. Reduce the number of variations before saving.');
    return [...new Set([...pending, ...errors])];
  }

  sized.onchange = () => {
    if (!sized.checked && choices().some(group => rows(group).length > 1 || get(group, 'entry').value.trim())) {
      sized.checked = true;
      message(get(root, 'warning'), 'Keep one size per group and clear any unadded sizes before turning sizes off. This keeps your prices and stock safe.');
      return;
    }
    for (const group of choices()) {
      if (!sized.checked && !rows(group).length) addLine(group, 'Default');
      for (const line of rows(group)) {
        const {size} = lineFields.get(line);
        if (sized.checked) size.value = size.dataset.previous || '';
        else {
          size.dataset.previous = size.value;
          size.value = 'Default';
        }
      }
    }
    refresh();
  };
  get(root, 'add').onclick = () => addGroup({}, true);
  root.addEventListener('input', event => {
    const el = event.target;
    if (el === sized || el.matches('[data-entry],textarea,[type=file],[type=color]')) return;
    if (el === option && !root.querySelector('.ve-line') && !root.querySelector('[data-entry]')?.value.trim() && option.value !== 'Color') {
      sized.checked = false;
      choices().forEach(group => addLine(group, 'Default'));
    }
    const group = el.closest('.color-row');
    if (group) {
      message(get(group, 'message'), '');
      get(group, 'undo').hidden = true;
      if (el.dataset.map === 'stock') setStockStatus(lineFields.get(el.closest('.ve-line')).maps);
    }
    refresh();
  });
  root.addEventListener('invalid', event => {
    const details = event.target.closest('details');
    if (details) details.open = true;
  }, true);
  window.variationEditor = {toggle, refresh, issues};
  initial.forEach(data => addGroup(data));
  toggle(enabled.checked);
})();
