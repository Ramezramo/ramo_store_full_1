<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class VendorProductController extends Controller
{
    private array $uploadedPaths = [];
    private array $detachedPaths = [];

    private function persistProduct(callable $save)
    {
        $this->uploadedPaths = [];
        $this->detachedPaths = [];
        try {
            return DB::transaction(function () use ($save) {
                $response = $save();
                $detached = array_unique($this->detachedPaths);
                DB::afterCommit(function () use ($detached) {
                    foreach ($detached as $path) {
                        try {
                            $this->deleteUnusedUpload($path);
                        } catch (\Throwable $exception) {
                            // Cleanup failure must not undo a committed save or delete its new images.
                            report($exception);
                        }
                    }
                });
                return $response;
            });
        } catch (\Throwable $exception) {
            foreach ($this->uploadedPaths as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }
    }

    private function deleteUnusedUpload(string $path): void
    {
        if (! preg_match('#^products/(?:thumbnails|other_images|natural_images|variations/[a-zA-Z0-9_-]+)/[a-zA-Z0-9_.-]+$#D', $path)) {
            return;
        }
        $plain = addcslashes($path, '%_\\\\');
        $escaped = addcslashes(str_replace('/', '\\/', $path), '%_\\\\');
        foreach (['products_data', 'product_variations'] as $table) {
            if (DB::table($table)->where(function ($query) use ($plain, $escaped) {
                $query->where('images', 'like', '%'.$plain.'%')
                    ->orWhere('images', 'like', '%'.$escaped.'%');
            })->exists()) return;
        }
        Storage::disk('public')->delete($path);
    }

    private function normalizeProductAttributes($rawAttributes, $variations): array
    {
        $attributes = is_string($rawAttributes)
            ? (json_decode($rawAttributes, true) ?? [])
            : $rawAttributes;

        if (! is_array($attributes)) {
            return [];
        }

        $variationValues = [];
        foreach ($variations as $variation) {
            $values = $variation->attributes ?? [];
            if (is_string($values)) {
                $values = json_decode($values, true) ?? [];
            }
            foreach ((array) $values as $name => $value) {
                if (is_scalar($value) && trim((string) $value) !== '') {
                    $variationValues[$name][] = trim((string) $value);
                }
            }
        }

        $normalized = [];
        foreach ($attributes as $attribute) {
            $name = is_array($attribute)
                ? ($attribute['name'] ?? $attribute['attribute'] ?? '')
                : (is_scalar($attribute) ? (string) $attribute : '');
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            $values = is_array($attribute) ? ($attribute['values'] ?? []) : [];
            if (is_string($values)) {
                $values = preg_split('/\\s*,\\s*/', trim($values), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            }
            if (! is_array($values) || $values === []) {
                $values = $variationValues[$name] ?? [];
            }

            $normalized[] = [
                'name' => $name,
                'values' => array_values(array_unique(array_map('strval', (array) $values))),
            ];
        }

        return $normalized;
    }

    private function vendor()
    {
        return app(\App\Services\VendorWorkspace::class)->vendor();
    }

    private function imageBase(): string
    {
        return \App\Constants\AppConstants::imageBase();
    }

    // ─────────────────────────────────────────────────────────────────────
    // INDEX
    // ─────────────────────────────────────────────────────────────────────
    public function index()
    {
        $vendor   = $this->vendor();
        $products = DB::table('products_data')
            ->where('vendor_id', $vendor->id)
            ->orderByDesc('created_at')
            ->get();

        $ids = $products->pluck('id')->toArray();

        $priceRanges = collect();
        $varAlerts   = collect();
        if (count($ids)) {
            $priceRanges = DB::table('product_variations')
                ->whereIn('product_id', $ids)
                ->select(
                    'product_id',
                    DB::raw('MIN(price) as min_price'),
                    DB::raw('MAX(price) as max_price'),
                    DB::raw('SUM(stock_quantity) as total_stock'),
                    DB::raw('COUNT(*) as var_count')
                )
                ->groupBy('product_id')
                ->get()
                ->keyBy('product_id');

            $varAlerts = DB::table('product_variations')
                ->whereIn('product_id', $ids)
                ->select(
                    'product_id',
                    DB::raw("SUM(CASE WHEN stock_status = 'outofstock' THEN 1 ELSE 0 END) as out_of_stock_count"),
                    DB::raw("SUM(CASE WHEN stock_status = 'onbackorder' THEN 1 ELSE 0 END) as backorder_count"),
                    DB::raw("SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as disabled_count")
                )
                ->groupBy('product_id')
                ->get()
                ->keyBy('product_id');
        }

        return view('web.vendor.products.index', compact('products', 'priceRanges', 'varAlerts'));
    }

    // ─────────────────────────────────────────────────────────────────────
    // BULK PRICE UPDATE
    // ─────────────────────────────────────────────────────────────────────
    public function bulkPrice(Request $request)
    {
        return $this->persistProduct(fn () => $this->bulkPriceProduct($request));
    }

    private function bulkPriceProduct(Request $request)
    {
        $request->validate([
            'product_ids'   => 'required|array|min:1|max:500',
            'product_ids.*' => 'integer|min:1',
            'action'        => 'required|in:set_discount,remove_discount,increase_price,decrease_price',
            'value'         => 'nullable|numeric|min:0|max:100',
        ]);

        $vendor  = $this->vendor();
        $ids     = array_unique(array_map('intval', $request->input('product_ids')));
        $action  = $request->input('action');
        $value   = (float) $request->input('value', 0);
        $now     = now();

        // Verify all product IDs belong to this vendor
        $ownedIds = DB::table('products_data')
            ->where('vendor_id', $vendor->id)
            ->whereIn('id', $ids)
            ->orderBy('id')->lockForUpdate()
            ->pluck('id')
            ->toArray();

        if (count($ownedIds) !== count($ids)) {
            return response()->json(['error' => 'One or more products do not belong to your account.'], 403);
        }

        // Fetch product rows so we have discount_percentage for each
        $productRows = DB::table('products_data')
            ->whereIn('id', $ownedIds)
            ->get()
            ->keyBy('id');

        $updated = 0;
        $newPrices = [];

        foreach ($ownedIds as $productId) {
            $productRow = $productRows[$productId] ?? null;
            $vars       = DB::table('product_variations')->where('product_id', $productId)->get();

            if ($vars->isEmpty()) continue;
            $failures = app(\App\Services\Catalog\ProductPublicationValidator::class)->variationFailures($vars);
            if ($failures) throw ValidationException::withMessages(['colors' => $failures]);

            if (in_array($action, ['increase_price', 'decrease_price'], true) && $value == 0.0) {
                $newPrices[$productId] = ['discount' => (float) ($productRow->discount_percentage ?? 0)];
                continue;
            }

            switch ($action) {

                case 'set_discount':
                    $discPct = min(max(round($value, 2), 0), 80);
                    DB::table('products_data')->where('id', $productId)->update([
                        'discount_percentage' => (string) $discPct,
                        'on_sale'             => $discPct > 0,
                        'updated_at'          => $now,
                    ]);
                    foreach ($vars as $v) {
                        $newSale = round((float) $v->regular_price * (1 - $discPct / 100), 2);
                        if ($newSale < 0.01) {
                            throw ValidationException::withMessages(['value' => 'The final price must be at least 0.01 EGP. Reduce the discount.']);
                        }
                        DB::table('product_variations')->where('id', $v->id)->update([
                            'sale_price' => $newSale,
                            'price'      => $newSale,
                            'updated_at' => $now,
                        ]);
                    }
                    $newPrices[$productId] = ['discount' => $discPct];
                    break;

                case 'remove_discount':
                    DB::table('products_data')->where('id', $productId)->update([
                        'discount_percentage' => '0',
                        'on_sale'             => false,
                        'updated_at'          => $now,
                    ]);
                    foreach ($vars as $v) {
                        DB::table('product_variations')->where('id', $v->id)->update([
                            'sale_price' => $v->regular_price,
                            'price'      => $v->regular_price,
                            'updated_at' => $now,
                        ]);
                    }
                    $newPrices[$productId] = ['discount' => 0];
                    break;

                case 'increase_price':
                case 'decrease_price':
                    $factor  = $action === 'increase_price' ? (1 + $value / 100) : (1 - $value / 100);
                    $discPct = (float) ($productRow->discount_percentage ?? 0);
                    DB::table('products_data')->where('id', $productId)->update(['updated_at' => $now]);
                    foreach ($vars as $v) {
                        $newReg  = round((float) $v->regular_price * $factor, 2);
                        if (! is_finite($newReg) || $newReg < 0.01 || $newReg > 99999999.99) {
                            throw ValidationException::withMessages(['value' => 'The resulting price must be between 0.01 and 99,999,999.99 EGP.']);
                        }
                        $newSale = $discPct > 0
                            ? round($newReg * (1 - $discPct / 100), 2)
                            : round($newReg * ((float) $v->regular_price > 0
                                ? min(1, (float) $v->price / (float) $v->regular_price) : 1), 2);
                        if ($newSale < 0.01) {
                            throw ValidationException::withMessages(['value' => 'The final price must be at least 0.01 EGP.']);
                        }
                        DB::table('product_variations')->where('id', $v->id)->update([
                            'regular_price' => $newReg,
                            'sale_price'    => $newSale,
                            'price'         => $newSale,
                            'updated_at'    => $now,
                        ]);
                    }
                    $newPrices[$productId] = ['discount' => $discPct];
                    break;
            }

            $this->syncProductVariationState($productId);
            $updated++;
        }

        // Fetch refreshed price ranges for all updated products
        $refreshed = DB::table('product_variations')
            ->whereIn('product_id', $ownedIds)
            ->select('product_id', DB::raw('MIN(price) as min_price'), DB::raw('MAX(price) as max_price'))
            ->groupBy('product_id')
            ->get();

        $prices = [];
        foreach ($refreshed as $r) {
            $prices[$r->product_id] = [
                'min'      => (float) $r->min_price,
                'max'      => (float) $r->max_price,
                'discount' => $newPrices[$r->product_id]['discount'] ?? 0,
            ];
        }

        app(\App\Services\ShopPriceRangeService::class)->refreshGlobal();

        return response()->json(['success' => true, 'updated' => $updated, 'prices' => $prices]);
    }

    // ─────────────────────────────────────────────────────────────────────
    // CREATE FORM
    // ─────────────────────────────────────────────────────────────────────
    public function create()
    {
        $categories   = DB::table('categories2')->orderBy('parent')->orderBy('name')->get();
        $brands       = DB::table('brands')->orderBy('name')->get();
        $dbVariations = collect();
        $hasVariations = false;

        $isDebug = config('app.debug');

        return view('web.vendor.products.create', compact(
            'categories', 'brands', 'dbVariations', 'hasVariations', 'isDebug'
        ));
    }

    // ─────────────────────────────────────────────────────────────────────
    // STORE (create)
    // ─────────────────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $request->validate(['submission_key' => 'nullable|uuid']);
        return $this->persistProduct(function () use ($request) {
            $key = $request->input('submission_key');
            $vendorId = $this->vendor()->id;
            if ($key) {
                // Serialize creates for this vendor before checking the receipt. The receipt
                // and product commit together, so a failed save remains safe to retry.
                DB::table('vendor_users')->where('id', $vendorId)->lockForUpdate()->first();
                $receipt = DB::table('vendor_product_submissions')->where('vendor_id', $vendorId)
                    ->where('submission_key', $key)->first();
                if ($receipt) {
                    $request->attributes->set('stored_product_id', $receipt->product_id);
                    if ($request->input('save_action') === 'save_preview'
                        && DB::table('products_data')->where('id', $receipt->product_id)->where('vendor_id', $vendorId)->exists()) {
                        return redirect()->route('vendor.products.preview', $receipt->product_id);
                    }
                    return redirect()->route('vendor.products')
                        ->with('success', 'This product was already saved.');
                }
            }
            $response = $this->storeProduct($request);
            if ($key) DB::table('vendor_product_submissions')->insert([
                'vendor_id' => $vendorId, 'submission_key' => $key,
                'product_id' => $request->attributes->get('stored_product_id'), 'created_at' => now(),
            ]);
            return $response;
        });
    }

    private function storeProduct(Request $request)
    {
        $vendor        = $this->vendor();
        if ($request->input('save_action') === 'save_preview') $request->merge(['status' => 'draft']);
        $hasVariations = $request->boolean('has_variations');

        $this->validateProductInput($request);

        $slug        = $this->uniqueSlug(Str::slug($this->sanitizeProductText($request->input('name'))));
        $imagesJson  = $this->buildImagesJson($request);
        $relatedJson = $this->buildRelatedJson($request);

        $now = now();
        [$variations, $totalStock] = $this->buildVariations($request, $hasVariations);
        if ($hasVariations && $variations === []) {
            throw ValidationException::withMessages(['colors' => 'Add at least one size for every variation before saving.']);
        }

        $translations       = $this->buildTranslations($request);
        $availableLocales   = $this->buildLang($translations);
        $tags               = $this->buildTags($request);
        $attributes         = $this->buildAttributes($request);
        $whatsapp           = $this->buildWhatsapp($request);
        $searchText         = $this->buildSearchText($request, $translations, $attributes, $tags);

        $discountPct = (float) $request->input('discount_percentage', 0);

        $unitType   = $request->input('unit', 'piece');
        $unitAmount = (float) $request->input('unit_amount', 1);
        $unitJson   = json_encode([$unitType => $unitAmount]);

        $productType = $request->input('product_type', 'physical');

        $productId = DB::table('products_data')->insertGetId([
            'name'                 => $this->sanitizeProductText($request->input('name')),
            'slug'                 => $slug,
            'permalink'            => $slug,
            'status'               => $request->input('status'),
            'short_description'    => $this->sanitizeProductText($request->input('short_description', '')),
            'description'          => $this->sanitizeProductText($request->input('description', '')),
            'sku'                  => $this->sanitizeProductText($request->input('sku', '')),
            'unit'                 => $unitJson,
            'brand_id'             => $request->input('brand_id') ?: '',
            'vendor_id'            => $vendor->id,
            'images'               => $imagesJson,
            'related_ids'          => $relatedJson,
            'button_mode'          => in_array($request->input('button_mode'), ['both','cart_only','details_only']) ? $request->input('button_mode') : 'both',
            'acceptance_status'    => 'pending',
            'stock_quantity'       => $totalStock,
            'stock_status'         => $totalStock > 0 ? 'instock' : 'outofstock',
            'manage_stock'         => true,
            'purchasable'          => true,
            'has_variations'       => $hasVariations,
            'has_options'          => $hasVariations || count($attributes) > 0,
            'reviews_allowed'      => true,
            'average_rating'       => '0',
            'rating_count'         => 0,
            'total_sales'          => 0,
            'discount_percentage'  => (string) $discountPct,
            'translations'         => json_encode($translations),
            'lang'                 => json_encode($availableLocales),
            'tags'                 => json_encode($tags),
            'attributes'           => json_encode($attributes),
            'whatsapp'             => json_encode($whatsapp),
            'search_text'          => $searchText,
            'product_type'         => $productType,
            'type'                 => $productType,
            'minimum_order_qty'    => (int) $request->input('minimum_order_qty', 1),
            'max_orders_per_person'=> (int) $request->input('max_orders_per_person', 0),
            'shipping_required'    => $productType === 'physical',
            'virtual'              => $productType === 'digital',
            'on_sale'              => collect($variations)->contains(fn ($v) => $v['price'] < $v['regular_price']),
            'featured'             => false,
            'catalog_visibility'   => 'visible',
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        foreach (array_filter((array) $request->input('categories', [])) as $catId) {
            DB::table('product_category')->insert([
                'product_id'  => $productId,
                'category_id' => (int) $catId,
            ]);
        }

        $this->saveVariationRows($request, $productId, $variations, $now);

        app(\App\Services\ShopPriceRangeService::class)->refreshGlobal();

        $request->attributes->set('stored_product_id', $productId);
        if ($request->input('save_action') === 'save_preview') {
            return redirect()->route('vendor.products.preview', $productId);
        }
        return redirect()->route('vendor.products')
            ->with('success', 'Product "' . $request->input('name') . '" added. Pending admin approval.');
    }

    // ─────────────────────────────────────────────────────────────────────
    // SHOW (detail view with per-section inline editing)
    // ─────────────────────────────────────────────────────────────────────
    public function show(int $id)
    {
        $vendor  = $this->vendor();
        $product = DB::table('products_data')->where('id', $id)->where('vendor_id', $vendor->id)->first();
        if (! $product) abort(404);

        $dbVariations = DB::table('product_variations')
            ->where('product_id', $id)
            ->orderByDesc('main_variation')->orderBy('id')->get()
            ->map(function ($v) {
                $v->attributes = is_string($v->attributes) ? (json_decode($v->attributes, true) ?? []) : (array) $v->attributes;
                $v->images     = is_string($v->images)     ? (json_decode($v->images,     true) ?? []) : (array) ($v->images ?? []);
                return $v;
            });

        $hasVariations = (bool) $product->has_variations || $dbVariations->count() > 1
            || ($dbVariations->count() === 1 && ! empty($dbVariations->first()->attributes));

        $variation    = $dbVariations->first();
        $categories   = DB::table('categories2')->orderBy('parent')->orderBy('name')->get();
        $brands       = DB::table('brands')->orderBy('name')->get();
        $selectedCats = DB::table('product_category')->where('product_id', $id)->pluck('category_id')->toArray();
        $relatedIds   = json_decode($product->related_ids ?? '[]', true) ?: [];
        $relatedProds = count($relatedIds)
            ? DB::table('products_data')->whereIn('id', $relatedIds)
                ->where(fn ($query) => $query->where('vendor_id', $vendor->id)
                    ->orWhere(fn ($public) => $public->where('status', 'publish')->where('acceptance_status', 'approved')))
                ->select('id', 'name')->get()
            : collect();
        $images       = json_decode($product->images ?? '{}', true) ?: [];
        $translations = json_decode($product->translations ?? '[]', true) ?: [];
        $tags         = json_decode($product->tags ?? '[]', true) ?: [];
        $attributes   = $this->normalizeProductAttributes($product->attributes ?? '[]', $dbVariations);
        $whatsapp     = json_decode($product->whatsapp ?? '{}', true) ?: [];
        $unit         = json_decode($product->unit ?? '{}', true) ?: [];
        $unitType     = $unit ? array_key_first($unit) : 'piece';
        $unitAmount   = $unit ? ($unit[$unitType] ?? 1) : 1;
        $whatsappData = $whatsapp['whatsapp'] ?? [];

        $allCoupons = DB::table('coupons')->where('vendor_id', $vendor->id)->where('status', 'publish')->orderBy('code')->get(['id', 'code', 'amount', 'discount_type']);
        $attachedCoupon = null;
        foreach (DB::table('coupons')->where('vendor_id', $vendor->id)->where('status', 'publish')->get(['id', 'code', 'amount', 'discount_type', 'product_ids']) as $c) {
            $cpids = json_decode($c->product_ids ?? '[]', true) ?? [];
            if (in_array($id, array_map('intval', $cpids))) { $attachedCoupon = $c; break; }
        }

        return view('web.vendor.products.show', compact(
            'product', 'variation', 'dbVariations', 'hasVariations',
            'categories', 'brands', 'selectedCats', 'relatedIds', 'relatedProds',
            'images', 'translations', 'tags', 'attributes', 'whatsappData',
            'unitType', 'unitAmount',
            'allCoupons', 'attachedCoupon'
        ));
    }

    // ─────────────────────────────────────────────────────────────────────
    // UPDATE SECTION (inline per-section save)
    // ─────────────────────────────────────────────────────────────────────
    public function updateSection(Request $request, int $id)
    {
        return $this->persistProduct(fn () => $this->updateSectionProduct($request, $id));
    }

    private function updateSectionProduct(Request $request, int $id)
    {
        $vendor  = $this->vendor();
        $product = DB::table('products_data')->where('id', $id)->where('vendor_id', $vendor->id)->lockForUpdate()->first();
        if (! $product) abort(404);

        $request->validate(['_section' => 'required|in:basic,translations,pricing,variations,attributes,tags,categories,images,var_images,whatsapp,related,coupon']);
        $section = $request->input('_section');
        if ($section === 'variations' && !$request->exists('discount_percentage')) {
            $request->merge(['discount_percentage' => $product->discount_percentage]);
        }
        $this->validateProductInput($request, $id, $section);
        $now     = now();

        switch ($section) {

            case 'basic':
                $unitType   = $request->input('unit', 'piece');
                $unitAmount = (float) $request->input('unit_amount', 1);
                $productType = $request->input('product_type', 'physical');
                DB::table('products_data')->where('id', $id)->update([
                    'name'              => $this->sanitizeProductText($request->input('name')),
                    'status'            => $request->input('status'),
                    'sku'               => $this->sanitizeProductText($request->input('sku', '')),
                    'brand_id'          => $request->input('brand_id') ?: '',
                    'product_type'      => $productType,
                    'type'              => $productType,
                    'unit'              => json_encode([$unitType => $unitAmount]),
                    'short_description' => $this->sanitizeProductText($request->input('short_description', '')),
                    'description'       => $this->sanitizeProductText($request->input('description', '')),
                    'shipping_required' => $productType === 'physical',
                    'virtual'           => $productType === 'digital',
                    'updated_at'        => $now,
                ]);
                break;

            case 'translations':
                $translations     = $this->buildTranslations($request);
                $availableLocales = $this->buildLang($translations);
                DB::table('products_data')->where('id', $id)->update([
                    'translations' => json_encode($translations),
                    'lang'         => json_encode($availableLocales),
                    'updated_at'   => $now,
                ]);
                break;

            case 'pricing':
                $discountPct = (float) $request->input('discount_percentage', 0);
                DB::table('products_data')->where('id', $id)->update([
                    'discount_percentage'   => (string) $discountPct,
                    'on_sale'               => $discountPct > 0,
                    'minimum_order_qty'     => (int) $request->input('minimum_order_qty', 1),
                    'max_orders_per_person' => (int) $request->input('max_orders_per_person', 0),
                    'updated_at'            => $now,
                ]);
                // Always recalculate variation prices when discount changes.
                // When discount is 0, reset sale_price and price back to regular_price.
                $vars = DB::table('product_variations')->where('product_id', $id)->get();
                foreach ($vars as $v) {
                    if ($discountPct > 0) {
                        $newSale = round((float) $v->regular_price * (1 - $discountPct / 100), 2);
                    } else {
                        $newSale = (float) $v->regular_price; // remove discount
                    }
                    DB::table('product_variations')->where('id', $v->id)->update([
                        'sale_price' => $newSale,
                        'price'      => $newSale,
                        'updated_at' => $now,
                    ]);
                }
                $this->syncProductVariationState($id);
                break;

            case 'variations':
                $hasVariations = $request->boolean('has_variations');
                [$variations, $totalStock] = $this->buildVariations($request, $hasVariations);
                if ($variations === []) {
                    throw ValidationException::withMessages(['colors' => 'Add at least one variation before saving.']);
                }
                $this->saveVariationRows($request, $id, $variations, $now, replace: true);
                DB::table('products_data')->where('id', $id)->update([
                    'has_variations' => $hasVariations,
                    'discount_percentage' => (string) $request->input('discount_percentage', 0),
                    'stock_quantity' => $totalStock,
                    'stock_status'   => $totalStock > 0 ? 'instock' : 'outofstock',
                    'updated_at'     => $now,
                ]);
                break;

            case 'attributes':
                $attributes = $this->buildAttributes($request);
                DB::table('products_data')->where('id', $id)->update([
                    'attributes' => json_encode($attributes),
                    'updated_at' => $now,
                ]);
                break;

            case 'tags':
                $tags = $this->buildTags($request);
                DB::table('products_data')->where('id', $id)->update([
                    'tags'       => json_encode($tags),
                    'updated_at' => $now,
                ]);
                break;

            case 'categories':
                DB::table('product_category')->where('product_id', $id)->delete();
                foreach (array_filter((array) $request->input('categories', [])) as $catId) {
                    DB::table('product_category')->insert(['product_id' => $id, 'category_id' => (int) $catId]);
                }
                break;

            case 'images':
                $existingImages = json_decode($product->images ?? '{}', true) ?: [];
                $imagesJson = $this->buildImagesJson($request, $existingImages);
                DB::table('products_data')->where('id', $id)->update([
                    'images'     => $imagesJson,
                    'updated_at' => $now,
                ]);
                $this->deleteReplacedProductUploads($existingImages, $imagesJson);
                break;

            case 'var_images':
                $varId = (int) $request->input('variation_id');
                $variation = DB::table('product_variations')
                    ->where('id', $varId)
                    ->where('product_id', $id)
                    ->first();
                if (! $variation) abort(404);

                $varImgs = is_string($variation->images)
                    ? (json_decode($variation->images, true) ?? [])
                    : (array) ($variation->images ?? []);

                // A file may also be used by other sizes. Detach it from this variation only.
                $this->detachedPaths = array_merge($this->detachedPaths,
                    array_values(array_intersect($varImgs, (array) $request->input('delete_images', []))));
                $varImgs = array_diff($varImgs, (array) $request->input('delete_images', []));
                $varImgs = array_merge($varImgs, $this->imageLinks($request->input('new_image_urls')));

                if ($request->hasFile('new_images')) {
                    $varAttrs  = is_string($variation->attributes)
                        ? (json_decode($variation->attributes, true) ?? [])
                        : (array) ($variation->attributes ?? []);
                    $colorName = $varAttrs['Color'] ?? 'default';
                    $folder    = 'products/variations/' . Str::slug($colorName);
                    Storage::disk('public')->makeDirectory($folder);
                    foreach ($request->file('new_images') as $file) {
                        if ($file && $file->isValid()) {
                            $varImgs[] = $this->storeImage($file, $folder, 1200, 1200);
                        }
                    }
                }

                if (count(array_unique($varImgs)) > 30) {
                    throw ValidationException::withMessages(['new_images' => 'Use at most 30 images per variation.']);
                }
                DB::table('product_variations')->where('id', $varId)->update([
                    'images'     => json_encode(array_values(array_unique($varImgs))),
                    'updated_at' => $now,
                ]);
                break;

            case 'whatsapp':
                $whatsapp = $this->buildWhatsapp($request);
                DB::table('products_data')->where('id', $id)->update([
                    'whatsapp'   => json_encode($whatsapp),
                    'updated_at' => $now,
                ]);
                break;

            case 'related':
                $relatedJson = $this->buildRelatedJson($request);
                DB::table('products_data')->where('id', $id)->update([
                    'related_ids' => $relatedJson,
                    'updated_at'  => $now,
                ]);
                break;

            case 'coupon':
                $couponId = (int) $request->input('coupon_id');
                // A seller can manage only coupons belonging to their own store.
                $coupons = DB::table('coupons')->where('vendor_id', $vendor->id)
                    ->orderBy('id')->lockForUpdate()->get(['id', 'product_ids']);
                foreach ($coupons as $c) {
                    $cpids = json_decode($c->product_ids ?? '[]', true) ?? [];
                    $cpids = array_values(array_filter(array_map('intval', $cpids), fn($p) => $p !== $id));
                    if (in_array($id, array_map('intval', json_decode($c->product_ids ?? '[]', true) ?? []))) {
                        DB::table('coupons')->where('id', $c->id)->where('vendor_id', $vendor->id)->update(['product_ids' => json_encode($cpids)]);
                    }
                }
                // Add to the selected coupon
                if ($couponId > 0) {
                    $coupon = DB::table('coupons')->where('id', $couponId)->where('vendor_id', $vendor->id)->first();
                    if ($coupon) {
                        $cpids = json_decode($coupon->product_ids ?? '[]', true) ?? [];
                        $cpids = array_values(array_map('intval', $cpids));
                        if (!in_array($id, $cpids)) $cpids[] = $id;
                        DB::table('coupons')->where('id', $couponId)->update(['product_ids' => json_encode($cpids)]);
                    }
                }
                break;
        }

        if (in_array($section, ['basic', 'pricing', 'variations'], true)) {
            $this->syncProductVariationState($id);
            app(\App\Services\ShopPriceRangeService::class)->refreshGlobal();
        }

        if (in_array($section, ['basic', 'translations', 'attributes', 'tags', 'variations'], true)) {
            $saved = DB::table('products_data')->where('id', $id)->first();
            $colors = DB::table('product_variations')->where('product_id', $id)->pluck('attributes')
                ->map(fn ($value) => implode(' ', array_filter((array) json_decode($value, true), 'is_scalar')))->implode(' ');
            $search = new Request(['name' => $saved->name, 'description' => $saved->description,
                'short_description' => $saved->short_description]);
            $text = $this->buildSearchText($search, json_decode($saved->translations ?: '[]', true) ?: [],
                json_decode($saved->attributes ?: '[]', true) ?: [], json_decode($saved->tags ?: '[]', true) ?: []);
            DB::table('products_data')->where('id', $id)->update(['search_text' => trim($text.' '.strtolower($colors))]);
        }

        return redirect()->route('vendor.products.show', $id)
            ->with('success', 'Section updated successfully.');
    }

    // ─────────────────────────────────────────────────────────────────────
    // EDIT FORM
    // ─────────────────────────────────────────────────────────────────────
    public function edit(int $id)
    {
        $vendor  = $this->vendor();
        $product = DB::table('products_data')->where('id', $id)->where('vendor_id', $vendor->id)->first();
        if (! $product) abort(404);

        $dbVariations = DB::table('product_variations')
            ->where('product_id', $id)
            ->orderByDesc('main_variation')
            ->orderBy('id')
            ->get()
            ->map(function ($v) {
                $v->attributes = is_string($v->attributes)
                    ? (json_decode($v->attributes, true) ?? [])
                    : (array) $v->attributes;
                $v->images = is_string($v->images)
                    ? (json_decode($v->images, true) ?? [])
                    : (array) ($v->images ?? []);
                return $v;
            });

        $hasVariations = (bool) $product->has_variations
            || $dbVariations->count() > 1
            || ($dbVariations->count() === 1 && ! empty($dbVariations->first()->attributes));

        $variation    = $dbVariations->first();
        $categories   = DB::table('categories2')->orderBy('parent')->orderBy('name')->get();
        $brands       = DB::table('brands')->orderBy('name')->get();
        $selectedCats = DB::table('product_category')->where('product_id', $id)->pluck('category_id')->toArray();
        $relatedIds   = json_decode($product->related_ids ?? '[]', true) ?: [];
        $relatedProds = count($relatedIds)
            ? DB::table('products_data')->whereIn('id', $relatedIds)
                ->where(fn ($query) => $query->where('vendor_id', $vendor->id)
                    ->orWhere(fn ($public) => $public->where('status', 'publish')->where('acceptance_status', 'approved')))
                ->select('id', 'name')->get()
            : collect();
        $images       = json_decode($product->images ?? '{}', true) ?: [];
        $translations = json_decode($product->translations ?? '[]', true) ?: [];
        $tags         = json_decode($product->tags ?? '[]', true) ?: [];
        $attributes   = $this->normalizeProductAttributes($product->attributes ?? '[]', $dbVariations);
        $whatsapp     = json_decode($product->whatsapp ?? '{}', true) ?: [];
        $unit         = json_decode($product->unit ?? '{}', true) ?: [];
        $unitType     = $unit ? array_key_first($unit) : 'piece';
        $unitAmount   = $unit ? ($unit[$unitType] ?? 1) : 1;
        $whatsappData = $whatsapp['whatsapp'] ?? [];

        return view('web.vendor.products.create', compact(
            'product', 'variation', 'dbVariations', 'hasVariations',
            'categories', 'brands',
            'selectedCats', 'relatedIds', 'relatedProds', 'images',
            'translations', 'tags', 'attributes', 'whatsappData',
            'unitType', 'unitAmount'
        ));
    }

    // ─────────────────────────────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────────────────────────────
    public function update(Request $request, int $id)
    {
        return $this->persistProduct(fn () => $this->updateProduct($request, $id));
    }

    private function updateProduct(Request $request, int $id)
    {
        $vendor  = $this->vendor();
        $product = DB::table('products_data')->where('id', $id)->where('vendor_id', $vendor->id)->lockForUpdate()->first();
        if (! $product) abort(404);

        $hasVariations = $request->boolean('has_variations');
        $this->validateProductInput($request, $id);

        $existingImages = json_decode($product->images ?? '{}', true) ?: [];
        $imagesJson  = $this->buildImagesJson($request, $existingImages);
        $relatedJson = $this->buildRelatedJson($request);

        $now = now();
        [$variations, $totalStock] = $this->buildVariations($request, $hasVariations);
        if ($hasVariations && $variations === []) {
            throw ValidationException::withMessages(['colors' => 'Add at least one size for every variation before saving.']);
        }

        $translations       = $this->buildTranslations($request);
        $availableLocales   = $this->buildLang($translations);
        $tags               = $this->buildTags($request);
        $attributes         = $this->buildAttributes($request);
        $whatsapp           = $this->buildWhatsapp($request);
        $searchText         = $this->buildSearchText($request, $translations, $attributes, $tags);

        $discountPct = (float) $request->input('discount_percentage', 0);

        $unitType   = $request->input('unit', 'piece');
        $unitAmount = (float) $request->input('unit_amount', 1);
        $unitJson   = json_encode([$unitType => $unitAmount]);

        $productType = $request->input('product_type', 'physical');

        DB::table('products_data')->where('id', $id)->update([
            'name'                 => $this->sanitizeProductText($request->input('name')),
            'short_description'    => $this->sanitizeProductText($request->input('short_description', '')),
            'description'          => $this->sanitizeProductText($request->input('description', '')),
            'sku'                  => $this->sanitizeProductText($request->input('sku', '')),
            'unit'                 => $unitJson,
            'brand_id'             => $request->input('brand_id') ?: '',
            'status'               => $request->input('status'),
            'images'               => $imagesJson,
            'related_ids'          => $relatedJson,
            'stock_quantity'       => $totalStock,
            'stock_status'         => $totalStock > 0 ? 'instock' : 'outofstock',
            'has_variations'       => $hasVariations,
            'has_options'          => $hasVariations || count($attributes) > 0,
            'discount_percentage'  => (string) $discountPct,
            'translations'         => json_encode($translations),
            'lang'                 => json_encode($availableLocales),
            'tags'                 => json_encode($tags),
            'attributes'           => json_encode($attributes),
            'whatsapp'             => json_encode($whatsapp),
            'search_text'          => $searchText,
            'product_type'         => $productType,
            'type'                 => $productType,
            'minimum_order_qty'    => (int) $request->input('minimum_order_qty', 1),
            'max_orders_per_person'=> (int) $request->input('max_orders_per_person', 0),
            'shipping_required'    => $productType === 'physical',
            'virtual'              => $productType === 'digital',
            'on_sale'              => collect($variations)->contains(fn ($v) => $v['price'] < $v['regular_price']),
            'button_mode'          => in_array($request->input('button_mode'), ['both','cart_only','details_only']) ? $request->input('button_mode') : 'both',
            'updated_at'           => $now,
        ]);

        DB::table('product_category')->where('product_id', $id)->delete();
        foreach (array_filter((array) $request->input('categories', [])) as $catId) {
            DB::table('product_category')->insert(['product_id' => $id, 'category_id' => (int) $catId]);
        }

        $this->saveVariationRows($request, $id, $variations, $now, replace: true);
        $this->deleteReplacedProductUploads($existingImages, $imagesJson);

        app(\App\Services\ShopPriceRangeService::class)->refreshGlobal();

        if ($request->input('save_action') === 'save_and_view') {
            return redirect()->route('vendor.products.preview', $id);
        }

        return redirect()->route('vendor.products.edit', $id)
            ->with('success', 'Product updated successfully.');
    }

    // ─────────────────────────────────────────────────────────────────────
    // DESTROY
    // ─────────────────────────────────────────────────────────────────────
    public function destroy(int $id)
    {
        return $this->persistProduct(fn () => $this->destroyProduct($id));
    }

    private function destroyProduct(int $id)
    {
        $vendor  = $this->vendor();
        $product = DB::table('products_data')->where('id', $id)->where('vendor_id', $vendor->id)->lockForUpdate()->first();
        if (! $product) abort(404);

        $this->deleteReplacedProductUploads(json_decode($product->images ?? '{}', true) ?: [], '{}');
        foreach (DB::table('product_variations')->where('product_id', $id)->pluck('images') as $images) {
            $this->detachedPaths = array_merge($this->detachedPaths, array_filter((array) json_decode($images ?: '[]', true), 'is_string'));
        }
        DB::table('product_variations')->where('product_id', $id)->delete();
        DB::table('product_category')->where('product_id', $id)->delete();
        DB::table('products_data')->where('id', $id)->delete();
        app(\App\Services\ShopPriceRangeService::class)->refreshGlobal();

        return back()->with('success', 'Product deleted.');
    }

    // ─────────────────────────────────────────────────────────────────────
    // SEARCH JSON (for related products autocomplete)
    // ─────────────────────────────────────────────────────────────────────
    public function searchJson(Request $request)
    {
        $vendor  = $this->vendor();
        $q       = $request->input('q', '');
        $exclude = (int) $request->input('exclude', 0);

        $results = DB::table('products_data')
            ->where('vendor_id', $vendor->id)
            ->where('name', 'ilike', '%' . $q . '%')
            ->when($exclude, fn($qb) => $qb->where('id', '!=', $exclude))
            ->select('id', 'name')
            ->limit(10)
            ->get();

        return response()->json($results);
    }

    // ─────────────────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ─────────────────────────────────────────────────────────────────────

    /**
     * The size chips build price_map keys in the browser. Reuse those keys
     * when a client omits the parallel sizes[] fields during form submission.
     */
    private function syncVariationSizes(Request $request): void
    {
        $colors = (array) $request->input('colors', []);
        foreach ($colors as &$color) {
            if (! is_array($color)) {
                continue;
            }

            $sizes = array_values(array_filter(array_map(
                fn ($size) => trim((string) $size),
                (array) ($color['sizes'] ?? [])
            ), fn ($size) => $size !== ''));

            if ($sizes === []) {
                $sizes = array_values(array_filter(array_map(
                    fn ($size) => trim((string) $size),
                    array_keys((array) ($color['price_map'] ?? []))
                ), fn ($size) => $size !== ''));
            }

            $priceMap = (array) ($color['price_map'] ?? []);
            foreach ($sizes as $size) {
                if (! array_key_exists($size, $priceMap)) {
                    $priceMap[$size] = '';
                }
            }

            $color['sizes'] = $sizes;
            $color['price_map'] = $priceMap;
        }
        unset($color);

        $request->merge(['colors' => $colors]);
    }

    private function validateProductInput(Request $request, ?int $productId = null, ?string $section = null): void
    {
        $input = $request->all();
        foreach (['name', 'description', 'short_description', 'sku', 'unit', 'tags_input', 'whatsapp_number'] as $field) {
            if (isset($input[$field]) && is_string($input[$field])) {
                $input[$field] = $this->sanitizeProductText($input[$field]);
            }
        }
        foreach (['translations' => ['name', 'description', 'short_description'], 'prod_attributes' => ['name', 'values'],
            'colors' => ['name', 'attribute_name']] as $group => $fields) {
            if (! is_array($input[$group] ?? null)) continue;
            foreach ($input[$group] as &$entry) {
                if (! is_array($entry)) continue;
                foreach ($fields as $field) {
                    if (isset($entry[$field]) && is_string($entry[$field])) {
                        $entry[$field] = $this->sanitizeProductText($entry[$field]);
                    }
                }
            }
            unset($entry);
        }
        foreach (['unit' => 'piece', 'unit_amount' => 1, 'product_type' => 'physical',
            'minimum_order_qty' => 1, 'max_orders_per_person' => 0, 'discount_percentage' => 0,
            'stock_status' => 'instock', 'variation_status' => 'publish'] as $field => $default) {
            if (! isset($input[$field]) || $input[$field] === '') $input[$field] = $default;
        }
        $request->merge($input);

        $files = [];
        $uploadedFiles = $request->allFiles();
        array_walk_recursive($uploadedFiles, function ($file) use (&$files) {
            if ($file instanceof \Illuminate\Http\UploadedFile) $files[] = $file;
        });
        $uploadBytes = array_sum(array_map(fn ($file) => $file->getSize(), $files));
        if (count($files) > 30 || $uploadBytes > 7 * 1024 * 1024) {
            throw ValidationException::withMessages(['images' => 'Upload at most 30 files and 7 MB in total per save.']);
        }

        if ($section === null || $section === 'variations') {
            // Check shape before normalization, so nested values return 422 instead of a PHP error.
            $request->validate([
                'has_variations' => 'nullable|boolean',
                'colors' => 'nullable|array|max:50',
                'colors.*' => 'array',
                'colors.*.sizes' => 'nullable|array|max:50',
                'colors.*.sizes.*' => 'string|max:25',
                'colors.*.price_map' => 'nullable|array|max:50',
                'colors.*.stock' => 'nullable|array|max:50',
                'colors.*.sale_price_map' => 'nullable|array|max:50',
                'colors.*.model_number_map' => 'nullable|array|max:50',
            ]);
            if ($request->boolean('has_variations')) $this->syncVariationSizes($request);
        }

        $rules = $this->validationRules($request->boolean('has_variations'));
        $sectionFields = [
            'basic' => ['name', 'status', 'sku', 'brand_id', 'product_type', 'unit', 'unit_amount', 'short_description', 'description'],
            'translations' => ['translations'], 'pricing' => ['discount_percentage', 'minimum_order_qty', 'max_orders_per_person'],
            'variations' => ['has_variations', 'colors', 'regular_price', 'sale_price', 'stock_quantity', 'stock_status',
                'variation_status', 'discount_percentage', 'variation_images', 'variation_image_urls'],
            'attributes' => ['prod_attributes'], 'tags' => ['tags_input'], 'categories' => ['categories'],
            'images' => array_keys($this->productImageRules()), 'whatsapp' => ['whatsapp_available', 'whatsapp_number'],
            'related' => ['related_ids'], 'var_images' => [], 'coupon' => [],
        ];
        if ($section !== null) {
            $fields = $sectionFields[$section];
            $rules = array_filter($rules, fn ($key) => in_array(Str::before($key, '.'), $fields, true), ARRAY_FILTER_USE_KEY);
        }
        if ($section === null || $section === 'variations') {
            $rules['colors.*.existing_variations.*'] = [
                'bail', 'integer', Rule::exists('product_variations', 'id')->where('product_id', $productId ?? 0),
            ];
        }
        if ($section === 'var_images') {
            $rules = [
                'variation_id' => ['required', 'integer', Rule::exists('product_variations', 'id')->where('product_id', $productId)],
                'new_images' => 'nullable|array|max:30', 'new_images.*' => $this->imageUploadRules(),
                'new_image_urls' => $this->imageLinkRules(multiple: true),
                'delete_images' => 'nullable|array|max:30', 'delete_images.*' => 'string|max:2048',
            ];
        }
        if ($section === 'coupon') {
            $vendorId = $this->vendor()->id;
            $rules = ['coupon_id' => ['bail', 'nullable', 'integer', 'min:0', function ($attribute, $value, $fail) use ($vendorId) {
                if ((int) $value > 0 && ! DB::table('coupons')->where('id', $value)->where('vendor_id', $vendorId)->exists()) {
                    $fail('Select a coupon belonging to your store.');
                }
            }]];
        }

        $validator = Validator::make($request->all(), $rules);
        $validator->after(function ($validator) use ($request, $productId, $section) {
            if ($validator->errors()->isNotEmpty()) return;
            if ($section === null || $section === 'variations') {
                $optionCount = 0;
                $stock = $request->boolean('has_variations') ? 0 : (int) $request->input('stock_quantity', 0);
                foreach ((array) $request->input('colors', []) as $color) {
                    if (! $request->boolean('has_variations')) break;
                    $sizes = $color['sizes'];
                    $optionCount += count($sizes);
                    if (count(array_unique($sizes)) !== count($sizes)) {
                        $validator->errors()->add('colors', 'Remove duplicate sizes within each option.');
                    }
                    foreach ($sizes as $size) {
                        $stock += (int) ($color['stock'][$size] ?? 0);
                    }
                }
                if (!$request->boolean('has_variations')) {
                    if ($request->filled('sale_price') && (float) $request->input('sale_price') > (float) $request->input('regular_price')) {
                        $validator->errors()->add('sale_price', 'The sale price cannot exceed the regular price.');
                    }
                } else {
                    foreach ((array) $request->input('colors', []) as $index => $color) {
                        foreach ($color['sizes'] as $size) {
                            $regular = (float) $color['price_map'][$size];
                            foreach (['sale_price_map.'.$size => $color['sale_price_map'][$size] ?? null,
                                'sale_price' => $color['sale_price'] ?? null] as $field => $sale) {
                                if ($sale !== null && $sale !== '' && (float) $sale > $regular) {
                                    $validator->errors()->add('colors.'.$index.'.'.$field,
                                        'The sale price cannot exceed the regular price for '.$size.'.');
                                }
                            }
                        }
                    }
                }
                if ($optionCount > 500 || $stock > 2147483647) {
                    $validator->errors()->add('colors', 'Use at most 500 variations and a total stock below 2,147,483,648.');
                }
            }
            $variations = ($section === null || $section === 'variations')
                ? $this->buildVariations($request, $request->boolean('has_variations'))[0]
                : DB::table('product_variations')->where('product_id', $productId)->get();
            foreach (app(\App\Services\Catalog\ProductPublicationValidator::class)->variationFailures($variations) as $failure) {
                $validator->errors()->add('colors', $failure.' Correct the Variations section before saving.');
            }
            if ($section === null || in_array($section, ['variations', 'pricing'], true)) {
                $publishing = $section === null ? $request->input('status') === 'publish'
                    : DB::table('products_data')->where('id', $productId)->value('status') === 'publish';
                foreach ($variations as $index => $variation) {
                    $row = (object) $variation;
                    $price = $section === 'pricing'
                        ? round((float) $row->regular_price * (1 - (float) $request->input('discount_percentage', 0) / 100), 2)
                        : round((float) $row->price, 2);
                    if (($publishing || (float) $row->regular_price > 0) && $price < 0.01) {
                        $field = $section === 'pricing' ? 'discount_percentage'
                            : ($request->boolean('has_variations') ? 'colors' : 'regular_price');
                        $validator->errors()->add($field,
                            'The final price for variation '.($index + 1).' must be at least 0.01 EGP. Increase the price or reduce the discount.');
                    }
                }
            }
            if ($section === null || $section === 'pricing') {
                $min = (int) $request->input('minimum_order_qty', 1);
                $max = (int) $request->input('max_orders_per_person', 0);
                if ($max > 0 && $max < $min) {
                    $validator->errors()->add('max_orders_per_person', 'The maximum quantity must be at least the minimum quantity.');
                }
            }
            if (($section === null || $section === 'related') && $request->filled('related_ids')) {
                $raw = $request->input('related_ids');
                if (! preg_match('/^\s*\d+(?:\s*,\s*\d+)*\s*$/D', $raw)) {
                    $validator->errors()->add('related_ids', 'Select valid related products.');
                    return;
                }
                $ids = array_unique(array_map('intval', explode(',', $raw)));
                $allowed = DB::table('products_data')->whereIn('id', $ids)
                    ->where(fn ($query) => $query->where('vendor_id', $this->vendor()->id)
                        ->orWhere(fn ($public) => $public->where('status', 'publish')->where('acceptance_status', 'approved')))
                    ->when($productId, fn ($query) => $query->where('id', '!=', $productId))->count();
                if (count($ids) > 30 || $allowed !== count($ids)) {
                    $validator->errors()->add('related_ids', 'Select up to 30 products you own or that are publicly available.');
                }
            }
        });
        $validator->validate();
    }

    private function imageUploadRules(): array
    {
        return ['bail', 'nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120',
            'dimensions:max_width=8000,max_height=8000',
            function ($attribute, $file, $fail) {
                $dimensions = @getimagesize($file->getRealPath());
                if (! $dimensions || $dimensions[0] * $dimensions[1] > 20000000) {
                    $fail('Use an image up to 20 megapixels.');
                }
            }];
    }

    private function validationRules(bool $hasVariations): array
    {
        $base = [
            'has_variations' => 'nullable|boolean',
            'button_mode' => 'nullable|in:both,cart_only,details_only',
            'stock_status' => 'nullable|in:instock,outofstock,onbackorder',
            'variation_status' => 'nullable|in:publish,draft',
            'name'                  => 'required|string|max:255',
            'save_action'           => 'nullable|in:save,save_and_view,save_preview',
            'status'                => 'required|in:publish,draft',
            'short_description'     => 'nullable|string|max:1000',
            'description'           => 'nullable|string|max:65535',
            'sku'                   => 'nullable|string|max:100',
            'unit'                  => 'nullable|string|max:50',
            'unit_amount'           => 'nullable|numeric|min:0.01|max:999999',
            'brand_id'              => 'nullable|integer|exists:brands,id',
            'categories'            => 'nullable|array|max:100',
            'categories.*'          => 'integer|distinct|exists:categories2,id',
            'related_ids'           => 'nullable|string|max:2048',
            'product_type'          => 'nullable|in:physical,digital',
            'discount_percentage'   => 'nullable|numeric|min:0|max:80.99',
            'minimum_order_qty'     => 'nullable|integer|min:1|max:100',
            'max_orders_per_person' => 'nullable|integer|min:0|max:100',
            'whatsapp_available'    => 'nullable|boolean',
            'whatsapp_number'       => 'nullable|string|max:20',
            // Translations
            'translations'          => 'nullable|array|max:5',
            'translations.*' => 'array',
            'translations.*.locale' => 'required_with:translations|string|distinct|in:ar,fr,de,es,it',
            'translations.*.name'   => 'required_with:translations|string|max:255',
            'translations.*.description' => 'nullable|string|max:65535',
            'translations.*.short_description' => 'nullable|string|max:1000',
            // Attributes
            'prod_attributes'             => 'nullable|array|max:50',
            'prod_attributes.*' => 'array',
            'prod_attributes.*.name'      => 'required_with:prod_attributes|string|max:100',
            'prod_attributes.*.values'    => 'required_with:prod_attributes|string|max:500',
            // Tags
            'tags_input'            => 'nullable|string|max:500',
        ];
        $base += $this->productImageRules();

        if (! $hasVariations) {
            $base['regular_price']  = 'required|numeric|min:0|max:99999999.99';
            $base['sale_price']     = 'nullable|numeric|min:0|max:99999999.99';
            $base['stock_quantity'] = 'required|integer|min:0|max:2147483647';
        } else {
            $base['colors']                          = 'required|array|min:1|max:50';
            $base['colors.*.type']                   = 'required|in:color,attribute';
            $base['colors.*.name']                   = 'required_if:colors.*.type,attribute|nullable|string|max:100';
            $base['colors.*.color_code']             = 'required_if:colors.*.type,color|nullable|regex:/^#[0-9a-fA-F]{6}$/';
            $base['colors.*.attribute_name']         = 'required_if:colors.*.type,attribute|nullable|string|max:50|not_in:Color,color,Size,size|regex:/^[^:_]+$/';
            $base['colors.*.main_variation']         = 'nullable|boolean';
            $base['colors.*.sizes']                  = 'required|array|min:1|max:50';
            $base['colors.*.sizes.*']                = 'string|max:25';
            $base['colors.*.stock']                  = 'nullable|array';
            $base['colors.*.stock.*']                = 'integer|min:0|max:2147483647';
            $base['colors.*.price_map']              = 'required|array';
            $base['colors.*.price_map.*']            = 'required|numeric|min:0.01|max:99999999.99';
            $base['colors.*.model_number_map']        = 'nullable|array';
            $base['colors.*.model_number_map.*']      = 'nullable|string|max:120';
            $base['colors.*.sale_price_map']         = 'nullable|array';
            $base['colors.*.sale_price_map.*']       = 'nullable|numeric|min:0|max:99999999.99';
            $base['colors.*.regular_price']          = 'nullable|numeric|min:0|max:99999999.99';
            $base['colors.*.sale_price']             = 'nullable|numeric|min:0|max:99999999.99';
            $base['colors.*.status_map'] = 'nullable|array|max:50';
            $base['colors.*.status_map.*'] = 'in:publish,draft';
            $base['colors.*.stock_status_map'] = 'nullable|array|max:50';
            $base['colors.*.stock_status_map.*'] = 'in:instock,outofstock,onbackorder';
            $base += $this->variationImageRules();
        }

        return $base;
    }

    /**
     * Build variations from the Color+Sizes+price_map structure.
     * Returns [array of DB rows, total stock].
     *
     * Price priority (highest to lowest):
     *   1. Global discount_percentage (applies to all variations)
     *   2. Per-size sale_price_map[size] (if < regular price)
     *   3. Color-level sale_price override (if < regular price)
     *   4. No discount — effective price = regular price
     */
    private function buildVariations(Request $request, bool $hasVariations): array
    {
        $rows       = [];
        $totalStock = 0;

        if (! $hasVariations) {
            $regularPrice   = (float) $request->input('regular_price', 0);
            $discountPct    = (float) $request->input('discount_percentage', 0);
            $salePriceInput = $request->filled('sale_price') ? (float) $request->input('sale_price') : null;

            if ($discountPct > 0) {
                $salePrice = round($regularPrice * (1 - $discountPct / 100), 2);
            } elseif ($salePriceInput !== null && $salePriceInput > 0 && $salePriceInput < $regularPrice) {
                $salePrice = round($salePriceInput, 2);
            } else {
                $salePrice = $regularPrice;
            }

            $price      = $salePrice < $regularPrice ? $salePrice : $regularPrice;
            $stock      = (int) $request->input('stock_quantity', 0);
            $totalStock = $stock;

            $rows[] = [
                '_option_index'  => null,
                'attributes'     => '{}',
                'price'          => $price,
                'regular_price'  => $regularPrice,
                'sale_price'     => $salePrice,
                'stock_quantity' => $stock,
                'stock_status'   => $this->normalizedStockStatus($request->input('stock_status', 'instock'), $stock),
                'status'         => $request->input('variation_status', 'publish'),
            ];

            return [$rows, $totalStock];
        }

        // Variable product: Color + Sizes structure
        $colorsInput = (array) $request->input('colors', []);
        $discountPct = (float) $request->input('discount_percentage', 0);
        $optionNumber = 0;

        foreach ($colorsInput as $colorIndex => $colorData) {
            $optionNumber++;
            $variationType = ($colorData['type'] ?? 'color') === 'attribute' ? 'attribute' : 'color';
            $optionName = trim($this->sanitizeProductText($colorData['name'] ?? ''));

            if ($variationType === 'color') {
                $optionName = $optionName !== '' ? $optionName : 'Color '.$optionNumber;
                $attributeName = 'Color';
                $colorCode = strtoupper(trim((string)($colorData['color_code'] ?? '')));
                if (! preg_match('/^#[0-9A-F]{6}$/', $colorCode)) {
                    $colorCode = '#999999';
                }
            } else {
                if ($optionName === '') continue;
                $attributeName = trim($this->sanitizeProductText($colorData['attribute_name'] ?? ''));
                if (! $attributeName || in_array(strtolower($attributeName), ['color', 'size'], true)) continue;
                $colorCode = null;
            }

            $priceMap          = (array) ($colorData['price_map'] ?? []);
            $modelNumberMap    = (array) ($colorData['model_number_map'] ?? []);
            $salePriceMapInput = (array) ($colorData['sale_price_map'] ?? []);
            $sizesRaw          = array_filter(array_map(fn ($size) => $this->sanitizeProductText($size),
                (array) ($colorData['sizes'] ?? [])), fn ($size) => $size !== '');
            // Fall back to price_map keys if no sizes were submitted.
            $sizes             = count($sizesRaw) > 0
                ? array_values($sizesRaw)
                : array_values(array_filter(array_map(fn ($size) => $this->sanitizeProductText($size),
                    array_keys($priceMap)), fn ($size) => $size !== ''));
            $stockMap          = (array) ($colorData['stock'] ?? []);
            $fallbackRegular   = (float) ($colorData['regular_price'] ?? 0);
            $colorSaleOverride = isset($colorData['sale_price']) && $colorData['sale_price'] !== '' && (float)$colorData['sale_price'] > 0
                ? (float) $colorData['sale_price']
                : null;

            foreach ($sizes as $size) {
                if ($size === '') continue;

                $regularPriceForSize = isset($priceMap[$size]) && $priceMap[$size] !== ''
                    ? (float) $priceMap[$size]
                    : $fallbackRegular;

                // Priority: global discount % > per-size sale price > color-level sale price > no discount
                if ($discountPct > 0) {
                    $salePriceForSize = round($regularPriceForSize * (1 - $discountPct / 100), 2);
                } elseif (
                    isset($salePriceMapInput[$size]) &&
                    $salePriceMapInput[$size] !== '' &&
                    (float) $salePriceMapInput[$size] > 0 &&
                    (float) $salePriceMapInput[$size] < $regularPriceForSize
                ) {
                    $salePriceForSize = round((float) $salePriceMapInput[$size], 2);
                } elseif ($colorSaleOverride !== null && $colorSaleOverride < $regularPriceForSize) {
                    $salePriceForSize = round($colorSaleOverride, 2);
                } else {
                    $salePriceForSize = $regularPriceForSize; // no discount
                }

                $price        = $salePriceForSize < $regularPriceForSize ? $salePriceForSize : $regularPriceForSize;
                $stockForSize    = isset($stockMap[$size]) ? max(0, (int) $stockMap[$size]) : 0;
                $totalStock     += $stockForSize;
                $stockStatusMap  = (array) ($colorData['stock_status_map'] ?? []);
                $statusMap       = (array) ($colorData['status_map'] ?? []);

                $attributes = [$attributeName => $optionName];
                if ($size !== 'Default') {
                    $attributes['Size'] = $size;
                }
                if ($colorCode !== null) {
                    $attributes['_color_code'] = $colorCode;
                }

                $rows[] = [
                    '_option_index'  => $colorIndex,
                    '_size'          => $size,
                    'attributes'     => json_encode($attributes),
                    'model_number'   => trim((string) ($modelNumberMap[$size] ?? '')) ?: null,
                    'price'          => $price,
                    'regular_price'  => $regularPriceForSize,
                    'sale_price'     => $salePriceForSize,
                    'stock_quantity' => $stockForSize,
                    'stock_status'   => $this->normalizedStockStatus($stockStatusMap[$size] ?? 'instock', $stockForSize),
                    'status'         => $statusMap[$size] ?? 'publish',
                ];
            }
        }

        return [$rows, $totalStock];
    }

    private function normalizedStockStatus(string $status, int $stock): string
    {
        return $status === 'instock' && $stock === 0 ? 'outofstock' : $status;
    }

    private function syncProductVariationState(int $productId): void
    {
        $rows = DB::table('product_variations')->where('product_id', $productId)->get();
        $inStock = $rows->contains(fn ($v) => $v->status === 'publish'
            && $v->stock_status === 'instock' && (int) $v->stock_quantity > 0);
        $backorder = $rows->contains(fn ($v) => $v->status === 'publish' && $v->stock_status === 'onbackorder');
        DB::table('products_data')->where('id', $productId)->update([
            'stock_quantity' => $rows->sum('stock_quantity'),
            'stock_status' => $inStock ? 'instock' : ($backorder ? 'onbackorder' : 'outofstock'),
            'on_sale' => $rows->contains(fn ($v) => (float) $v->price < (float) $v->regular_price),
        ]);
    }

    private function buildTranslations(Request $request): array
    {
        $raw = (array) $request->input('translations', []);
        $result = [];
        foreach ($raw as $tr) {
            $locale = strtolower(trim($tr['locale'] ?? ''));
            $name   = $this->sanitizeProductText($tr['name'] ?? '');
            if (! $locale || ! $name) continue;
            $result[] = [
                'locale'      => $locale,
                'name'        => $name,
                'description' => $this->sanitizeProductText($tr['description'] ?? ''),
                'short_description' => $this->sanitizeProductText($tr['short_description'] ?? ''),
            ];
        }
        return $result;
    }

    private function buildLang(array $translations): array
    {
        $locales = ['en'];
        foreach ($translations as $tr) {
            $locale = $tr['locale'] ?? '';
            if ($locale && ! in_array($locale, $locales)) {
                $locales[] = $locale;
            }
        }
        return $locales;
    }

    private function buildTags(Request $request): array
    {
        $raw = $this->sanitizeProductText($request->input('tags_input', ''));
        if (! $raw) return [];
        return array_values(array_filter(array_map(fn ($tag) => $this->sanitizeProductText($tag), explode(',', $raw))));
    }

    private function buildAttributes(Request $request): array
    {
        $raw = (array) $request->input('prod_attributes', []);
        $result = [];
        foreach ($raw as $attr) {
            $name   = $this->sanitizeProductText($attr['name'] ?? '');
            $values = $this->sanitizeProductText($attr['values'] ?? '');
            if (! $name || ! $values) continue;
            $result[] = [
                'name'   => $name,
                'values' => array_values(array_filter(array_map(fn ($value) => $this->sanitizeProductText($value), explode(',', $values)))),
            ];
        }
        return $result;
    }

    private function buildWhatsapp(Request $request): array
    {
        $available = $request->boolean('whatsapp_available');
        $number    = $this->sanitizeProductText($request->input('whatsapp_number', ''));
        return [
            'whatsapp' => [
                'available' => $available,
                'number'    => $available ? $number : null,
            ],
        ];
    }

    private function buildSearchText(Request $request, array $translations, array $attributes, array $tags): string
    {
        $parts = [];
        $parts[] = $this->sanitizeProductText($request->input('name', ''));
        $parts[] = $this->sanitizeProductText($request->input('description', ''));
        $parts[] = $this->sanitizeProductText($request->input('short_description', ''));
        $parts[] = implode(' ', $tags);

        foreach ($translations as $tr) {
            $parts[] = $tr['name'] ?? '';
            $parts[] = $tr['description'] ?? '';
        }

        foreach ($attributes as $attr) {
            $parts[] = strtolower($attr['name'] ?? '');
            foreach ((array) ($attr['values'] ?? []) as $val) {
                $parts[] = strtolower(trim($val));
            }
        }

        // Add color/size from variations
        foreach ($request->boolean('has_variations') ? (array) $request->input('colors', []) : [] as $color) {
            $parts[] = strtolower($this->sanitizeProductText($color['name'] ?? ''));
            foreach ((array) ($color['sizes'] ?? []) as $size) {
                $parts[] = strtolower($this->sanitizeProductText($size));
            }
        }

        $text = implode(' ', array_filter($parts));
        $text = preg_replace('/\s+/', ' ', $text);
        return strtolower(trim($text));
    }

    /**
     * Product fields are plain text in the current product forms. Removing markup at the
     * persistence boundary prevents stored markup from reaching future views or JS consumers.
     */
    private function sanitizeProductText(mixed $value): string
    {
        return trim(strip_tags((string) $value));
    }

    private function buildRelatedJson(Request $request): string
    {
        $raw = $request->input('related_ids', '');
        $arr = array_filter(array_map('intval', explode(',', $raw)));
        return count($arr) ? json_encode(array_values($arr)) : '[]';
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base ?: 'product';
        if (! DB::table('products_data')->where('slug', $slug)->exists()) return $slug;
        $i = 2;
        while (DB::table('products_data')->where('slug', $slug . '-' . $i)->exists()) $i++;
        return $slug . '-' . $i;
    }

    private function productImageRules(): array
    {
        $upload = $this->imageUploadRules();

        return [
            'thumbnail' => $upload,
            'thumbnail_url' => [...$this->imageLinkRules(), 'prohibits:thumbnail'],
            'other_images' => 'nullable|array|max:30',
            'other_images.*' => $upload,
            'other_image_urls' => $this->imageLinkRules(multiple: true),
            'natural_images' => 'nullable|array|max:30',
            'natural_images.*' => $upload,
            'natural_image_urls' => $this->imageLinkRules(multiple: true),
            'delete_thumbnail' => 'nullable|boolean',
            'delete_other_images' => 'nullable|array',
            'delete_other_images.*' => 'string|max:2048',
            'delete_natural_images' => 'nullable|array',
            'delete_natural_images.*' => 'string|max:2048',
        ];
    }

    private function variationImageRules(): array
    {
        return [
            'variation_images' => 'nullable|array|max:50',
            'variation_images.*' => 'array|max:30',
            'variation_images.*.*' => $this->imageUploadRules(),
            'variation_image_urls' => 'nullable|array|max:50',
            'variation_image_urls.*' => $this->imageLinkRules(multiple: true),
            'colors.*.existing_images' => 'nullable|array|max:30',
            'colors.*.existing_images.*' => 'string|max:2048',
            'colors.*.existing_variations' => 'nullable|array|max:50',
            'colors.*.existing_variations.*' => 'integer',
            'colors.*.retain_existing_images' => 'nullable|boolean',
        ];
    }

    private function imageLinkRules(bool $multiple = false): array
    {
        return [
            'bail', 'nullable', 'string', $multiple ? 'max:65535' : 'max:2048',
            function ($attribute, string $value, $fail) use ($multiple): void {
                $links = $multiple ? $this->imageLinks($value) : [$value];
                if (count($links) > 30) {
                    $fail('Use at most 30 image links.');
                    return;
                }
                foreach ($links as $link) {
                    $parts = filter_var($link, FILTER_VALIDATE_URL) ? parse_url($link) : [];
                    $host = trim(strtolower($parts['host'] ?? ''), '[].');
                    $publicHost = filter_var($host, FILTER_VALIDATE_IP)
                        ? filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
                        : str_contains($host, '.') && !str_ends_with($host, '.localhost') && !str_ends_with($host, '.local');
                    if (strlen($link) > 2048 || strtolower($parts['scheme'] ?? '') !== 'https'
                        || !$publicHost || isset($parts['user']) || isset($parts['pass'])) {
                        $fail($multiple ? 'Enter one public HTTPS image link per line.' : 'Enter a public HTTPS image link.');
                        return;
                    }
                }
            },
        ];
    }

    private function imageLinks(?string $value): array
    {
        return array_values(array_filter(array_map(
            fn ($line) => preg_replace('/^https:/i', 'https:', trim($line)),
            preg_split('/\R/', $value ?? '')
        )));
    }

    private function saveVariationRows(Request $request, int $productId, array $variations, $now, bool $replace = false): void
    {
        $existing = $replace ? DB::table('product_variations')->where('product_id', $productId)->get() : collect();
        foreach ($existing as $row) {
            foreach ((array) json_decode($row->images ?? '[]', true) as $path) {
                if (is_string($path)) $this->detachedPaths[] = $path;
            }
        }
        $byId = $existing->keyBy('id');
        $byAttributes = $existing->keyBy(fn ($row) => $this->variationImageKey($row->attributes));
        $colors = (array) $request->input('colors', []);
        $links = (array) $request->input('variation_image_urls', []);
        $files = (array) $request->file('variation_images', []);
        $added = [];
        $rows = [];

        foreach ($variations as $i => $variation) {
            $index = $variation['_option_index'];
            $size = $variation['_size'] ?? null;
            $option = $index === null ? [] : ($colors[$index] ?? []);
            $source = $byId->get($option['existing_variations'][$size] ?? null)
                ?? $byAttributes->get($this->variationImageKey($variation['attributes']));
            $current = array_filter((array) json_decode($source->images ?? '[]', true), 'is_string');

            if (!empty($option['retain_existing_images']) || isset($option['existing_images'])) {
                $current = array_intersect($current, $option['existing_images'] ?? []);
            }
            if ($index !== null && ! isset($added[$index])) {
                $folder = 'products/variations/' . (Str::slug((string) ($option['name'] ?? '')) ?: 'option');
                $added[$index] = $this->collectImages($files[$index] ?? [], $links[$index] ?? null, $folder);
            }
            unset($variation['_option_index'], $variation['_size']);
            $imagePaths = array_values(array_unique(array_merge($current, $added[$index] ?? [])));
            if (count($imagePaths) > 30) {
                throw ValidationException::withMessages(['variation_images' => 'Use at most 30 images per variation.']);
            }
            $rows[] = array_merge($variation, [
                'product_id' => $productId,
                'main_variation' => $i === 0,
                'images' => json_encode($imagePaths),
                'id' => $source->id ?? null,
                'created_at' => $source->created_at ?? $now,
                'updated_at' => $now,
            ]);
        }

        DB::transaction(function () use ($replace, $productId, $rows): void {
            $kept = [];
            foreach ($rows as $row) {
                $rowId = $row['id'];
                unset($row['id']);
                if ($rowId !== null) {
                    if (in_array($rowId, $kept, true)) {
                        throw ValidationException::withMessages(['colors' => 'Each existing variation may be used only once.']);
                    }
                    DB::table('product_variations')->where('product_id', $productId)->where('id', $rowId)->update($row);
                    $kept[] = $rowId;
                } else {
                    $kept[] = DB::table('product_variations')->insertGetId($row);
                }
            }
            if ($replace) DB::table('product_variations')->where('product_id', $productId)->whereNotIn('id', $kept)->delete();
        });
        $this->syncProductVariationState($productId);
    }

    private function variationImageKey(?string $attributes): string
    {
        $attributes = (array) json_decode($attributes ?? '{}', true);
        unset($attributes['_color_code']);
        ksort($attributes);

        return json_encode($attributes);
    }

    private function collectImages(array $files, ?string $links, string $folder): array
    {
        $paths = [];
        foreach ($files as $file) {
            if ($file && $file->isValid()) {
                $paths[] = $this->storeImage($file, $folder, 1200, 1200);
            }
        }

        return array_merge($paths, $this->imageLinks($links));
    }

    private function buildImagesJson(Request $request, array $existing = []): string
    {
        $images = $existing;

        if ($request->boolean('delete_thumbnail')) {
            unset($images['thumbnail']);
        }
        if ($request->hasFile('thumbnail')) {
            $images['thumbnail'] = $this->storeImage($request->file('thumbnail'), 'products/thumbnails', 800, 800);
        } elseif ($request->filled('thumbnail_url')) {
            $images['thumbnail'] = $this->imageLinks($request->input('thumbnail_url'))[0];
        }

        foreach (['other' => 'others', 'natural' => 'natural'] as $type => $legacy) {
            $key = $type.'_images';
            $remove = (array) $request->input('delete_'.$key, []);
            $added = $this->collectImages((array) $request->file($key, []), $request->input($type.'_image_urls'), 'products/'.$key);
            if ($remove && isset($images[$legacy])) {
                $images[$legacy] = array_values(array_diff((array) $images[$legacy], $remove));
            }
            if ($remove || $added) {
                $kept = array_diff((array) ($images[$key] ?? []), $remove);
                $images[$key] = array_values(array_unique(array_merge($kept, $added)));
                if (count($images[$key]) > 30) {
                    throw ValidationException::withMessages([$key => 'Use at most 30 images in each gallery.']);
                }
            }
        }

        return json_encode($images);
    }

    private function deleteReplacedProductUploads(array $previous, string $updated): void
    {
        $paths = static fn (array $images): array => array_merge(
            [$images['thumbnail'] ?? null], (array) ($images['other_images'] ?? []), (array) ($images['natural_images'] ?? []),
            (array) ($images['others'] ?? []), (array) ($images['natural'] ?? []),
        );
        foreach (array_diff($paths($previous), $paths(json_decode($updated, true) ?: [])) as $path) {
            if (is_string($path) && preg_match('#^products/(thumbnails|other_images|natural_images)/[a-zA-Z0-9_.-]+$#D', $path)) {
                $this->detachedPaths[] = $path;
            }
        }
    }

    private function storeImage($file, string $dir, int $maxW, int $maxH): string
    {
        $name = Str::random(40) . '.jpg';
        $path = $dir . '/' . $name;

        try {
            $manager = new ImageManager(new Driver());
            $img = $manager->read($file->getRealPath());
            if ($img->width() > $maxW || $img->height() > $maxH) {
                $img->scaleDown($maxW, $maxH);
            }
            $this->uploadedPaths[] = $path;
            if (! Storage::disk('public')->put($path, $img->toJpeg(85)->toString())) {
                throw new \RuntimeException('Image storage failed.');
            }
        } catch (\Throwable $exception) {
            report($exception);
            throw ValidationException::withMessages(['images' => 'The image could not be processed or saved. Please upload it again.']);
        }

        return $path;
    }
}
