<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Catalog\ProductPublicationValidator;
use App\Services\VendorWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class VendorProductLabController extends Controller
{
    public function index(VendorWorkspace $workspace)
    {
        return view('web.vendor.products.lab', [
            'products' => DB::table('products_data')->where('vendor_id', $workspace->vendor()->id)
                ->orderByDesc('id')->get(['id', 'name']),
            'categories' => DB::table('categories2')->orderBy('name')->get(['id', 'name']),
            'brands' => DB::table('brands')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function source(int $id, VendorProductController $products)
    {
        // Reuse the editor's ownership check and decoding of the stored product.
        $data = $products->edit($id)->getData();
        $p = $data['product'];
        $payload = [
            'name' => $p->name, 'sku' => $p->sku, 'status' => $p->status, 'product_type' => $p->product_type,
            'description' => $p->description, 'short_description' => $p->short_description,
            'brand_id' => $p->brand_id ?: null, 'categories' => $data['selectedCats'],
            'unit' => $data['unitType'], 'unit_amount' => $data['unitAmount'],
            'discount_percentage' => $p->discount_percentage, 'minimum_order_qty' => $p->minimum_order_qty,
            'max_orders_per_person' => $p->max_orders_per_person, 'button_mode' => $p->button_mode,
            'has_variations' => $data['hasVariations'], 'translations' => $data['translations'],
            'related_ids' => implode(',', $data['relatedIds']), 'tags_input' => implode(', ', $data['tags']),
            'whatsapp_available' => $data['whatsappData']['available'] ?? false,
            'whatsapp_number' => $data['whatsappData']['number'] ?? '',
            'prod_attributes' => collect($data['attributes'])->map(fn ($a) => [
                'name' => $a['name'], 'values' => implode(', ', (array) $a['values']),
            ])->values()->all(),
        ];
        $groups = [];
        foreach ($data['dbVariations'] as $v) {
            if (!$data['hasVariations']) {
                $payload += ['regular_price' => $v->regular_price, 'sale_price' => $v->sale_price,
                    'stock_quantity' => $v->stock_quantity, 'stock_status' => $v->stock_status,
                    'variation_status' => $v->status];
                break;
            }
            $attrs = $v->attributes;
            $size = $attrs['Size'] ?? 'Default';
            $code = $attrs['_color_code'] ?? '#999999';
            unset($attrs['Size'], $attrs['_color_code']);
            $axis = array_key_first($attrs) ?? 'Color';
            $value = $attrs[$axis] ?? '';
            $key = json_encode([$axis, $value, $code]);
            $groups[$key] ??= ['type' => $axis === 'Color' ? 'color' : 'attribute',
                'attribute_name' => $axis === 'Color' ? null : $axis, 'name' => $value, 'color_code' => $code];
            $groups[$key]['sizes'][] = (string) $size;
            foreach (['price_map' => 'regular_price', 'sale_price_map' => 'sale_price', 'stock' => 'stock_quantity',
                'stock_status_map' => 'stock_status', 'status_map' => 'status', 'model_number_map' => 'model_number',
                'existing_variations' => 'id'] as $map => $column) {
                $groups[$key][$map][$size] = $v->$column;
            }
        }
        if ($data['hasVariations']) $payload['colors'] = array_values($groups);
        return response()->json($payload);
    }

    public function run(Request $request, VendorProductController $products, VendorWorkspace $workspace)
    {
        // Only data is replayed. Filesystem writes cannot be rolled back by PostgreSQL.
        abort_unless($request->isJson() && !$request->allFiles(), 415, 'Send JSON and use image URLs.');
        abort_if(strlen($request->getContent()) > 1024 * 1024, 413, 'Keep the test under 1 MB.');
        $input = $request->validate([
            'operation' => 'required|in:create,update,section,bulk',
            'payload' => 'present|array',
            'source_id' => 'nullable|integer|min:1',
            'baseline' => 'nullable|array',
        ]);
        $operation = $input['operation'];
        $vendorId = $workspace->vendor()->id;
        $session = $request->session();
        $flash = $session->only(['success', '_flash']);
        $level = DB::transactionLevel();
        DB::beginTransaction();
        try {
            $before = null;
            $payload = $input['payload'];
            if ($operation !== 'create') {
                $id = $input['source_id'] ?? null;
                if (!$id) {
                    $seed = Request::create('/', 'POST', $input['baseline'] ?? [
                        'name' => 'Sample product', 'sku' => 'LAB-01', 'status' => 'draft',
                        'regular_price' => 100, 'stock_quantity' => 10,
                    ]);
                    try {
                        $products->store($seed);
                    } catch (ValidationException $e) {
                        throw ValidationException::withMessages(['baseline' => 'The starting product failed validation.'] + $e->errors());
                    }
                    $id = $seed->attributes->get('stored_product_id');
                }
                abort_unless(DB::table('products_data')->where('id', $id)->where('vendor_id', $vendorId)
                    ->lockForUpdate()->first(), 404);
                $before = $this->snapshot($id);
                if ($operation === 'bulk') $payload['product_ids'] = [$id];
            }
            $test = Request::create('/', 'POST', $payload);
            $response = match ($operation) {
                'create' => $products->store($test),
                'update' => $products->update($test, $id),
                'section' => $products->updateSection($test, $id),
                'bulk' => $products->bulkPrice($test),
            };
            if ($operation === 'create') $id = $test->attributes->get('stored_product_id');
            if ($response->getStatusCode() >= 400) return $response;
            return response()->json([
                'operation' => $operation,
                'controller_status' => $response->getStatusCode(),
                'before' => $before, 'after' => $this->snapshot($id),
                'publication_errors' => app(ProductPublicationValidator::class)->failuresFor($id),
                'rolled_back' => true,
            ]);
        } finally {
            // The real controller opens nested transactions. Discard the outer one even on failure,
            // including after-commit image cleanup and price cache invalidation callbacks.
            DB::rollBack($level);
            $session->forget(['success', '_flash']);
            $session->put($flash);
        }
    }

    private function snapshot(int $id): array
    {
        $product = DB::table('products_data')->where('id', $id)->first([
            'name', 'sku', 'status', 'product_type', 'discount_percentage', 'on_sale', 'stock_quantity',
            'stock_status', 'minimum_order_qty', 'max_orders_per_person', 'unit', 'button_mode',
            'description', 'short_description', 'tags', 'translations', 'attributes', 'related_ids', 'images',
            'whatsapp', 'brand_id', 'acceptance_status',
        ]);
        $variations = DB::table('product_variations')->where('product_id', $id)
            ->orderByDesc('main_variation')->orderBy('id')
            ->get(['id', 'attributes', 'regular_price', 'sale_price', 'price', 'stock_quantity',
                'stock_status', 'status', 'model_number', 'main_variation', 'images'])
            ->each(function ($v) {
                $v->attributes = json_decode($v->attributes, true);
                $v->images = json_decode($v->images ?? '[]', true);
            });
        return ['product' => $product, 'variations' => $variations,
            'categories' => DB::table('product_category')->where('product_id', $id)->pluck('category_id')];
    }
}
