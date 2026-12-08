<?php

namespace Tests\Feature;

use App\Models\VendorUser;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VendorProductLabTest extends TestCase
{
    use DatabaseTransactions;

    private int $id;

    protected function setUp(): void
    {
        parent::setUp();
        if (!str_contains(DB::connection()->getDatabaseName(), '_test')) {
            $this->markTestSkipped('Requires a dedicated test database.');
        }
        if (!Route::has('vendor.lab')) {
            require dirname(__DIR__, 2).'/routes/vendor-lab.php';
            Route::getRoutes()->refreshNameLookups();
        }
        $seller = VendorUser::forceCreate([
            'first_name' => 'Test', 'last_name' => 'Seller', 'email' => uniqid().'@example.test',
            'phone' => '', 'password' => 'temporary-test-password', 'status' => 'approved',
            'shop_name' => 'Lab', 'shop_address' => 'Test', 'auth_token' => '',
            'holder_name' => '', 'bank_name' => '', 'branch' => '',
        ]);
        $this->actingAs($seller, 'vendor_web')->withSession(['locale' => 'en', 'locale_source' => 'manual']);
        $this->id = DB::table('products_data')->insertGetId([
            'name' => 'Original', 'slug' => uniqid(), 'sku' => 'TEST', 'vendor_id' => $seller->id,
            'status' => 'publish', 'acceptance_status' => 'approved', 'images' => '{}',
        ]);
        DB::table('product_variations')->insert([
            'product_id' => $this->id, 'main_variation' => true, 'status' => 'publish',
            'stock_status' => 'instock', 'regular_price' => 100, 'price' => 100, 'sale_price' => 100,
            'stock_quantity' => 5, 'attributes' => '{}', 'images' => '[]',
        ]);
    }

    private function sample(): array
    {
        return ['name' => 'New', 'status' => 'draft', 'has_variations' => true,
            'discount_percentage' => 25, 'colors' => [[
                'type' => 'color', 'name' => 'Blue', 'color_code' => '#2255ff', 'sizes' => ['M','L'],
                'price_map' => ['M' => 200, 'L' => 300], 'sale_price_map' => ['M' => 20],
                'stock' => ['M' => 5, 'L' => 4],
            ]]];
    }

    public function test_create_uses_vendor_price_priority_and_rolls_back(): void
    {
        $count = DB::table('products_data')->count();
        $this->postJson(route('vendor.lab.run'), ['operation' => 'create', 'payload' => $this->sample()])
            ->assertOk()->assertJsonPath('controller_status', 302)->assertJsonPath('rolled_back', true)
            ->assertJsonPath('after.product.stock_quantity', 9)
            ->assertJsonPath('after.variations.0.price', fn ($v) => (float) $v === 150.0)
            ->assertSessionMissing('success');
        $this->assertSame($count, DB::table('products_data')->count());
    }

    public function test_updates_sections_and_bulk_are_isolated(): void
    {
        foreach ([
            ['update', $this->sample(), 150],
            ['section', ['_section' => 'pricing', 'discount_percentage' => 12], 88],
            ['bulk', ['action' => 'set_discount', 'value' => 90, 'product_ids' => [999999]], 20],
        ] as [$operation, $payload, $price]) {
            $this->postJson(route('vendor.lab.run'), compact('operation', 'payload') + ['source_id' => $this->id])
                ->assertOk()->assertJsonPath('before.product.name', 'Original')
                ->assertJsonPath('after.variations.0.price', fn ($v) => (float) $v === (float) $price);
            $this->assertSame('Original', DB::table('products_data')->where('id', $this->id)->value('name'));
            $this->assertSame(100.0, (float) DB::table('product_variations')->where('product_id', $this->id)->value('price'));
        }
    }

    public function test_invalid_update_also_rolls_back_the_temporary_seed(): void
    {
        $count = DB::table('products_data')->count();
        $bad = $this->sample();
        $bad['colors'][] = ['type' => 'attribute', 'attribute_name' => 'RAM', 'name' => '8GB',
            'sizes' => ['L'], 'price_map' => ['L' => 200]];
        $this->postJson(route('vendor.lab.run'), ['operation' => 'update', 'baseline' => $this->sample(), 'payload' => $bad])
            ->assertUnprocessable()->assertJsonValidationErrors('colors')->assertSessionMissing('success');
        $this->assertSame($count, DB::table('products_data')->count());
    }

    public function test_only_owned_products_can_be_inspected_or_used(): void
    {
        $this->getJson(route('vendor.lab.source', $this->id))->assertOk()->assertJsonPath('name', 'Original');
        DB::table('products_data')->where('id', $this->id)->update(['vendor_id' => 999998]);
        $this->getJson(route('vendor.lab.source', $this->id))->assertNotFound();
        $this->postJson(route('vendor.lab.run'), ['operation' => 'update', 'source_id' => $this->id,
            'payload' => $this->sample()])->assertNotFound();
    }
}
