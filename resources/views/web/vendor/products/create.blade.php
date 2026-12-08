@extends('web.vendor.layout')
@section('title', isset($product) ? 'Edit Product' : 'Add Product')
@section('page-title', isset($product) ? 'Edit Product' : 'Add Product')

@push('styles')
@include('web.vendor.partials.product-pricing')
@unless(isset($product))
<link rel="stylesheet" href="{{ asset('css/vendor-product-wizard.css') }}?v={{ filemtime(public_path('css/vendor-product-wizard.css')) }}">
@endunless
<style>
/* ── Layout ──────────────────────────────────────────── */
.section-card{background:#fff;border:1px solid var(--light);border-radius:12px;padding:24px;margin-bottom:20px}
.section-card h2{font-size:13px;font-weight:700;color:var(--dark);margin-bottom:18px;padding-bottom:12px;border-bottom:1px solid var(--light);display:flex;align-items:center;gap:8px}
.vs-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 20px}
.vs-form-grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:0 20px}
.col-span-2{grid-column:span 2}

/* ── Images ──────────────────────────────────────────── */
.img-drop{border:2px dashed var(--light);border-radius:10px;background:#fafaf8;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:8px;padding:20px;cursor:pointer;transition:.15s;min-height:120px;text-align:center}
.img-drop:hover{border-color:var(--orange);background:#fff8f5}
.img-drop.has-file{border-style:solid;border-color:var(--orange);background:#fff8f5}
.img-drop svg{opacity:.4}
.img-drop span{font-size:12px;color:var(--mid)}
.img-preview-row{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}
.img-preview-item{position:relative;width:80px;height:80px;border-radius:8px;overflow:hidden;border:1px solid var(--light);background:#f3f4f6}
.img-preview-item img{width:100%;height:100%;object-fit:cover}
.img-size-badge{position:absolute;bottom:0;left:0;right:0;background:rgba(0,0,0,.55);color:#fff;font-size:9px;font-weight:700;text-align:center;padding:2px 3px;line-height:1.3;backdrop-filter:blur(2px)}
.thumb-info{display:flex;align-items:center;gap:10px;margin-top:8px;padding:8px 12px;background:#f9fafb;border:1px solid var(--light);border-radius:8px}
.thumb-info img{width:52px;height:52px;object-fit:cover;border-radius:6px;border:1px solid var(--light);flex-shrink:0}
.thumb-info-text{font-size:11px;color:var(--mid);line-height:1.6}
.thumb-info-text strong{color:var(--dark);font-size:12px}

/* ── Related products ────────────────────────────────── */
.rp-search-wrap{position:relative}
.rp-dropdown{position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid var(--light);border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,.08);z-index:50;max-height:200px;overflow-y:auto;display:none}
.rp-dropdown.open{display:block}
.rp-option{padding:8px 12px;font-size:13px;cursor:pointer;display:flex;align-items:center;gap:8px}
.rp-option:hover{background:#f5f5f2}
.rp-tags{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.rp-tag{display:inline-flex;align-items:center;gap:6px;background:#f3f4f6;border-radius:20px;padding:4px 10px;font-size:12px;font-weight:600}
.rp-tag button{background:none;border:none;cursor:pointer;color:var(--mid);font-size:14px;line-height:1;padding:0}
.rp-tag button:hover{color:var(--red)}
textarea.vs-input{resize:vertical;min-height:100px}
.product-editor-form{padding-bottom:92px}
.product-save-dock{position:fixed;inset-inline-start:254px;inset-inline-end:24px;bottom:calc(12px + env(safe-area-inset-bottom));z-index:60;display:flex;justify-content:flex-end;gap:12px;padding:12px 14px;background:rgba(255,255,255,.96);border:1px solid var(--light);border-radius:12px;box-shadow:0 8px 28px rgba(17,24,39,.16);backdrop-filter:blur(10px)}
@media(max-width:768px){.product-save-dock{inset-inline-start:12px;inset-inline-end:12px;bottom:calc(8px + env(safe-area-inset-bottom));display:grid;grid-template-columns:1fr 1fr;padding:10px}.product-save-dock .vs-btn{width:100%;padding-inline:10px}.product-save-dock #product-submit-btn{grid-column:1/-1}}

/* ── Variation builder (Color+Size) ─────────────────── */
.var-toggle-row{display:flex;align-items:center;gap:10px;padding:12px 16px;background:#f9fafb;border:1px solid var(--light);border-radius:8px;margin-bottom:18px;cursor:pointer}
.var-toggle-row input[type=checkbox]{accent-color:var(--orange);width:16px;height:16px;cursor:pointer;flex-shrink:0}
.var-toggle-row .vt-label{font-size:13px;font-weight:600;color:var(--dark)}
.var-toggle-row .vt-sub{font-size:12px;color:var(--mid)}

.add-color-btn{display:inline-flex;align-items:center;gap:6px;background:none;border:1px dashed var(--orange);border-radius:8px;color:var(--orange);font-size:13px;font-weight:600;padding:8px 16px;cursor:pointer;transition:.12s;margin-top:4px}
.add-color-btn:hover{background:#fff8f5}

/* ── Translations ────────────────────────────────────── */
.lang-tab-bar{display:flex;gap:4px;flex-wrap:wrap;margin-bottom:12px}
.lang-tab{padding:5px 14px;border:1px solid var(--light);border-radius:20px;font-size:12px;font-weight:600;cursor:pointer;background:#fff;transition:.12s;display:flex;align-items:center;gap:5px}
.lang-tab.active{border-color:var(--orange);color:var(--orange);background:#fff8f5}
.lang-tab .lt-remove{background:none;border:none;cursor:pointer;color:var(--mid);font-size:13px;padding:0;line-height:1;margin-left:2px}
.lang-tab .lt-remove:hover{color:var(--red)}
.lang-add-wrap{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:14px}
.translation-panel{display:none}
.translation-panel.active{display:block}

/* ── Attributes ──────────────────────────────────────── */
.attr-row{display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border:1px solid var(--light);border-radius:8px;margin-bottom:8px;background:#fafaf8}
.attr-row-del{background:none;border:1px solid #fee2e2;border-radius:6px;color:#dc2626;font-size:12px;padding:3px 8px;cursor:pointer;white-space:nowrap;flex-shrink:0}
.attr-row-del:hover{background:#fee2e2}

/* ── Tags ────────────────────────────────────────────── */
.tag-pill{display:inline-flex;align-items:center;gap:4px;background:#f3f4f6;border:1px solid var(--light);border-radius:16px;padding:3px 10px;font-size:12px;font-weight:600;margin:3px}
.tag-pill-remove{background:none;border:none;cursor:pointer;color:var(--mid);font-size:13px;padding:0;line-height:1}
.tag-pill-remove:hover{color:var(--red)}

/* ── Toggle switch ───────────────────────────────────── */
.toggle-switch{display:flex;align-items:center;gap:8px;cursor:pointer}
.toggle-switch input{display:none}
.toggle-knob{width:38px;height:22px;background:#d1d5db;border-radius:11px;position:relative;transition:.2s}
.toggle-knob::after{content:'';position:absolute;top:3px;left:3px;width:16px;height:16px;border-radius:50%;background:#fff;transition:.2s;box-shadow:0 1px 3px rgba(0,0,0,.2)}
.toggle-switch input:checked + .toggle-knob{background:var(--orange)}
.toggle-switch input:checked + .toggle-knob::after{left:19px}
.toggle-label{font-size:13px;font-weight:600;color:var(--dark)}
.toggle-sub{font-size:12px;color:var(--mid)}

.var-section-sep{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--mid);margin:16px 0 8px}

/* ── Section error state ─────────────────────────────────── */
.section-has-error{border-left:3px solid var(--red)!important}
.section-err-badge{
  display:inline-flex;align-items:center;justify-content:center;
  width:18px;height:18px;border-radius:50%;
  background:var(--red);color:#fff;font-size:11px;font-weight:700;
  margin-left:8px;vertical-align:middle;flex-shrink:0
}
/* ── Color-row variation error ───────────────────────────── */
.color-row.has-error{border-color:var(--red)!important;background:#fff8f8}
.color-row.has-error .color-row-header{border-color:var(--red)}
@media(max-width:600px){
  .is-guided .product-save-dock:has([data-wizard-preview]:not([hidden])){display:grid;grid-template-columns:minmax(0,.7fr) minmax(0,1.5fr);gap:7px}
  .is-guided .product-save-dock:has([data-wizard-preview]:not([hidden])) .vs-btn{min-width:0;width:100%;padding-inline:8px;white-space:normal}
  .is-guided .product-save-dock:has([data-wizard-preview]:not([hidden])) #product-submit-btn{grid-column:1/-1}
}
</style>
@if(isset($product))
<link rel="stylesheet" href="{{ asset('css/vendor-product-mobile.css') }}?v={{ filemtime(public_path('css/vendor-product-mobile.css')) }}">
@endif
<link rel="stylesheet" href="{{ asset('css/vendor-variations.css') }}?v=1">
<script src="{{ asset('js/vendor-variations.js') }}?v=1" defer></script>
@endpush

@section('content')

@php
  $isEdit        = isset($product);
  $formAction    = $isEdit ? route('vendor.products.update', $product->id) : route('vendor.products.store');
  $images        = $images ?? [];
  $selectedCats  = $selectedCats ?? [];
  $relatedIds    = $relatedIds ?? [];
  $relatedProds  = $relatedProds ?? collect();
  $variation     = $variation ?? null;
  $dbVariations  = $dbVariations ?? collect();
  $hasVariations = session()->hasOldInput() ? (bool) old('has_variations', false) : ($hasVariations ?? false);
  $mediaUrl      = fn ($path) => \App\Constants\AppConstants::imageUrl($path) ?? asset('images/product-placeholder.svg');
  $translations  = $translations ?? [];
  $tags          = $tags ?? [];
  $attributes    = $attributes ?? [];
  $whatsappData  = $whatsappData ?? [];
  $unitType      = $unitType ?? 'piece';
  $unitAmount    = $unitAmount ?? 1;
  $restoringWizard = !$isEdit && session()->hasOldInput();
  if ($restoringWizard) {
    $hasVariations = (bool) old('has_variations', false);
    $translations = array_filter((array) old('translations', []), fn ($entry) =>
      is_array($entry) && in_array($entry['locale'] ?? null, ['ar', 'fr', 'de', 'es', 'it'], true));
    $attributes = array_values(array_filter((array) old('prod_attributes', []), 'is_array'));
    $tags = array_filter(array_map('trim', explode(',', (string) old('tags_input', ''))));
  }
@endphp

<div @if($isEdit) class="product-edit-heading" @else style="display:flex;align-items:center;gap:12px;margin-bottom:20px;flex-wrap:wrap" @endif>
  <a href="{{ route('vendor.products') }}" class="product-back-link" style="color:var(--mid);font-size:13px">← Back to Products</a>
  @if($isEdit)
  <h1 class="product-edit-title">{{ $product->name }}</h1>
  <a href="{{ route('vendor.products.preview', $product->id) }}" target="_blank" rel="noopener noreferrer"
     onclick="event.preventDefault(); window.open(this.href, '_blank', 'noopener,noreferrer');"
     aria-label="View {{ $product->name }} in the storefront preview"
     class="product-website-link"
     style="margin-inline-start:auto;display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:9px 14px;border:1px solid var(--light);border-radius:8px;background:#fff;color:var(--dark);font-size:13px;font-weight:700;white-space:nowrap">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3h7v7"/><path d="M10 14 21 3"/><path d="M21 14v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h6"/></svg>
    Preview saved product
  </a>
  @endif
  @if(!empty($isDebug) && !$isEdit)
  <button type="button" onclick="fillFakeData()"
    style="margin-left:auto;display:inline-flex;align-items:center;gap:6px;padding:7px 14px;background:#f3f4f6;border:1.5px dashed #9ca3af;border-radius:8px;font-size:12px;font-weight:700;color:#6b7280;cursor:pointer;transition:.15s"
    onmouseover="this.style.borderColor='#e85d26';this.style.color='#e85d26'"
    onmouseout="this.style.borderColor='#9ca3af';this.style.color='#6b7280'"
    title="Debug mode only — fills the form with random test data">
    🧪 Fill with Test Data
  </button>
  @endif
</div>

@if($isEdit)
  @php $optionFailures = app(\App\Services\Catalog\ProductPublicationValidator::class)->variationFailures($dbVariations); @endphp
  @if($optionFailures && !$errors->any())
    <div class="vs-alert vs-alert-error" id="error-summary" role="alert">
      <div><strong>Correct the product options before saving.</strong>
        <ul>@foreach($optionFailures as $failure)<li>{{ $failure }}</li>@endforeach</ul>
        <a href="#section-pricing">Review variations</a>
      </div>
    </div>
  @endif
@endif

@if($errors->any())
@php
  // Map raw Laravel field keys → readable labels
  $fieldLabels = [
    'name'                  => 'Product name (English)',
    'status'                => 'Status',
    'regular_price'         => 'Regular price',
    'sale_price'            => 'Sale price',
    'stock_quantity'        => 'Stock quantity',
    'discount_percentage'   => 'Discount percentage',
    'minimum_order_qty'     => 'Minimum order quantity',
    'max_orders_per_person' => 'Max orders per person',
    'unit'                  => 'Unit type',
    'unit_amount'           => 'Unit amount',
    'sku'                   => 'SKU',
    'brand_id'              => 'Brand',
    'product_type'          => 'Product type',
    'short_description'     => 'Short description',
    'thumbnail'             => 'Main thumbnail image',
    'whatsapp_number'       => 'WhatsApp number',
    'tags_input'            => 'Tags',
    'related_ids'           => 'Related products',
  ];
  $friendlyErrors = [];
  foreach ($errors->messages() as $field => $msgs) {
    // colors.N.name → "Color #N+1 — name is required"
    if (preg_match('/^colors\.(\d+)\.(\w+)/', $field, $m)) {
      $n = (int)$m[1] + 1;
      $sub = ['name'=>'name','sizes'=>'sizes (at least one required)','price_map'=>'pricing','stock'=>'stock','sale_price'=>'sale price override'][$m[2]] ?? $m[2];
      $friendlyErrors[] = "Color #$n — $sub: " . $msgs[0];
      continue;
    }
    // translations.N.name etc
    if (preg_match('/^translations\.(\d+)\.(\w+)/', $field, $m)) {
      $n = (int)$m[1] + 1;
      $sub = ['name'=>'name','locale'=>'language','description'=>'description'][$m[2]] ?? $m[2];
      $friendlyErrors[] = "Translation #$n — $sub: " . $msgs[0];
      continue;
    }
    // prod_attributes.N.name etc
    if (preg_match('/^prod_attributes\.(\d+)\.(\w+)/', $field, $m)) {
      $n = (int)$m[1] + 1;
      $sub = ['name'=>'name','values'=>'values'][$m[2]] ?? $m[2];
      $friendlyErrors[] = "Attribute #$n — $sub: " . $msgs[0];
      continue;
    }
    $label = $fieldLabels[$field] ?? ucfirst(str_replace(['_','.'], [' ',' '], $field));
    $friendlyErrors[] = $label . ': ' . $msgs[0];
  }

  // Detect which sections have errors
  $sectionErrors = [];
  foreach ($errors->keys() as $k) {
    if (in_array($k, ['name','short_description','description','unit','unit_amount','product_type'])) $sectionErrors['basic'] = true;
    if (str_starts_with($k, 'categories')) $sectionErrors['categories'] = true;
    if (in_array($k, ['brand_id','sku'])) $sectionErrors['pricing'] = true;
    if (in_array($k, ['tags_input','related_ids','whatsapp_available','whatsapp_number'])) $sectionErrors['extras'] = true;
    if ($k === 'status') $sectionErrors[$isEdit ? 'basic' : 'review'] = true;
    if (str_starts_with($k,'translations')) $sectionErrors['translations'] = true;
    if (in_array($k, ['regular_price','sale_price','stock_quantity','discount_percentage','minimum_order_qty','max_orders_per_person']) || str_starts_with($k,'colors')) $sectionErrors['pricing'] = true;
    if (str_starts_with($k,'prod_attributes')) $sectionErrors['attributes'] = true;
    if (in_array(Str::before($k, '.'), ['thumbnail','thumbnail_url','other_images','other_image_urls','natural_images','natural_image_urls'])) $sectionErrors['images'] = true;
    if (str_starts_with($k, 'variation_image')) $sectionErrors['pricing'] = true;
  }
@endphp
  <div class="vs-alert vs-alert-error" id="error-summary" role="alert" tabindex="-1" style="margin-bottom:16px">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <div style="flex:1">
      <strong>{{ count($friendlyErrors) }} problem{{ count($friendlyErrors) !== 1 ? 's' : '' }} need{{ count($friendlyErrors) === 1 ? 's' : '' }} fixing before you can save:</strong>
      <ul style="margin:6px 0 0 16px;font-size:12px;line-height:1.7">
        @foreach($friendlyErrors as $fe)<li>{{ $fe }}</li>@endforeach
      </ul>
      @unless($isEdit)<p style="margin-top:6px">If you selected any new photos, attach them again before saving.</p>@endunless
    </div>
  </div>
@endif
@php
  $sectionErrors = $sectionErrors ?? [];
  $productSteps = [
    'details' => ['Details', 'Give the product a name and describe what shoppers will get.'],
    'photos' => ['Photos', 'Choose a main photo for product cards, then add any other views.'],
    'pricing' => ['Pricing & stock', 'Set a price and stock quantity, or add variations with their own prices.'],
    'categories' => ['Categories', 'Pick the categories where shoppers should find this product.'],
    'extras' => ['Extras', 'Add translations, specifications, or other optional listing details.'],
    'review' => ['Review', 'Check the listing before you save it.'],
  ];
  $initialStep = match (true) {
    !empty($sectionErrors['basic']) => 'details',
    !empty($sectionErrors['images']) => 'photos',
    !empty($sectionErrors['pricing']) => 'pricing',
    !empty($sectionErrors['categories']) => 'categories',
    !empty($sectionErrors['translations']) || !empty($sectionErrors['attributes']) || !empty($sectionErrors['extras']) => 'extras',
    !empty($sectionErrors['review']) => 'review',
    default => 'details',
  };
@endphp

<form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" id="product-form" class="product-editor-form{{ $isEdit ? ' product-editor-form--edit' : '' }}"
      @unless($isEdit)
        data-product-wizard data-initial-step="{{ $initialStep }}"
        data-wizard-error-field="{{ $errors->keys()[0] ?? '' }}" data-wizard-error-message="{{ $errors->first() }}"
      @endunless>
  @csrf
  @unless($isEdit)
  <input type="hidden" name="submission_key" value="{{ old('submission_key', (string) \Illuminate\Support\Str::uuid()) }}">
  @endunless
  @unless($isEdit)
  <header class="product-wizard-header" data-wizard-header hidden>
    <p class="product-step-count" data-wizard-count></p>
    <ol class="product-step-rail" aria-label="Product listing progress">
      @foreach($productSteps as $key => [$title, $hint])
        <li>
          <button type="button" data-wizard-jump="{{ $key }}" data-step-title="{{ $title }}" data-step-hint="{{ $hint }}"
                  aria-label="{{ $title }}" title="{{ $title }}"><span>{{ $title }}</span></button>
        </li>
      @endforeach
    </ol>
    <h1 data-wizard-title tabindex="-1"></h1>
    <p class="product-step-hint" data-wizard-hint></p>
    <ul class="vs-alert vs-alert-error product-step-errors" data-wizard-errors role="alert" hidden></ul>
  </header>
  @endunless

{{-- ── BASIC INFO ──────────────────────────────────────────────────── --}}
<div class="section-card {{ !empty($sectionErrors['basic']) ? 'section-has-error' : '' }}" id="section-basic" data-product-step="details">
  <h2>
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
    Basic Information
    @if(!empty($sectionErrors['basic']))<span class="section-err-badge">!</span>@endif
  </h2>

  <div class="vs-form-group">
    <label class="vs-label" for="product-name">Product Name (English) <span style="color:var(--red)">*</span></label>
    <input type="text" name="name" id="product-name"
           value="{{ old('name', $product->name ?? '') }}"
           class="vs-input {{ $errors->has('name') ? 'err' : '' }}"
           placeholder="Enter product name in English" required maxlength="255">
    @error('name')<div class="vs-err">{{ $message }}</div>@enderror
  </div>

  <div class="vs-form-group">
    <label class="vs-label" for="product-short-description">Short Description (English)</label>
    <textarea name="short_description" id="product-short-description" class="vs-input" style="min-height:72px" maxlength="1000"
              placeholder="Brief summary shown on listing cards">{{ old('short_description', $product->short_description ?? '') }}</textarea>
    @error('short_description')<div class="vs-err">{{ $message }}</div>@enderror
  </div>

  <div class="vs-form-group">
    <label class="vs-label" for="product-description">Full Description (English)</label>
    <textarea name="description" id="product-description" class="vs-input" style="min-height:140px"
              placeholder="Detailed product description">{{ old('description', $product->description ?? '') }}</textarea>
  </div>

  <div class="vs-form-grid">
    <div class="vs-form-group" data-wizard-status-field>
      <label class="vs-label" for="product-status">Status</label>
      <select name="status" id="product-status" class="vs-input">
        <option value="draft"   {{ old('status', $product->status ?? 'draft') === 'draft'   ? 'selected' : '' }}>Draft (hidden)</option>
        <option value="publish" {{ old('status', $product->status ?? 'draft') === 'publish' ? 'selected' : '' }}>{{ $isEdit ? 'Published' : 'Publish after approval' }}</option>
      </select>
    </div>
    <div class="vs-form-group">
      <label class="vs-label">Product Type</label>
      <select name="product_type" class="vs-input" id="product-type-select" onchange="toggleProductType(this.value)">
        <option value="physical" {{ old('product_type', $product->product_type ?? 'physical') === 'physical' ? 'selected' : '' }}>Physical (shipped)</option>
        <option value="digital"  {{ old('product_type', $product->product_type ?? 'physical') === 'digital'  ? 'selected' : '' }}>Digital (download)</option>
      </select>
    </div>
  </div>

  <div class="vs-form-grid">
    <div class="vs-form-group col-span-2">
      <label class="vs-label">Product Card Buttons</label>
      <select name="button_mode" class="vs-input">
        <option value="both"         {{ old('button_mode', $product->button_mode ?? 'both') === 'both'         ? 'selected' : '' }}>Both buttons</option>
        <option value="cart_only"    {{ old('button_mode', $product->button_mode ?? 'both') === 'cart_only'    ? 'selected' : '' }}>Add to Cart only</option>
        <option value="details_only" {{ old('button_mode', $product->button_mode ?? 'both') === 'details_only' ? 'selected' : '' }}>See Details only</option>
      </select>
      <div style="font-size:11px;color:var(--mid);margin-top:4px">Controls which action buttons appear on the product listing card.</div>
    </div>
  </div>

  <div class="vs-form-grid">
    <div class="vs-form-group">
      <label class="vs-label">Unit Type <span style="color:var(--mid);font-weight:400;text-transform:none">e.g. piece, kg, box</span></label>
      <select name="unit" class="vs-input">
        @foreach(['piece','kg','g','liter','ml','meter','cm','box','pack','set'] as $u)
          <option value="{{ $u }}" {{ old('unit', $unitType) === $u ? 'selected' : '' }}>{{ $u }}</option>
        @endforeach
      </select>
    </div>
    <div class="vs-form-group">
      <label class="vs-label">Unit Amount</label>
      <input type="number" name="unit_amount" step="0.01" min="0.01"
             value="{{ old('unit_amount', $unitAmount) }}"
             class="vs-input" placeholder="e.g. 1, 0.5, 500">
    </div>
  </div>

</div>

{{-- ── TRANSLATIONS ────────────────────────────────────────────────── --}}
<div class="section-card {{ !empty($sectionErrors['translations']) ? 'section-has-error' : '' }}" id="section-translations" data-product-step="extras">
  <h2>
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 8l6 6"/><path d="M4 14l6-6 2-3"/><path d="M2 5h12"/><path d="M7 2h1"/><path d="M22 22l-5-10-5 10"/><path d="M14 18h6"/></svg>
    Translations
    @if(!empty($sectionErrors['translations']))<span class="section-err-badge">!</span>@endif
    <span style="font-size:11px;font-weight:400;color:var(--mid);margin-left:4px">— add product info in other languages</span>
  </h2>

  {{-- Language tabs --}}
  <div class="lang-tab-bar" id="lang-tab-bar">
    <div class="lang-tab active" data-lang="en" onclick="switchLangTab('en')">🇬🇧 English (main)</div>
    @foreach($translations as $i => $tr)
      <div class="lang-tab" data-lang="{{ $tr['locale'] }}" onclick="switchLangTab(this.dataset.lang)">
        <span>{{ strtoupper($tr['locale']) }}</span>
        <button type="button" class="lt-remove" onclick="removeLangTab(event,this.closest('.lang-tab').dataset.lang)">×</button>
      </div>
    @endforeach
  </div>

  <div class="lang-add-wrap">
    <select id="lang-add-select" class="vs-input" style="width:auto;min-width:180px">
      <option value="">— Add language —</option>
      <option value="ar">🇦🇪 Arabic (ar)</option>
      <option value="fr">🇫🇷 French (fr)</option>
      <option value="de">🇩🇪 German (de)</option>
      <option value="es">🇪🇸 Spanish (es)</option>
      <option value="it">🇮🇹 Italian (it)</option>
    </select>
    <button type="button" class="vs-btn vs-btn-ghost" onclick="addLangTab()">+ Add</button>
  </div>

  {{-- English panel (main, not stored in translations array) --}}
  <div class="translation-panel active" id="tr-panel-en">
    <div style="font-size:12px;color:var(--mid);padding:10px 14px;background:#f9fafb;border-radius:8px">
      English content comes from Basic Information.
    </div>
  </div>

  {{-- Dynamic translation panels --}}
  <div id="tr-panels-container">
    @foreach($translations as $i => $tr)
      <div class="translation-panel" id="tr-panel-{{ $tr['locale'] }}">
        <input type="hidden" name="translations[{{ $i }}][locale]" value="{{ $tr['locale'] }}">
        <div class="vs-form-group">
          <label class="vs-label">Product Name ({{ strtoupper($tr['locale']) }}) <span style="color:var(--red)">*</span></label>
          <input type="text" name="translations[{{ $i }}][name]"
                 value="{{ old("translations.$i.name", $tr['name'] ?? '') }}"
                 class="vs-input" placeholder="Product name in {{ strtoupper($tr['locale']) }}" maxlength="255">
        </div>
        <div class="vs-form-group">
          <label class="vs-label">Short Description ({{ strtoupper($tr['locale']) }})</label>
          <textarea name="translations[{{ $i }}][short_description]"
                    class="vs-input" style="min-height:72px"
                    placeholder="Short description in {{ strtoupper($tr['locale']) }}">{{ old("translations.$i.short_description", $tr['short_description'] ?? '') }}</textarea>
        </div>
        <div class="vs-form-group">
          <label class="vs-label">Full Description ({{ strtoupper($tr['locale']) }})</label>
          <textarea name="translations[{{ $i }}][description]"
                    class="vs-input" style="min-height:120px"
                    placeholder="Full description in {{ strtoupper($tr['locale']) }}">{{ old("translations.$i.description", $tr['description'] ?? '') }}</textarea>
        </div>
      </div>
    @endforeach
  </div>
</div>

{{-- ── PRICING & VARIATIONS ────────────────────────────────────────── --}}
<div class="section-card {{ !empty($sectionErrors['pricing']) ? 'section-has-error' : '' }}" id="section-pricing" data-product-step="pricing">
  <h2>
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
    Pricing, Stock & Variations
    @if(!empty($sectionErrors['pricing']))<span class="section-err-badge">!</span>@endif
  </h2>

  <div data-pricing-settings>
  {{-- SKU & Brand --}}
  <div class="vs-form-grid" style="margin-bottom:4px">
    <div class="vs-form-group">
      <label class="vs-label">SKU</label>
      @error('sku')<div class="vs-err">{{ $message }}</div>@enderror
      <input type="text" name="sku" value="{{ old('sku', $product->sku ?? '') }}"
             class="vs-input" placeholder="e.g. SHIRT-RED-XL-001" maxlength="100">
    </div>
    <div class="vs-form-group">
      <label class="vs-label">Brand</label>
      <select name="brand_id" class="vs-input">
        <option value="">— No brand —</option>
        @foreach($brands as $b)
          <option value="{{ $b->id }}" {{ old('brand_id', $product->brand_id ?? '') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
        @endforeach
      </select>
    </div>
  </div>

  {{-- Discount --}}
  <div class="vs-form-grid" style="margin-bottom:4px">
    <div class="vs-form-group">
      <label class="vs-label">Discount Percentage <span style="color:var(--mid);font-weight:400;text-transform:none">0 = no discount, max 80.99</span></label>
      <input type="number" name="discount_percentage" step="0.01" min="0" max="80.99"
             value="{{ old('discount_percentage', $product->discount_percentage ?? 0) }}"
             class="vs-input {{ $errors->has('discount_percentage') ? 'err' : '' }}"
             placeholder="0" oninput="updateDiscountHint(this.value)">
      <div id="discount-hint" style="font-size:11px;color:var(--orange);margin-top:4px"></div>
      @error('discount_percentage')<div class="vs-err">{{ $message }}</div>@enderror
    </div>
    <div class="vs-form-group">
      <label class="vs-label">Min Order Qty</label>
      <input type="number" name="minimum_order_qty" min="1" max="100"
             value="{{ old('minimum_order_qty', $product->minimum_order_qty ?? 1) }}"
             class="vs-input {{ $errors->has('minimum_order_qty') ? 'err' : '' }}"
             placeholder="1">
      @error('minimum_order_qty')<div class="vs-err">{{ $message }}</div>@enderror
    </div>
  </div>

  <div class="vs-form-grid" style="margin-bottom:16px">
    <div class="vs-form-group">
      <label class="vs-label">Max Orders Per Person <span style="color:var(--mid);font-weight:400;text-transform:none">0 = unlimited</span></label>
      <input type="number" name="max_orders_per_person" min="0" max="100"
             value="{{ old('max_orders_per_person', $product->max_orders_per_person ?? 0) }}"
             class="vs-input {{ $errors->has('max_orders_per_person') ? 'err' : '' }}"
             placeholder="0 (unlimited)">
      @error('max_orders_per_person')<div class="vs-err">{{ $message }}</div>@enderror
    </div>
    <div></div>
  </div>

  </div>

  {{-- Has-variations toggle --}}
  <label class="var-toggle-row">
    <input type="checkbox" name="has_variations" id="has-variations-toggle" value="1"
           {{ old('has_variations', $hasVariations) ? 'checked' : '' }}
           onchange="toggleVariations(this.checked)">
    <div>
      <div class="vt-label">Customers can choose between different versions</div>
      <div class="vt-sub">Turn this on for choices like color, size or storage. Leave it off for a single price and stock count.</div>
    </div>
  </label>

  {{-- ── SIMPLE PRODUCT ──────────────────────────────────────────────── --}}
  <div id="simple-panel">
    <div class="vs-form-grid-3">
      <div class="vs-form-group">
        <label class="vs-label" for="simple-regular-price">Regular Price (EGP) <span style="color:var(--red)">*</span></label>
        <input type="number" name="regular_price" id="simple-regular-price" step="0.01" min="0.01"
               value="{{ old('regular_price', $variation->regular_price ?? '') }}"
               class="vs-input {{ $errors->has('regular_price') ? 'err' : '' }}"
               placeholder="0.00" oninput="updateSimpleEffectivePrice()">
        @error('regular_price')<div class="vs-err">{{ $message }}</div>@enderror
      </div>
      <div class="vs-form-group">
        <label class="vs-label">Sale Price (EGP) <span style="color:var(--mid);font-weight:400;text-transform:none">optional — overridden by % discount</span></label>
        <input type="number" name="sale_price" id="simple-sale-price" step="0.01" min="0"
               value="{{ old('sale_price', $variation->sale_price ?? '') }}"
               class="vs-input" placeholder="Leave blank if no discount"
               oninput="updateSimpleEffectivePrice()">
      </div>
      <div class="vs-form-group">
        <label class="vs-label" for="simple-stock">Stock Quantity <span style="color:var(--red)">*</span></label>
        <input type="number" name="stock_quantity" id="simple-stock" min="0"
               value="{{ old('stock_quantity', $variation->stock_quantity ?? 0) }}"
               class="vs-input {{ $errors->has('stock_quantity') ? 'err' : '' }}"
               placeholder="0">
        @error('stock_quantity')<div class="vs-err">{{ $message }}</div>@enderror
      </div>
    </div>
    <div id="simple-eff-preview" style="display:none;font-size:12px;color:var(--orange);margin-top:-4px;margin-bottom:8px;font-weight:600"></div>
  </div>

  {{-- ── VARIABLE PRODUCT (Color + Sizes) ───────────────────────────── --}}
  <div id="var-panel" style="display:none">
    @include('web.vendor.partials.variation-editor', ['inline' => false])
  </div>
</div>

{{-- ── PRODUCT ATTRIBUTES ──────────────────────────────────────────── --}}
<div class="section-card {{ !empty($sectionErrors['attributes']) ? 'section-has-error' : '' }}" id="section-attributes" data-product-step="extras">
  <h2>
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h7"/></svg>
    Product Attributes
    @if(!empty($sectionErrors['attributes']))<span class="section-err-badge">!</span>@endif
    <span style="font-size:11px;font-weight:400;color:var(--mid);margin-left:4px">— filterable specs (e.g. Material: Cotton, Wool)</span>
  </h2>

  <div id="attr-rows">
    @foreach($attributes as $ai => $attr)
      <div class="attr-row" id="attr-row-{{ $ai }}">
        <div style="flex:1">
          <input type="text" name="prod_attributes[{{ $ai }}][name]"
                 value="{{ $attr['name'] ?? '' }}"
                 class="vs-input" placeholder="Attribute name (e.g. Material)" style="margin-bottom:6px">
          <input type="text" name="prod_attributes[{{ $ai }}][values]"
                 value="{{ implode(', ', (array)($attr['values'] ?? [])) }}"
                 class="vs-input" placeholder="Values separated by commas (e.g. Cotton, Polyester, Wool)">
        </div>
        <button type="button" class="attr-row-del" onclick="this.closest('.attr-row').remove()">× Remove</button>
      </div>
    @endforeach
  </div>

  <button type="button" class="add-color-btn" style="margin-top:4px" onclick="addAttrRow()">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    Add Attribute
  </button>
</div>

{{-- ── TAGS ────────────────────────────────────────────────────────── --}}
<div class="section-card" data-product-step="extras">
  <h2>
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
    Tags
    <span style="font-size:11px;font-weight:400;color:var(--mid);margin-left:4px">— for search & discovery</span>
  </h2>

  <input type="hidden" name="tags_input" id="tags-hidden" value="{{ old('tags_input', implode(', ', $tags)) }}">
  <div style="display:flex;flex-wrap:wrap;align-items:center;gap:4px;padding:8px;border:1px solid var(--light);border-radius:8px;min-height:44px" id="tags-visual">
    @foreach($tags as $tag)
      <span class="tag-pill" data-tag="{{ $tag }}">
        {{ $tag }}
        <button type="button" class="tag-pill-remove" onclick="removeTag(this.closest('.tag-pill').dataset.tag)">×</button>
      </span>
    @endforeach
    <input type="text" id="tag-input" placeholder="Type and press Enter or comma" style="border:none;outline:none;font-size:13px;flex:1;min-width:140px;padding:4px"
           onkeydown="handleTagInput(event)">
  </div>
  <div style="font-size:11px;color:var(--mid);margin-top:5px">Press Enter or comma to add a tag. Examples: summer, trending, gift</div>
</div>

{{-- ── CATEGORIES ─────────────────────────────────────────────────── --}}
<div class="section-card {{ !empty($sectionErrors['categories']) ? 'section-has-error' : '' }}" data-product-step="categories">
  <h2>
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 19a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2h5l2 3h9a2 2 0 012 2z"/></svg>
    Categories
  </h2>

  @include('web.vendor.products.category-picker')
</div>

{{-- ── IMAGES ─────────────────────────────────────────────────────── --}}
<div class="section-card {{ !empty($sectionErrors['images']) ? 'section-has-error' : '' }}" id="section-images" data-product-step="photos">
  <h2>
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
    Product Images
    @if(!empty($sectionErrors['images']))<span class="section-err-badge">!</span>@endif
  </h2>
  <p style="color:var(--mid);font-size:13px;margin-bottom:14px">Upload an image or paste a public HTTPS link to an image hosted elsewhere.</p>

  <div class="vs-form-group">
    <label class="vs-label">Main Thumbnail <span style="color:var(--mid);font-weight:400;text-transform:none">— shown on listing cards</span></label>
    @if(!empty($images['thumbnail']))
      <div style="margin-bottom:8px">
        <img src="{{ $mediaUrl($images['thumbnail']) }}" alt="Current thumbnail" loading="lazy" style="width:100px;height:100px;object-fit:cover;border-radius:8px;border:1px solid var(--light)">
        <label style="display:block"><input type="checkbox" name="delete_thumbnail" value="1" @checked(old('delete_thumbnail'))> Remove thumbnail on save</label>
      </div>
    @endif
    <label for="thumbnail-input" class="img-drop" id="thumb-drop">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
      <span id="thumb-label">Click to upload thumbnail · JPG / PNG / WebP · max 5 MB</span>
    </label>
    <input type="file" id="thumbnail-input" name="thumbnail" accept="image/jpeg,image/png,image/webp" style="display:none"
           onchange="previewSingle(this,'thumb-drop','thumb-label')">
    @error('thumbnail')<div class="vs-err">{{ $message }}</div>@enderror
    @include('web.vendor.products.image-link-field', ['id' => 'thumbnail-url', 'name' => 'thumbnail_url', 'label' => 'Thumbnail URL'])
  </div>

  <div class="vs-form-group">
    <label class="vs-label">Gallery Images <span style="color:var(--mid);font-weight:400;text-transform:none">— multiple allowed</span></label>
    @php
      $galleryImages = array_unique(array_merge($images['others'] ?? [], $images['other_images'] ?? []));
    @endphp
    @if($galleryImages)
      <div class="img-preview-row" style="margin-bottom:8px">
        @foreach($galleryImages as $oi)
          <label class="img-preview-item">
            <img src="{{ $mediaUrl($oi) }}" alt="" loading="lazy">
            <input type="checkbox" name="delete_other_images[]" value="{{ $oi }}" aria-label="Remove gallery image {{ $loop->iteration }}" title="Remove image on save"
                   style="position:absolute;inset-block-start:5px;inset-inline-end:5px;width:16px;height:16px" @checked(in_array($oi, (array) old('delete_other_images', [])))>
          </label>
        @endforeach
      </div>
      <div style="font-size:12px;color:var(--mid);margin-bottom:6px">Check a photo to remove it on save.</div>
    @endif
    <label for="other-input" class="img-drop" id="other-drop">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
      <span id="other-label">Click to upload gallery images (select multiple)</span>
    </label>
    <input type="file" id="other-input" name="other_images[]" accept="image/jpeg,image/png,image/webp" multiple style="display:none"
           onchange="previewMulti(this,'other-drop','other-label','other-previews')">
    <div class="img-preview-row" id="other-previews"></div>
    @include('web.vendor.products.image-link-field', ['id' => 'gallery-urls', 'name' => 'other_image_urls', 'label' => 'Gallery image URLs', 'multiple' => true])
  </div>

  <div class="vs-form-group">
    <label class="vs-label">Lifestyle / Natural Images</label>
    @php
      $lifestyleImages = array_unique(array_merge($images['natural'] ?? [], $images['natural_images'] ?? []));
    @endphp
    @if($lifestyleImages)
      <div class="img-preview-row" style="margin-bottom:8px">
        @foreach($lifestyleImages as $ni)
          <label class="img-preview-item">
            <img src="{{ $mediaUrl($ni) }}" alt="" loading="lazy">
            <input type="checkbox" name="delete_natural_images[]" value="{{ $ni }}" aria-label="Remove lifestyle image {{ $loop->iteration }}" title="Remove image on save"
                   style="position:absolute;inset-block-start:5px;inset-inline-end:5px;width:16px;height:16px" @checked(in_array($ni, (array) old('delete_natural_images', [])))>
          </label>
        @endforeach
      </div>
    @endif
    <label for="natural-input" class="img-drop" id="natural-drop">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
      <span id="natural-label">Click to upload lifestyle images</span>
    </label>
    <input type="file" id="natural-input" name="natural_images[]" accept="image/jpeg,image/png,image/webp" multiple style="display:none"
           onchange="previewMulti(this,'natural-drop','natural-label','natural-previews')">
    <div class="img-preview-row" id="natural-previews"></div>
    @include('web.vendor.products.image-link-field', ['id' => 'lifestyle-urls', 'name' => 'natural_image_urls', 'label' => 'Lifestyle image URLs', 'multiple' => true])
  </div>
</div>

{{-- ── WHATSAPP ─────────────────────────────────────────────────────── --}}
<div class="section-card" data-product-step="extras">
  <h2>
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>
    WhatsApp Contact
    <span style="font-size:11px;font-weight:400;color:var(--mid);margin-left:4px">— allow customers to contact you directly</span>
  </h2>

  <label class="toggle-switch" style="margin-bottom:14px">
    <input type="checkbox" name="whatsapp_available" id="wa-toggle" value="1"
           {{ old('whatsapp_available', !empty($whatsappData['available'])) ? 'checked' : '' }}
           onchange="document.getElementById('wa-number-wrap').style.display=this.checked?'':'none'">
    <span class="toggle-knob"></span>
    <div>
      <div class="toggle-label">Enable WhatsApp contact for this product</div>
      <div class="toggle-sub">Customers can message you directly about this product</div>
    </div>
  </label>

  <div id="wa-number-wrap" style="display:{{ old('whatsapp_available', !empty($whatsappData['available'])) ? '' : 'none' }}">
    <div class="vs-form-group">
      <label class="vs-label">WhatsApp Number <span style="color:var(--mid);font-weight:400;text-transform:none">e.g. 01012345678</span></label>
      <input type="text" name="whatsapp_number"
             value="{{ old('whatsapp_number', $whatsappData['number'] ?? '') }}"
             class="vs-input" placeholder="01012345678" maxlength="20">
    </div>
  </div>
</div>

{{-- ── RELATED PRODUCTS ────────────────────────────────────────────── --}}
<div class="section-card" data-product-step="extras">
  <h2>
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 014-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 01-4 4H3"/></svg>
    Related Products
  </h2>
  <div style="font-size:12px;color:var(--mid);margin-bottom:12px">Products shown as recommendations on this product's page.</div>

  <input type="hidden" name="related_ids" id="related-ids-input"
         value="{{ old('related_ids', implode(',', $relatedIds)) }}">

  <div class="rp-search-wrap">
    <input type="text" id="rp-search" class="vs-input" placeholder="Search your products to add…" autocomplete="off">
    <div class="rp-dropdown" id="rp-dropdown"></div>
  </div>

  <div class="rp-tags" id="rp-tags">
    @foreach($relatedProds as $rp)
      <span class="rp-tag" data-id="{{ $rp->id }}">
        {{ Str::limit($rp->name, 35) }}
        <button type="button" onclick="removeRelated({{ $rp->id }})">×</button>
      </span>
    @endforeach
  </div>
</div>

@unless($isEdit)
<section class="section-card product-wizard-review" data-product-step="review" hidden>
  <div class="product-review-overview">
    <img alt="" data-review-thumbnail hidden>
    <div><h2 data-review-name></h2><p data-review-description></p></div>
    <button type="button" data-review-edit="details" aria-label="Edit product details">Edit</button>
  </div>
  <dl class="product-review-list">
    <div><div><dt>Photos</dt><dd data-review-photos></dd></div><button type="button" data-review-edit="photos" aria-label="Edit photos">Edit</button></div>
    <div><div><dt>Pricing &amp; stock</dt><dd data-review-price></dd></div><button type="button" data-review-edit="pricing" aria-label="Edit pricing and stock">Edit</button></div>
    <div><div><dt>Categories</dt><dd data-review-categories></dd></div><button type="button" data-review-edit="categories" aria-label="Edit categories">Edit</button></div>
  </dl>
  <div data-review-status></div>
  <p class="product-review-note">Save a draft to preview the real storefront page. You can return to edit it before submitting for approval.</p>
</section>
@endunless

{{-- ── SAVE ─────────────────────────────────────────────────────────── --}}
<div class="product-save-dock">
  <a href="{{ route('vendor.products') }}" class="vs-btn vs-btn-ghost" data-wizard-cancel>Cancel</a>
  @unless($isEdit)
    <button type="button" class="vs-btn vs-btn-ghost" data-wizard-back hidden>Back</button>
    <button type="button" class="vs-btn vs-btn-primary" data-wizard-next hidden>Next</button>
  @endunless
  @if($isEdit)
  <button type="submit" name="save_action" value="save_and_view" formtarget="_blank" class="vs-btn vs-btn-ghost">
    Save &amp; Preview
  </button>
  @else
  <button type="submit" name="save_action" value="save_preview" class="vs-btn vs-btn-ghost" data-wizard-preview hidden>Save draft &amp; preview</button>
  @endif
  <button type="submit" name="save_action" value="save" id="product-submit-btn" class="vs-btn vs-btn-primary">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
    <span data-wizard-save-label>{{ $isEdit ? 'Save Changes' : 'Save Product' }}</span>
  </button>
</div>

</form>

{{-- ── DATA FOR EDIT MODE ───────────────────────────────────────────── --}}
@php
  $editProductId = isset($product) ? (int)$product->id : 0;

@endphp
<script type="application/json" id="vendor-edit-product-data">@json($translations)</script>
<script>
const EDIT_PRODUCT_ID = {{ $editProductId }};
const EXISTING_TRANSLATIONS = JSON.parse(document.getElementById('vendor-edit-product-data').textContent);

// ─── Discount hint + live effective price recalc ──────────────────
function updateDiscountHint(val) {
  const pct  = parseFloat(val) || 0;
  const hint = document.getElementById('discount-hint');
  if (pct > 0) {
    hint.textContent = `${pct}% off — overrides any per-size or per-color sale prices`;
  } else {
    hint.textContent = 'With no percentage discount, any sale price you enter applies.';
  }
  recalcAllEffectives();
  updateSimpleEffectivePrice();
}

function recalcAllEffectives() {
  window.variationEditor?.refresh();
}

function updateSimpleEffectivePrice() {
  const preview  = document.getElementById('simple-eff-preview');
  const regEl    = document.getElementById('simple-regular-price');
  const saleEl   = document.getElementById('simple-sale-price');
  if (!preview || !regEl) return;
  const reg     = parseFloat(regEl.value) || 0;
  const sale    = parseFloat(saleEl?.value || '') || 0;
  const discPct = parseFloat(document.querySelector('[name="discount_percentage"]')?.value || '0') || 0;
  if (reg <= 0) { preview.style.display = 'none'; return; }
  const error = vendorPriceError(reg, sale, discPct);
  preview.style.display = '';
  if (error) { preview.textContent = error; preview.style.color = 'var(--red)'; return; }
  preview.style.color = '';
  const eff = vendorEffectivePrice(reg, sale, discPct);
  const isSale = eff < reg;
  preview.style.display = '';
  preview.innerHTML = isSale
    ? `Effective price: <strong style="color:var(--red)">${eff.toFixed(2)} EGP</strong> <span style="text-decoration:line-through;color:var(--mid);font-size:11px">${reg.toFixed(2)} EGP</span>`
    : `Effective price: <strong>${eff.toFixed(2)} EGP</strong>`;
}

// ─── Product type ─────────────────────────────────────────────────
function toggleProductType(val) {
  // could hide/show shipping fields in future
}

// ─── Image previews ───────────────────────────────────────────────
// ─── Image size helpers ────────────────────────────────────────────
function fmtBytes(bytes) {
  if (bytes < 1024) return bytes + ' B';
  if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
  return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
}
function imgDimensions(src) {
  return new Promise(resolve => {
    const img = new Image();
    img.onload = () => resolve({ w: img.naturalWidth, h: img.naturalHeight });
    img.onerror = () => resolve(null);
    img.src = src;
  });
}
const COMPRESS_SHOW_MB = 1; // show compress button when file exceeds this

// ─── Compression settings (user-adjustable via ⚙️ popover) ──────────────────
let compressSettings = { targetMB: 0.9, maxDim: 2000 };

function showCompressPopover(anchorEl, onCompress) {
  // Remove any existing popover
  document.querySelectorAll('.compress-popover').forEach(p => p.remove());

  const pop = document.createElement('div');
  pop.className = 'compress-popover';
  pop.style.cssText = `
    position:absolute;z-index:9999;background:#fff;border:1.5px solid #e85d26;
    border-radius:10px;padding:14px 16px;box-shadow:0 6px 24px rgba(0,0,0,0.18);
    min-width:220px;font-size:13px;color:#222;
  `;

  pop.innerHTML = `
    <div style="font-weight:700;margin-bottom:10px;color:#e85d26;font-size:13px">⚙️ Compression Settings</div>

    <label style="display:block;margin-bottom:4px;font-weight:600">Target size</label>
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px">
      <input type="range" id="cp-mb-range" min="0.2" max="5" step="0.1"
        value="${compressSettings.targetMB}"
        style="flex:1;accent-color:#e85d26">
      <span id="cp-mb-val" style="font-weight:700;width:44px;text-align:right">${compressSettings.targetMB} MB</span>
    </div>

    <label style="display:block;margin-bottom:4px;font-weight:600">Max dimension</label>
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:14px">
      <input type="range" id="cp-dim-range" min="400" max="4000" step="100"
        value="${compressSettings.maxDim}"
        style="flex:1;accent-color:#e85d26">
      <span id="cp-dim-val" style="font-weight:700;width:54px;text-align:right">${compressSettings.maxDim}px</span>
    </div>

    <div style="display:flex;gap:8px">
      <button type="button" id="cp-cancel"
        style="flex:1;padding:6px;border:1.5px solid #ddd;border-radius:7px;background:#f5f5f5;cursor:pointer;font-size:12px">
        Cancel
      </button>
      <button type="button" id="cp-apply"
        style="flex:1;padding:6px;border:none;border-radius:7px;background:#e85d26;color:#fff;font-weight:700;cursor:pointer;font-size:12px">
        🗜️ Compress
      </button>
    </div>
  `;

  // Position near anchor
  document.body.appendChild(pop);
  const rect = anchorEl.getBoundingClientRect();
  const scrollY = window.scrollY || document.documentElement.scrollTop;
  const scrollX = window.scrollX || document.documentElement.scrollLeft;
  pop.style.top  = (rect.bottom + scrollY + 6) + 'px';
  pop.style.left = Math.max(8, rect.left + scrollX - pop.offsetWidth + rect.width) + 'px';

  // Live update labels
  const mbRange  = pop.querySelector('#cp-mb-range');
  const mbVal    = pop.querySelector('#cp-mb-val');
  const dimRange = pop.querySelector('#cp-dim-range');
  const dimVal   = pop.querySelector('#cp-dim-val');
  mbRange.addEventListener('input',  () => mbVal.textContent  = parseFloat(mbRange.value).toFixed(1) + ' MB');
  dimRange.addEventListener('input', () => dimVal.textContent = dimRange.value + 'px');

  pop.querySelector('#cp-cancel').onclick = () => pop.remove();
  pop.querySelector('#cp-apply').onclick = () => {
    compressSettings.targetMB = parseFloat(mbRange.value);
    compressSettings.maxDim   = parseInt(dimRange.value);
    pop.remove();
    onCompress();
  };

  // Close on outside click
  setTimeout(() => {
    document.addEventListener('click', function outsideClick(ev) {
      if (!pop.contains(ev.target) && ev.target !== anchorEl) {
        pop.remove();
        document.removeEventListener('click', outsideClick);
      }
    });
  }, 0);
}

// ─── Shared: build one thumbnail card with size badge + per-image compress ──
function makePreviewItem(dataUrl, file, container, input) {
  const tooBig = file.size > COMPRESS_SHOW_MB * 1024 * 1024;
  const wrap = document.createElement('div');
  wrap.style.cssText = 'display:flex;flex-direction:column;align-items:center;gap:4px';

  const div = document.createElement('div');
  div.className = 'img-preview-item';
  const imgEl = document.createElement('img');
  imgEl.src = dataUrl; imgEl.alt = '';
  div.appendChild(imgEl);

  const badge = document.createElement('div');
  badge.className = 'img-size-badge';
  badge.style.color = tooBig ? '#fca5a5' : '#fff';
  badge.textContent = '…';
  div.appendChild(badge);
  wrap.appendChild(div);

  if (tooBig && input) {
    const row = document.createElement('div');
    row.style.cssText = 'display:flex;align-items:center;gap:4px;position:relative';

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.textContent = '🗜️ Compress';
    btn.style.cssText = 'font-size:10px;font-weight:700;padding:2px 7px;border:none;border-radius:5px;background:#e85d26;color:#fff;cursor:pointer;white-space:nowrap';
    btn.title = 'Compress this image';
    btn.onclick = () => compressSingleInInput(file, input, btn);

    const gear = document.createElement('button');
    gear.type = 'button';
    gear.textContent = '⚙️';
    gear.style.cssText = 'font-size:11px;padding:2px 5px;border:1px solid #e85d26;border-radius:5px;background:#fff3ee;cursor:pointer;line-height:1';
    gear.title = 'Adjust compression settings';
    gear.onclick = (ev) => { ev.stopPropagation(); showCompressPopover(gear, () => compressSingleInInput(file, input, btn)); };

    row.appendChild(btn);
    row.appendChild(gear);
    wrap.appendChild(row);
  }

  container.appendChild(wrap);
  imgDimensions(dataUrl).then(dim => {
    badge.textContent = dim ? `${dim.w}×${dim.h}\n${fmtBytes(file.size)}` : fmtBytes(file.size);
  });
}

// ─── Single-input compress: replaces only that file then re-renders ──
async function compressSingleInInput(file, input, btn) {
  if (btn) { btn.textContent = '⏳…'; btn.disabled = true; }
  const compressed = await _compressFile(file, compressSettings.targetMB, compressSettings.maxDim);
  const dt = new DataTransfer();
  Array.from(input.files).forEach(f => dt.items.add(f === file ? compressed : f));
  input.files = dt.files;
  const colorMatch = input.id.match(/^color-img-(\d+)$/);
  if (colorMatch) {
    previewColorImages(input, colorMatch[1]);
  } else if (input.multiple) {
    const previewsId = input.id.replace('-input', '-previews');
    const dropId     = input.id.replace('-input', '-drop');
    const labelId    = input.id.replace('-input', '-label');
    previewMulti(input, dropId, labelId, previewsId);
  } else {
    previewSingle(input, 'thumb-drop', 'thumb-label');
  }
}

function previewSingle(input, dropId, labelId) {
  if (!input.files || !input.files[0]) return;
  const file = input.files[0];
  const tooBig = file.size > COMPRESS_SHOW_MB * 1024 * 1024;
  const drop = document.getElementById(dropId);
  drop.classList.add('has-file');
  document.getElementById(labelId).textContent = '✓ ' + file.name;

  drop.parentElement.querySelectorAll('.thumb-info').forEach(el => el.remove());

  const reader = new FileReader();
  reader.onload = e => {
    const dataUrl = e.target.result;
    imgDimensions(dataUrl).then(dim => {
      const info = document.createElement('div');
      info.className = 'thumb-info';
      if (tooBig) info.style.borderColor = '#fca5a5';
      info.innerHTML = `
        <img src="${dataUrl}" alt="preview">
        <div class="thumb-info-text" style="flex:1">
          <strong>${file.name}</strong><br>
          ${dim ? `${dim.w} × ${dim.h} px &nbsp;·&nbsp; ` : ''}<span style="color:${tooBig ? '#dc2626' : 'inherit'}">${fmtBytes(file.size)}</span>
        </div>
        ${tooBig ? `
          <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;position:relative">
            <button type="button" class="thumb-compress-btn"
              style="padding:5px 12px;background:#e85d26;border:none;border-radius:7px;color:#fff;font-size:12px;font-weight:700;cursor:pointer"
              title="Compress this image">🗜️ Compress</button>
            <button type="button" class="thumb-gear-btn"
              style="padding:5px 8px;border:1.5px solid #e85d26;border-radius:7px;background:#fff3ee;font-size:13px;cursor:pointer;line-height:1"
              title="Adjust compression settings">⚙️</button>
          </div>` : ''}`;
      if (tooBig) {
        const compressBtn = info.querySelector('.thumb-compress-btn');
        const gearBtn     = info.querySelector('.thumb-gear-btn');
        compressBtn.onclick = () => compressSingleInInput(file, input, compressBtn);
        gearBtn.onclick = (ev) => { ev.stopPropagation(); showCompressPopover(gearBtn, () => compressSingleInInput(file, input, compressBtn)); };
      }
      drop.parentElement.appendChild(info);
    });
  };
  reader.readAsDataURL(file);
  checkUploadSize();
}

function previewMulti(input, dropId, labelId, previewsId) {
  if (!input.files || !input.files.length) return;
  const container = document.getElementById(previewsId);
  container.innerHTML = '';
  Array.from(input.files).forEach(file => {
    const reader = new FileReader();
    reader.onload = e => makePreviewItem(e.target.result, file, container, input);
    reader.readAsDataURL(file);
  });
  document.getElementById(dropId).classList.add('has-file');
  document.getElementById(labelId).textContent = `✓ ${input.files.length} image(s) selected`;
  checkUploadSize();
}

// ─── Upload size guard ──────────────────────────────────────────────
// The server (PHP) rejects the whole request outside Laravel's own
// validation when the total POST body exceeds post_max_size, producing an
// ugly generic error page instead of a friendly one. We warn ahead of time
// and block the submit button so the seller never hits that page.
const MAX_SINGLE_FILE_MB = 5;
const MAX_TOTAL_UPLOAD_MB = 7; // stays safely under the server's 8MB POST limit
function _collectUploadFiles() {
  const files = [];
  document.querySelectorAll('#product-form input[type="file"]').forEach(inp => {
    if (inp.files) files.push(...Array.from(inp.files));
  });
  return files;
}
function _collectUploadInputs() {
  // Returns [{input, file}] for every selected file, so we know which input owns each file
  const pairs = [];
  document.querySelectorAll('#product-form input[type="file"]').forEach(inp => {
    if (inp.files) Array.from(inp.files).forEach(f => pairs.push({ input: inp, file: f }));
  });
  return pairs;
}
function checkUploadSize() {
  const pairs = _collectUploadInputs();
  const files = pairs.map(p => p.file);
  const totalBytes = files.reduce((sum, f) => sum + f.size, 0);
  const totalMB = totalBytes / (1024 * 1024);
  const tooBigFiles = files.filter(f => f.size / (1024 * 1024) > MAX_SINGLE_FILE_MB);
  const overLimit = totalMB > MAX_TOTAL_UPLOAD_MB || tooBigFiles.length > 0;

  let box = document.getElementById('upload-size-warning');
  const submitBtn = document.getElementById('product-submit-btn');

  if (!overLimit) {
    if (box) box.remove();
    if (submitBtn) { submitBtn.disabled = false; submitBtn.title = ''; }
    return false;
  }

  if (!box) {
    box = document.createElement('div');
    box.id = 'upload-size-warning';
    box.className = 'vs-alert vs-alert-error';
    box.style.marginBottom = '12px';
    document.getElementById('section-images').prepend(box);
  }
  const parts = [];
  if (tooBigFiles.length) {
    parts.push(`<li>${tooBigFiles.map(f => `"${escHtml(f.name)}" is ${(f.size/(1024*1024)).toFixed(1)} MB`).join(', ')} — each must be under ${MAX_SINGLE_FILE_MB} MB.</li>`);
  }
  if (totalMB > MAX_TOTAL_UPLOAD_MB) {
    parts.push(`<li>Total selected images are ${totalMB.toFixed(1)} MB — please keep the combined size under ${MAX_TOTAL_UPLOAD_MB} MB.</li>`);
  }
  box.innerHTML =
    `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:2px"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
     <div style="flex:1">
       <strong>These images are too large to upload:</strong>
       <ul style="margin:6px 0 0 16px;font-size:12px;line-height:1.7">${parts.join('')}</ul>
       <div style="font-size:12px;margin-top:4px;color:var(--mid)">Use the 🗜️ <strong>Compress</strong> button on each image below to fix it.</div>
     </div>`;

  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.title = 'Reduce the image size(s) before saving';
  }
  return true;
}

function _compressFile(file, maxMB = 4.5, maxDim = 2000) {
  return new Promise(resolve => {
    const reader = new FileReader();
    reader.onload = e => {
      const img = new Image();
      img.onload = () => {
        let { naturalWidth: w, naturalHeight: h } = img;
        // Scale down if too large
        if (w > maxDim || h > maxDim) {
          if (w >= h) { h = Math.round(h * maxDim / w); w = maxDim; }
          else        { w = Math.round(w * maxDim / h); h = maxDim; }
        }
        const canvas = document.createElement('canvas');
        canvas.width = w; canvas.height = h;
        const ctx = canvas.getContext('2d');

        // Detect if the source is PNG (may have transparency)
        const isPng = file.type === 'image/png';

        if (isPng) {
          // Keep canvas transparent so alpha channel is preserved
          ctx.clearRect(0, 0, w, h);
          ctx.drawImage(img, 0, 0, w, h);

          // Check whether the image actually uses transparency
          const pixels = ctx.getImageData(0, 0, w, h).data;
          let hasAlpha = false;
          for (let i = 3; i < pixels.length; i += 4) {
            if (pixels[i] < 255) { hasAlpha = true; break; }
          }

          (async () => {
            const ext = file.name.replace(/\.[^.]+$/, '');
            if (hasAlpha) {
              // Must stay PNG to keep transparency — resize is the only compression
              const blob = await new Promise(res => canvas.toBlob(res, 'image/png'));
              resolve(new File([blob], ext + '_compressed.png', { type: 'image/png' }));
            } else {
              // No transparency — safe to convert to JPEG for better compression
              let lo = 0.3, hi = 0.92, quality = 0.75, blob;
              const tryQ = q => new Promise(res => canvas.toBlob(res, 'image/jpeg', q));
              for (let i = 0; i < 6; i++) {
                blob = await tryQ(quality);
                if (!blob) break;
                const mb = blob.size / (1024 * 1024);
                if (mb <= maxMB) { lo = quality; } else { hi = quality; }
                quality = (lo + hi) / 2;
              }
              blob = await tryQ(lo);
              resolve(new File([blob], ext + '_compressed.jpg', { type: 'image/jpeg' }));
            }
          })();
        } else {
          // Non-PNG: fill white background then JPEG binary-search
          ctx.fillStyle = '#ffffff';
          ctx.fillRect(0, 0, w, h);
          ctx.drawImage(img, 0, 0, w, h);

          // Binary-search for quality that gets under maxMB
          let lo = 0.3, hi = 0.92, quality = 0.75, blob;
          const tryQuality = q => new Promise(res =>
            canvas.toBlob(b => res(b), 'image/jpeg', q)
          );

          (async () => {
            for (let i = 0; i < 6; i++) {
              blob = await tryQuality(quality);
              if (!blob) break;
              const mb = blob.size / (1024 * 1024);
              if (mb <= maxMB) { lo = quality; } else { hi = quality; }
              quality = (lo + hi) / 2;
            }
            blob = await tryQuality(lo);
            const ext  = file.name.replace(/\.[^.]+$/, '');
            const name = ext + '_compressed.jpg';
            resolve(new File([blob], name, { type: 'image/jpeg' }));
          })();
        }
      };
      img.src = e.target.result;
    };
    reader.readAsDataURL(file);
  });
}

// ─── Related products search ──────────────────────────────────────
const rpSearch   = document.getElementById('rp-search');
const rpDropdown = document.getElementById('rp-dropdown');
const rpTags     = document.getElementById('rp-tags');
const rpInput    = document.getElementById('related-ids-input');
let selectedIds  = rpInput.value ? rpInput.value.split(',').map(Number).filter(Boolean) : [];
let searchTimeout;

rpSearch.addEventListener('input', () => {
  clearTimeout(searchTimeout);
  const q = rpSearch.value.trim();
  if (q.length < 1) { rpDropdown.classList.remove('open'); return; }
  searchTimeout = setTimeout(() => {
    fetch(`{{ route('vendor.products.search') }}?q=${encodeURIComponent(q)}&exclude=${EDIT_PRODUCT_ID||''}`)
      .then(r => r.json())
      .then(data => {
        rpDropdown.innerHTML = '';
        if (!data.length) {
          rpDropdown.innerHTML = '<div class="rp-option" style="color:var(--mid)">No products found</div>';
        } else {
          data.forEach(p => {
            if (selectedIds.includes(p.id)) return;
            const div = document.createElement('div');
            div.className = 'rp-option';
            div.textContent = p.name;
            div.addEventListener('click', () => addRelated(p.id, p.name));
            rpDropdown.appendChild(div);
          });
          if (!rpDropdown.children.length)
            rpDropdown.innerHTML = '<div class="rp-option" style="color:var(--mid)">All matching products already added</div>';
        }
        rpDropdown.classList.add('open');
      }).catch(() => {});
  }, 300);
});
document.addEventListener('click', e => {
  if (!rpSearch.contains(e.target) && !rpDropdown.contains(e.target))
    rpDropdown.classList.remove('open');
});
function addRelated(id, name) {
  if (selectedIds.includes(id)) return;
  selectedIds.push(id);
  rpInput.value = selectedIds.join(',');

  const displayName = String(name ?? '').length > 35
    ? String(name ?? '').substring(0, 35) + '…'
    : String(name ?? '');
  const tag = document.createElement('span');
  tag.className = 'rp-tag';
  tag.setAttribute('data-id', String(id));

  const label = document.createElement('span');
  label.textContent = displayName;
  tag.appendChild(label);

  const removeButton = document.createElement('button');
  removeButton.type = 'button';
  removeButton.textContent = '×';
  removeButton.addEventListener('click', () => removeRelated(id));
  tag.appendChild(removeButton);

  rpTags.appendChild(tag);
  rpSearch.value = '';
  rpDropdown.classList.remove('open');
}
function removeRelated(id) {
  selectedIds = selectedIds.filter(i => i !== id);
  rpInput.value = selectedIds.join(',');
  const tag = rpTags.querySelector(`[data-id="${id}"]`);
  if (tag) tag.remove();
}

function toggleVariations(on) {
  window.variationEditor.toggle(on);
}

function previewColorImages(input, idx) {
  const container = document.getElementById(`color-img-previews-${idx}`);
  container.innerHTML = '';
  Array.from(input.files).forEach(file => {
    const reader = new FileReader();
    reader.onload = e => makePreviewItem(e.target.result, file, container, input);
    reader.readAsDataURL(file);
  });
  const label = document.getElementById(`color-img-label-${idx}`);
  if (label) label.textContent = `✓ ${input.files.length} image(s)`;
  document.getElementById(`color-img-drop-${idx}`).classList.add('has-file');
  checkUploadSize();
}

// ─── Product Attributes ───────────────────────────────────────────
let attrSeq = {{ count($attributes) }};
function addAttrRow() {
  const idx = attrSeq++;
  const container = document.getElementById('attr-rows');
  const row = document.createElement('div');
  row.className = 'attr-row';
  row.id = `attr-row-${idx}`;
  row.innerHTML = `
    <div style="flex:1">
      <input type="text" name="prod_attributes[${idx}][name]"
             class="vs-input" placeholder="Attribute name (e.g. Material, Occasion)" style="margin-bottom:6px">
      <input type="text" name="prod_attributes[${idx}][values]"
             class="vs-input" placeholder="Values separated by commas (e.g. Cotton, Polyester, Wool)">
    </div>
    <button type="button" class="attr-row-del" onclick="this.closest('.attr-row').remove()">× Remove</button>`;
  container.appendChild(row);
}

// ─── Tags ──────────────────────────────────────────────────────────
const tagsHidden  = document.getElementById('tags-hidden');
const tagsVisual  = document.getElementById('tags-visual');
let currentTags   = tagsHidden.value ? tagsHidden.value.split(',').map(t => t.trim()).filter(Boolean) : [];

function syncTagsHidden() {
  tagsHidden.value = currentTags.join(', ');
}
function handleTagInput(e) {
  if (e.key === 'Enter' || e.key === ',') {
    e.preventDefault();
    const val = e.target.value.trim().replace(/,/g, '');
    if (val) { addTagPill(val); e.target.value = ''; }
  }
}
function addTagPill(tag) {
  tag = tag.trim();
  if (!tag || currentTags.includes(tag)) return;
  currentTags.push(tag);
  syncTagsHidden();
  const pill = document.createElement('span');
  pill.className = 'tag-pill';
  pill.dataset.tag = tag;
  pill.innerHTML = `${escHtml(tag)}<button type="button" class="tag-pill-remove" onclick="removeTag(this.closest('.tag-pill').dataset.tag)">×</button>`;
  tagsVisual.insertBefore(pill, document.getElementById('tag-input'));
}
function removeTag(tag) {
  currentTags = currentTags.filter(t => t !== tag);
  syncTagsHidden();
  const pill = tagsVisual.querySelector(`[data-tag="${tag}"]`);
  if (pill) pill.remove();
}

// ─── Translations ──────────────────────────────────────────────────
let trIndex = {{ count($translations) }};
const existingLangs = new Set(['en', ...EXISTING_TRANSLATIONS.map(t => t.locale)]);

const langNames = { ar:'🇦🇪 Arabic', fr:'🇫🇷 French', de:'🇩🇪 German', es:'🇪🇸 Spanish', it:'🇮🇹 Italian' };

function switchLangTab(lang) {
  document.querySelectorAll('.lang-tab').forEach(t => t.classList.toggle('active', t.dataset.lang === lang));
  document.querySelectorAll('.translation-panel').forEach(p => p.classList.toggle('active', p.id === `tr-panel-${lang}`));
}

function addLangTab() {
  const select = document.getElementById('lang-add-select');
  const lang   = select.value;
  if (!lang) return;
  if (existingLangs.has(lang)) {
    switchLangTab(lang);
    select.value = '';
    return;
  }
  existingLangs.add(lang);

  // Add tab button
  const tab = document.createElement('div');
  tab.className = 'lang-tab';
  tab.dataset.lang = lang;
  tab.onclick = () => switchLangTab(lang);
  tab.innerHTML = `<span>${langNames[lang] || lang.toUpperCase()}</span>
    <button type="button" class="lt-remove" onclick="removeLangTab(event,'${lang}')">×</button>`;
  document.getElementById('lang-tab-bar').appendChild(tab);

  // Add panel
  const idx   = trIndex++;
  const panel = document.createElement('div');
  panel.className = 'translation-panel';
  panel.id = `tr-panel-${lang}`;
  panel.innerHTML = `
    <input type="hidden" name="translations[${idx}][locale]" value="${lang}">
    <div class="vs-form-group">
      <label class="vs-label">Product Name (${lang.toUpperCase()}) <span style="color:var(--red)">*</span></label>
      <input type="text" name="translations[${idx}][name]" class="vs-input"
             placeholder="Product name in ${langNames[lang] || lang}" maxlength="255">
    </div>
    <div class="vs-form-group">
      <label class="vs-label">Short Description (${lang.toUpperCase()})</label>
      <textarea name="translations[${idx}][short_description]" class="vs-input" style="min-height:72px"
                placeholder="Short description in ${langNames[lang] || lang}"></textarea>
    </div>
    <div class="vs-form-group">
      <label class="vs-label">Full Description (${lang.toUpperCase()})</label>
      <textarea name="translations[${idx}][description]" class="vs-input" style="min-height:120px"
                placeholder="Full description in ${langNames[lang] || lang}"></textarea>
    </div>`;
  document.getElementById('tr-panels-container').appendChild(panel);

  switchLangTab(lang);
  select.value = '';
}

function removeLangTab(event, lang) {
  event.stopPropagation();
  existingLangs.delete(lang);
  const tab   = document.querySelector(`.lang-tab[data-lang="${lang}"]`);
  const panel = document.getElementById(`tr-panel-${lang}`);
  if (tab)   tab.remove();
  if (panel) panel.remove();
  switchLangTab('en');
}

// ─── Helpers ───────────────────────────────────────────────────────
function escHtml(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function productStepIssues(step) {
  const issues = [];
  if (step === 'details' && !document.getElementById('product-name').value.trim()) {
    issues.push('Enter a product name in English.');
  }
  if (step === 'pricing') {
    if (document.getElementById('has-variations-toggle').checked) {
      issues.push(...window.variationEditor.issues());
    } else {
      issues.push(...vendorSimplePriceIssues(document.getElementById('product-form'),
        Number(document.querySelector('[name="discount_percentage"]').value || 0)));
      if (Number(document.getElementById('simple-regular-price').value) <= 0) {
        issues.push('Enter a regular price greater than zero.');
      }
      if (document.getElementById('simple-stock').value === '') issues.push('Enter the stock quantity.');
    }
  }
  if ((step === 'photos' || step === 'pricing') && checkUploadSize()) {
    issues.push('Reduce images to under ' + MAX_SINGLE_FILE_MB + ' MB each and ' + MAX_TOTAL_UPLOAD_MB + ' MB total.');
  }
  return issues;
}

// ─── Init (page load) ──────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
  window.addEventListener('pageshow', () => {
    const form = document.getElementById('product-form');
    delete form.dataset.saving;
    form.removeAttribute('aria-busy');
    form.querySelector('[data-pending-action]')?.remove();
    form.querySelectorAll('[data-was-disabled]').forEach(button => {
      button.disabled = button.dataset.wasDisabled === 'true';
      delete button.dataset.wasDisabled;
    });
    form.querySelectorAll('[data-original-content]').forEach(button => {
      button.innerHTML = button.dataset.originalContent;
      delete button.dataset.originalContent;
    });
  });
  // Init discount hint + effective price previews
  const discPct = document.querySelector('[name="discount_percentage"]');
  if (discPct) updateDiscountHint(discPct.value);
  updateSimpleEffectivePrice();

  // ── Auto-scroll to error summary + highlight bad color rows ──────
  const summary = document.getElementById('error-summary');
  if (summary) {
    if (!location.hash && !document.querySelector('[data-product-wizard].is-guided')) {
      setTimeout(() => summary.scrollIntoView({ behavior: 'smooth', block: 'center' }), 120);
    }
  }

  // ── Client-side pre-validation on submit ─────────────────────────
  document.getElementById('product-form').addEventListener('submit', function (e) {
    const form = e.currentTarget;
    if (form.dataset.saving === '1') { e.preventDefault(); return; }
    const issues = [...new Set(['details', 'pricing', 'photos'].flatMap(productStepIssues))];

    if (!issues.length) {
      if (!form.classList.contains('product-editor-form--edit')) {
        // A disabled submit button is omitted from the request. Preserve its action.
        const action = document.createElement('input');
        action.type = 'hidden'; action.name = 'save_action';
        action.value = e.submitter?.value || 'save';
        action.dataset.pendingAction = '1';
        form.append(action);
        form.dataset.saving = '1';
        form.setAttribute('aria-busy', 'true');
        form.querySelectorAll('.product-save-dock button').forEach(button => {
          button.dataset.wasDisabled = String(button.disabled);
          button.disabled = true;
        });
        const submitter = e.submitter || document.getElementById('product-submit-btn');
        submitter.dataset.originalContent = submitter.innerHTML;
        submitter.textContent = 'Saving product…';
      }
      return;
    }
    e.preventDefault();

    // Build or update the error banner
    let box = document.getElementById('error-summary');
    if (!box) {
      box = document.createElement('div');
      box.id = 'error-summary';
      box.className = 'vs-alert vs-alert-error';
      box.style.marginBottom = '16px';
      document.getElementById('product-form').prepend(box);
    }
    box.innerHTML =
      `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
       <div style="flex:1">
         <strong>${issues.length} problem${issues.length!==1?'s':''} need${issues.length===1?'s':''} fixing before you can save:</strong>
         <ul style="margin:6px 0 0 16px;font-size:12px;line-height:1.7">${issues.map(i=>`<li>${escHtml(i)}</li>`).join('')}</ul>
       </div>`;
    setTimeout(() => box.scrollIntoView({ behavior: 'smooth', block: 'center' }), 60);
  });
});

// ─── 🧪 Debug: Fill with fake data ───────────────────────────────
function fillFakeData() {
  const pick = arr => arr[Math.floor(Math.random() * arr.length)];
  const rand = (min, max) => Math.floor(Math.random() * (max - min + 1)) + min;

  const adjectives = ['Classic','Premium','Modern','Slim-Fit','Vintage','Essential','Luxe','Casual','Tailored','Bold'];
  const materials  = ['Cotton','Linen','Polyester','Wool','Denim','Leather','Silk','Velvet'];
  const nouns      = ['T-Shirt','Hoodie','Jacket','Blazer','Trousers','Dress','Skirt','Coat','Jeans','Vest'];
  const colors     = ['Black','White','Navy','Beige','Olive','Grey','Burgundy','Teal'];

  const name    = `${pick(adjectives)} ${pick(materials)} ${pick(nouns)} — ${pick(colors)}`;
  const sku     = `SKU-${Math.random().toString(36).substring(2,8).toUpperCase()}`;
  const price   = (rand(199, 2999)).toFixed(2);
  const stock   = rand(5, 150);
  const disc    = pick([0, 0, 5, 10, 15, 20]);
  const shortDesc = `High-quality ${pick(materials).toLowerCase()} ${nouns[rand(0,nouns.length-1)].toLowerCase()} perfect for everyday wear. Comfortable fit with a modern look.`;
  const fullDesc  = `${shortDesc}\n\nFeatures:\n• Premium ${pick(materials).toLowerCase()} fabric\n• Available in multiple sizes\n• Machine washable\n• True to size fit\n\nCare instructions: Wash at 30°C, do not tumble dry.`;
  const tagList   = [pick(['summer','winter','casual','formal']), pick(['trending','new','sale','bestseller']), pick(['gift','everyday','premium'])];

  // Basic fields
  document.querySelector('[name="name"]').value              = name;
  document.querySelector('[name="status"]').value            = 'publish';
  document.querySelector('[name="short_description"]').value = shortDesc;
  document.querySelector('[name="description"]').value       = fullDesc;
  document.querySelector('[name="sku"]').value               = sku;
  document.querySelector('[name="discount_percentage"]').value = disc;
  document.querySelector('[name="minimum_order_qty"]').value = 1;
  document.querySelector('[name="max_orders_per_person"]').value = 0;
  document.querySelector('[name="unit"]').value              = 'piece';
  document.querySelector('[name="unit_amount"]').value       = 1;
  document.querySelector('[name="button_mode"]').value       = 'both';
  document.querySelector('[name="product_type"]').value      = 'physical';
  if (typeof toggleProductType === 'function') toggleProductType('physical');

  // Pick first brand if available
  const brandSel = document.querySelector('[name="brand_id"]');
  if (brandSel && brandSel.options.length > 1) brandSel.selectedIndex = 1;

  // Simple pricing & stock
  const hasVarChk = document.getElementById('has-variations-toggle');
  if (hasVarChk && hasVarChk.checked) {
    hasVarChk.checked = false;
    toggleVariations(false);
  }
  document.getElementById('simple-regular-price').value = price;
  document.getElementById('simple-stock').value         = stock;
  updateSimpleEffectivePrice();
  updateDiscountHint(disc);

  // Tags
  tagList.forEach(t => {
    const existing = document.getElementById('tags-hidden');
    const cur = existing.value ? existing.value.split(', ').filter(Boolean) : [];
    if (!cur.includes(t)) {
      cur.push(t);
      existing.value = cur.join(', ');
      const pill = document.createElement('span');
      pill.className = 'tag-pill';
      pill.dataset.tag = t;
      pill.innerHTML = `${t}<button type="button" class="tag-pill-remove" onclick="removeTag('${t}')">×</button>`;
      document.getElementById('tags-visual').insertBefore(pill, document.getElementById('tag-input'));
    }
  });

  // Pick a random category checkbox
  const catBoxes = document.querySelectorAll('[name="categories[]"]');
  if (catBoxes.length) {
    const category = catBoxes[rand(0, catBoxes.length - 1)];
    category.checked = true;
    category.dispatchEvent(new Event('change', { bubbles: true }));
  }

  // Translations — add Arabic with fake data
  const arNames  = ['قميص قطني كلاسيكي','بنطلون جينز أنيق','جاكيت عصري فاخر','فستان صيفي خفيف','بلوزة كاجوال مريحة'];
  const arShorts = ['ملابس عالية الجودة مناسبة للاستخدام اليومي بتصميم عصري ومريح.','قطعة أنيقة من أجود الخامات تناسب جميع المناسبات.'];
  const arFulls  = ['منتج مصنوع من أجود الخامات، مريح وعملي للاستخدام اليومي.\n\nالمميزات:\n• خامة ممتازة\n• مقاسات متعددة\n• سهل العناية\n\nتعليمات العناية: اغسل على 30 درجة مئوية.'];

  // Only add if Arabic tab doesn't already exist
  if (!document.querySelector('[data-lang="ar"]')) {
    const langSelect = document.getElementById('lang-add-select');
    if (langSelect) {
      langSelect.value = 'ar';
      addLangTab(); // fires the existing addLangTab() function which creates the panel
    }
  }

  // Fill the AR panel fields (may take a tick to render)
  setTimeout(() => {
    const arPanel = document.getElementById('tr-panel-ar');
    if (arPanel) {
      const nameInput  = arPanel.querySelector('input[name$="[name]"]');
      const shortArea  = arPanel.querySelector('textarea[name$="[short_description]"]');
      const fullArea   = arPanel.querySelector('textarea[name$="[description]"]');
      if (nameInput) nameInput.value = pick(arNames);
      if (shortArea) shortArea.value = pick(arShorts);
      if (fullArea)  fullArea.value  = pick(arFulls);
    }
  }, 80);

  window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

@unless($isEdit)
<script src="{{ asset('js/vendor-product-wizard.js') }}?v={{ filemtime(public_path('js/vendor-product-wizard.js')) }}-preview-1" defer></script>
@endunless

@endsection
