<?php

namespace App\Services\Catalog;

use App\Constants\AppConstants;
use App\Support\ProductAttributes;
use Illuminate\Support\Facades\DB;

class ProductPublicationValidator
{
    /**
     * Return business-safe reasons a product must not be published.
     *
     * Price validation intentionally uses the variation table. In this store,
     * the public price is derived from product_variations rather than the
     * legacy products_data.price column.
     *
     * @return array<int, string>
     */
    public function failuresFor(int $productId): array
    {
        $product = DB::table('products_data')->where('id', $productId)->first();

        if (! $product) {
            return ['The product no longer exists.'];
        }

        $failures = [];

        if (trim((string) $product->name) === '') {
            $failures[] = 'Product name is required.';
        }

        if (trim((string) $product->sku) === '') {
            $failures[] = 'SKU is required.';
        }

        if (! DB::table('product_category')->where('product_id', $productId)->exists()) {
            $failures[] = 'At least one category is required.';
        }

        if (! AppConstants::productThumbnailUrl($product->images)) {
            $failures[] = 'A usable product image is required.';
        }

        $hasSellablePrice = DB::table('product_variations')
            ->where('product_id', $productId)
            ->where('regular_price', '>', 0)
            ->exists();

        if (! $hasSellablePrice) {
            $failures[] = 'At least one product variation needs a price greater than zero.';
        }

        $variations = DB::table('product_variations')->where('product_id', $productId)->get();
        foreach ($variations as $variation) {
            if (($variation->status ?? 'publish') === 'publish'
                && ! \App\Services\PricingService::hasPayablePrice($variation, $product)) {
                $failures[] = 'Every active variation needs a final price of at least 0.01 EGP.';
                break;
            }
        }
        return array_merge($failures, $this->variationFailures($variations));
    }

    /** Every purchasable variation must expose the same choice fields. */
    public function variationFailures(iterable $variations): array
    {
        $expected = null;
        $failures = [];
        $seen = [];
        foreach ($variations as $index => $variation) {
            $raw = is_array($variation) ? ($variation['attributes'] ?? []) : ($variation->attributes ?? []);
            $attributes = ProductAttributes::visible($raw);
            $identity = [];
            foreach ($attributes as $key => $value) {
                $identity[mb_strtolower(trim($key))] = mb_strtolower(trim((string) $value));
            }
            ksort($identity);
            $signature = json_encode($identity);
            if (isset($seen[$signature])) {
                $failures[] = 'Each variation must have a unique combination of customer options. Remove duplicate choices.';
            }
            $seen[$signature] = true;
            $keys = array_keys($attributes);
            sort($keys, SORT_STRING);
            $expected ??= $keys;
            if ($keys !== $expected) {
                $failures[] = 'Every variation must use the same option names. Variation '.($index + 1)
                    .' must match variation 1 with '.($expected === [] ? 'no option fields' : implode(' and ', $expected))
                    .'. Use the same options throughout the product.';
            }
            foreach ($attributes as $value) {
                if (trim((string) $value) === '') {
                    $failures[] = 'Every variation needs a value for each of its options.';
                    break;
                }
            }
        }

        return array_values(array_unique($failures));
    }

    public function isPublishable(int $productId): bool
    {
        return $this->failuresFor($productId) === [];
    }
}
