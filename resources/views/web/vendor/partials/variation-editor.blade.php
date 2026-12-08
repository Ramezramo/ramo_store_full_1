@include('web.vendor.partials.variation-data')
<fieldset class="ve" data-variation-editor data-image-base="{{ \App\Constants\AppConstants::imageBase() }}" data-field-limit="{{ ini_get('max_input_vars') }}">
  <legend class="ve-title">What can customers choose?</legend>
  <details class="ve-help">
    <summary>How to set up variations</summary>
    <ol>
      <li><strong>Choose one option.</strong> For a shirt, choose Color and pick the swatch buyers will see. For a phone, choose Storage and enter a value like 128 GB.</li>
      <li><strong>Add sizes if needed.</strong> Select a preset or enter several sizes separated by commas. Turn sizes off if each option has just one price and stock count.</li>
      <li><strong>Set a price and stock for each version.</strong> Stock is the number of units you have for that version. Zero means sold out unless you allow backorders.</li>
      <li><strong>Repeat or copy.</strong> Copy sizes and prices for another color, then choose its swatch and enter its stock. Check what the customer pays before saving.</li>
    </ol>
  </details>
  <div class="ve-setup">
    <label>Option
      <select data-option>
        <option value="" disabled>Choose one option</option>
        <option>Color</option><option>Material</option><option>Storage</option><option>RAM</option>
        <option value="custom">Other…</option>
      </select>
    </label>
    <label hidden data-custom>Option name<input type="text" maxlength="50" placeholder="e.g. Finish"></label>
    <label class="ve-check"><input type="checkbox" data-sized checked> Also offer sizes</label>
  </div>
  <p class="ve-note" data-example></p>
  <p class="ve-error" role="alert" data-warning hidden></p>
  <div id="{{ $inline ? 'color-rows-show' : 'color-rows' }}" data-groups></div>
  <div class="ve-actions">
    <button type="button" data-add class="ve-primary">+ Add another color</button>
    <span data-total role="status"></span>
  </div>
  <p class="ve-note" data-summary></p>

  <template data-group-template>
    <section class="color-row">
      <div class="ve-head">
        <strong data-heading></strong>
        <button type="button" data-remove-group hidden>Remove</button>
      </div>
      <input type="hidden" data-field="type">
      <input type="hidden" data-field="attribute_name">
      <div class="ve-identity">
        <label data-swatch>Swatch<input type="color" data-field="color_code" aria-label="Pick a color" value="#999999"></label>
        <label><span data-name-label>Color name</span><input type="text" data-field="name" maxlength="100"></label>
      </div>
      <p class="ve-note" data-review-name hidden></p>
      <div data-sizes>
        <div class="ve-caption">Choose sizes</div>
        <div class="ve-presets">
          @foreach(['S, M, L', 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'] as $label)
            <button type="button" data-preset="{{ $label }}">{{ $label }}</button>
          @endforeach
        </div>
        <div class="ve-entry">
          <input type="text" data-entry placeholder="Other sizes, e.g. 39, 40, 41" aria-label="Enter one or more sizes">
          <button type="button" data-commit>Add sizes</button>
        </div>
      </div>
      <p data-message hidden class="ve-error" role="alert"></p>
      <div data-pricing hidden>
        <div class="ve-caption">Price &amp; stock</div>
        <div data-fill hidden>
          <p class="ve-note">Use the first size’s price or stock for every size in this group.</p>
          <div class="ve-actions">
            <button type="button" data-copy="price_map">Copy price</button>
            <button type="button" data-copy="stock">Copy stock</button>
            <button type="button" data-undo hidden>Undo copy</button>
          </div>
        </div>
        <div data-lines></div>
      </div>
      <details class="ve-more" data-extra>
        <summary>More options <span>Sale prices, model numbers &amp; availability</span></summary>
        <label>Sale price for this group (EGP)<input data-field="sale_price" type="number" min="0" max="99999999.99" step="0.01" placeholder="Optional"></label>
        <p class="ve-note" data-sale-hint></p>
        <div data-extras></div>
      </details>
      <details class="ve-more" data-images>
        <summary>Photos <span data-photo-count>Optional</span></summary>
        <p class="ve-note">New photos apply to all sizes in this group.</p>
        <div class="ve-thumbs" data-existing></div>
        <input type="hidden" data-field="retain_existing_images" value="1">
        <label class="ve-file">Add photos<input type="file" accept="image/jpeg,image/png,image/webp" multiple></label>
        <div class="img-preview-row" data-preview></div>
        <label>Image links<textarea rows="2" maxlength="65535" placeholder="One public HTTPS link per line"></textarea></label>
      </details>
      <p class="ve-note" data-copy-note hidden>Stock starts at zero for the new group. Add its own photos and model numbers if needed.</p>
      <button type="button" data-duplicate>+ Copy sizes and prices to another color</button>
    </section>
  </template>

  <template data-line-template>
    <div class="ve-line">
      <label class="ve-size">Size<input class="size-tag" data-size-field maxlength="25" type="text" placeholder="Size"></label>
      <label>Price (EGP)<input data-map="price_map" data-role="regular" type="number" inputmode="decimal" min="0.01" max="99999999.99" step="0.01" placeholder="0.00" required></label>
      <label>Stock<input data-map="stock" type="number" inputmode="numeric" min="0" max="2147483647" value="0" required></label>
      <div class="ve-final"><span>Customer pays</span><strong class="eff-price-cell"></strong><small data-stock-note></small></div>
      <button type="button" data-remove-size aria-label="Remove size">×</button>
      <p class="ve-error" data-problem hidden></p>
    </div>
  </template>
  <template data-advanced-template>
    <div class="ve-advanced">
      <strong data-label></strong>
      <label>Sale price (EGP)<input data-map="sale_price_map" data-role="sale" type="number" min="0" max="99999999.99" step="0.01" placeholder="Optional"></label>
      <label>Model number<input data-map="model_number_map" type="text" maxlength="120" placeholder="Optional"></label>
      <label>Stock status<select data-map="stock_status_map"><option value="instock">In stock</option><option value="outofstock">Out of stock</option><option value="onbackorder">On backorder</option></select></label>
      <label>Availability<select data-map="status_map"><option value="publish">Active</option><option value="draft">Disabled</option></select></label>
      <input type="hidden" data-map="existing_variations" disabled>
    </div>
  </template>
</fieldset>
