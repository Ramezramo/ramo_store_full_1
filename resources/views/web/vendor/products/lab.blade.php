@extends('web.vendor.layout')
@section('title', 'Product Lab')
@section('page-title', 'Product Lab')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/vendor-product-lab.css') }}">
@endpush
@section('content')
<div id="lab" data-run="{{ route('vendor.lab.run') }}" data-source="{{ route('vendor.lab') }}/source">
  <div class="lab-intro">
    <div><span class="lab-safe"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2 4 5v6q0 7 8 11 8-4 8-11V5zM8 11l3 3 5-5"/></svg>Sandbox</span>
    <span>Real vendor functions run here. All product changes roll back.</span></div>
    <button id="suite">Run test suite</button>
  </div>
  <div class="lab-card lab-bar">
    <div class="lab-modes" role="group" aria-label="Operation">
      <button data-mode="create" aria-pressed="true">Add</button><button data-mode="update">Update</button>
      <button data-mode="section">Section</button><button data-mode="bulk">Bulk price</button>
    </div>
    <select id="source" aria-label="Starting product" hidden>
      <option value="">Sample product · 100 EGP</option>
      <option value="last" disabled>Last successful add</option>
      @foreach($products as $product)<option value="{{ $product->id }}">#{{ $product->id }} · {{ $product->name }}</option>@endforeach
    </select>
    <button id="run"><svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor"><path d="M3 2q0-1 1-.5L14 8 4 14.5q-1 .5-1-.5z"/></svg><span>Test add</span></button>
  </div>
  <div class="lab-columns">
    <section class="lab-card lab-editor">
      <div class="lab-head"><h2>Test inputs</h2><button id="reset">Reset</button></div>
      <div class="lab-pad">
        <div class="lab-line" id="presets"><label>Scenario<select id="scenario"></select></label><button id="shuffle">Randomize</button></div>
        <div id="section-fields" hidden><label>Section to update<select id="section">
          @foreach(['variations'=>'Variations','pricing'=>'Pricing & limits','basic'=>'Basic details','categories'=>'Categories','images'=>'Image links','tags'=>'Tags','related'=>'Related products','translations'=>'Translations','attributes'=>'Attributes','whatsapp'=>'WhatsApp','coupon'=>'Coupon','var_images'=>'Variation image links'] as $key=>$label)
          <option value="{{ $key }}">{{ $label }}</option>
          @endforeach
        </select></label></div>
        <div id="bulk-fields" class="lab-line" hidden>
          <label>Bulk action<select id="bulk-action"><option value="set_discount">Set discount</option><option value="remove_discount">Remove discount</option><option value="increase_price">Increase prices</option><option value="decrease_price">Decrease prices</option></select></label>
          <label>Value %<input id="bulk-value" value="20" inputmode="decimal"></label>
        </div>
        <div id="builder">
          <div class="lab-grid" id="basic">
            <label class="wide">Product name<input data-field="name"></label><label>SKU<input data-field="sku"></label>
            <label>Type<select data-field="product_type"><option value="physical">Physical</option><option value="digital">Digital</option></select></label>
            <label>Status<select data-field="status"><option value="draft">Draft</option><option value="publish">Publish</option></select></label>
            <label>Unit<input data-field="unit"></label>
            <label>Unit amount<input data-field="unit_amount" inputmode="decimal"></label>
            <label>Brand<select data-field="brand_id"><option value="">None</option>@foreach($brands as $brand)<option value="{{ $brand->id }}">{{ $brand->name }}</option>@endforeach</select></label>
          </div>
          <div class="lab-grid" id="pricing">
            <label>Discount %<input data-field="discount_percentage" inputmode="decimal"></label>
            <label>Min. quantity<input data-field="minimum_order_qty" inputmode="numeric"></label>
            <label>Max. per buyer<input data-field="max_orders_per_person" inputmode="numeric"></label>
          </div>
          <details id="extras"><summary>Categories, images &amp; more</summary>
            <div class="lab-grid">
              <label class="wide">Categories<select multiple data-field="categories" size="3">@foreach($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach</select></label>
              <label>Button mode<select data-field="button_mode"><option value="both">Both</option><option value="cart_only">Cart only</option><option value="details_only">Details only</option></select></label>
              <label class="full">Thumbnail URL<input data-field="thumbnail_url" placeholder="https://…"></label>
              <label class="full">Description<textarea rows="2" data-field="description"></textarea></label>
              <label class="wide">Tags<input data-field="tags_input" placeholder="cotton, summer"></label>
              <label>Related IDs<input data-field="related_ids" placeholder="12, 18"></label>
            </div>
          </details>
          <div id="variant-builder">
            <div class="lab-head lab-sub"><h3 id="count">Variations</h3><select id="kind" aria-label="Product structure"><option value="variable">Multiple options</option><option value="simple">Simple product</option></select></div>
            <div id="tools">
              <div class="lab-actions"><button id="add-group">+ Group</button><button id="generate">Generate grid</button><button id="fill">Set all values</button></div>
              <div id="generator" hidden>
                <div class="lab-grid"><label>Option name<input id="axis" value="Color"></label><label>Groups<input id="groups" value="3" inputmode="numeric"></label><label>Sizes per group<input id="sizes" value="4" inputmode="numeric"></label></div>
                <div class="lab-actions"><button id="make">Replace grid</button><small>Up to 50 × 50. Test the 500-row limit.</small></div>
              </div>
              <div id="filler" hidden><div class="lab-line"><label>Apply to every size<select id="fill-key"><option value="regular">Regular price</option><option value="sale">Sale price</option><option value="stock">Stock</option><option value="availability">Stock status</option><option value="status">Variation status</option></select></label><label>Value<input id="fill-value" value="100"></label><button id="apply">Apply</button></div></div>
            </div>
            <div id="rows"></div>
          </div>
        </div>
        <details id="raw"><summary>Request JSON</summary>
          <p>Inspect the vendor fields or edit them directly. Image links only. The starting product is selected above.</p>
          <textarea id="json" rows="14" spellcheck="false" aria-label="Request JSON" readonly></textarea>
          <div class="lab-actions"><button id="override">Edit JSON</button><button id="copy">Copy JSON</button></div>
        </details>
        <button id="run-again">Test add</button>
      </div>
    </section>
    <aside class="lab-results" aria-label="Test results">
      <div class="lab-card" id="response" tabindex="-1">
        <div class="lab-head"><h2>Backend response</h2><span id="status" role="status">Ready</span></div>
        <div id="output" class="lab-pad" aria-live="polite"></div>
      </div>
      <button id="back-inputs">↑ Back to inputs</button>
      <section class="lab-card"><div class="lab-head"><h2>Run history</h2><button id="clear">Clear</button></div>
        <div id="history"></div>
      </section>
    </aside>
  </div>
</div>
<script src="{{ asset('js/vendor-product-lab.js') }}?v=3" defer></script>
@endsection
