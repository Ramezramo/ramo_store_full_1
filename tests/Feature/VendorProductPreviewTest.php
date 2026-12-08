<?php

namespace Tests\Feature;

use App\Models\VendorUser;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorProductPreviewTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        if (!app('router')->has('vendor.products.preview')) require dirname(__DIR__, 2).'/routes/vendor-lab.php';
        app('router')->getRoutes()->refreshNameLookups();
        app('view')->getFinder()->prependLocation(dirname(__DIR__, 2).'/resources/views');
        Storage::fake('public');
    }

    private function vendor(): VendorUser
    {
        return VendorUser::forceCreate([
            'first_name'=>'Preview', 'last_name'=>'Seller', 'email'=>uniqid().'@example.test',
            'phone'=>'', 'password'=>'fixture', 'status'=>'approved', 'shop_name'=>'Preview shop',
            'shop_address'=>'Test', 'auth_token'=>'', 'holder_name'=>'', 'bank_name'=>'', 'branch'=>'',
        ]);
    }

    private function product(int $vendor, string $status = 'draft', string $approval = 'pending'): int
    {
        $id = DB::table('products_data')->insertGetId([
            'name'=>'Private sample', 'slug'=>uniqid(), 'vendor_id'=>$vendor, 'status'=>$status,
            'acceptance_status'=>$approval, 'purchasable'=>true, 'stock_quantity'=>5,
            'images'=>'{}', 'minimum_order_qty'=>1,
        ]);
        DB::table('product_variations')->insert([
            'product_id'=>$id, 'main_variation'=>true, 'status'=>'publish', 'stock_status'=>'instock',
            'regular_price'=>100, 'sale_price'=>100, 'price'=>100, 'stock_quantity'=>5,
            'attributes'=>'{}', 'images'=>'[]',
        ]);
        return $id;
    }

    public function test_owner_can_preview_draft_and_pending_products_using_shared_storefront_view(): void
    {
        $seller = $this->vendor();
        $this->actingAs($seller, 'vendor_web')->withSession(['locale'=>'en','locale_source'=>'manual']);
        foreach (['draft', 'publish'] as $status) {
            $id = $this->product($seller->id, $status);
            $this->get('/product/'.$id)->assertNotFound();
            $this->get('/seller/products/'.$id.'/preview')->assertOk()->assertViewIs('web.product')
                ->assertViewHas('vendorPreview', true)->assertViewHas('productCanBePurchased', false)
                ->assertSee('Private vendor preview')->assertSee('Private sample')
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
            $this->get('/product/'.$id)->assertNotFound();
            $this->assertDatabaseHas('products_data', ['id'=>$id, 'status'=>$status, 'acceptance_status'=>'pending']);
        }
    }

    public function test_preview_is_fresh_and_does_not_replace_public_cache(): void
    {
        $seller = $this->vendor();
        $id = $this->product($seller->id, 'publish', 'approved');
        $this->actingAs($seller, 'vendor_web')->withSession(['locale'=>'en','locale_source'=>'manual']);
        $this->get('/product/'.$id)->assertOk()->assertViewHas('vendorPreview', false);
        DB::table('products_data')->where('id',$id)->update(['name'=>'Changed sample']);
        $response = $this->get('/seller/products/'.$id.'/preview')->assertOk()->assertSee('Changed sample');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('catalog-session', $response->getContent());
    }

    public function test_foreign_vendor_and_guest_cannot_preview(): void
    {
        $owner = $this->vendor();
        $id = $this->product($owner->id);
        $this->get('/seller/products/'.$id.'/preview')->assertRedirect();
        $this->actingAs($this->vendor(),'vendor_web')->get('/seller/products/'.$id.'/preview')->assertNotFound();
    }

    public function test_save_and_preview_creates_private_draft_through_real_adder(): void
    {
        $seller = $this->vendor();
        $this->actingAs($seller,'vendor_web');
        $this->post('/seller/products', [
            'name'=>'Draft preview creation', 'status'=>'publish', 'regular_price'=>100,
            'stock_quantity'=>3, 'save_action'=>'save_preview',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $row = DB::table('products_data')->where('vendor_id',$seller->id)->first();
        $this->assertNotNull($row);
        $this->assertSame('draft',$row->status);
        $this->assertSame('pending',$row->acceptance_status);
        $this->get('/seller/products/'.$row->id.'/preview')->assertOk()->assertSee('Draft preview creation');
    }

    public function test_save_and_preview_updates_using_real_updater_and_retains_draft_status(): void
    {
        $seller = $this->vendor();
        $id = $this->product($seller->id);
        $this->actingAs($seller,'vendor_web');
        $this->post('/seller/products/'.$id, [
            'name'=>'Updated preview', 'status'=>'draft', 'regular_price'=>125,
            'stock_quantity'=>3, 'save_action'=>'save_and_view',
        ])->assertSessionHasNoErrors()->assertRedirect('/seller/products/'.$id.'/preview');
        $this->get('/seller/products/'.$id.'/preview')->assertOk()->assertSee('Updated preview');
    }

    public function test_admin_can_preview_pending_draft_without_entering_vendor_workspace(): void
    {
        $owner=$this->vendor();
        $id=$this->product($owner->id);
        $admin=\App\Models\User::forceCreate(['name'=>'Preview admin','email'=>uniqid().'@example.test',
            'password'=>'fixture','role'=>json_encode(['admin'])]);
        $this->actingAs($admin)->withSession(['locale'=>'en','locale_source'=>'manual']);
        $this->get('/admin/products/'.$id)->assertOk()->assertSee('Preview in store')
            ->assertSee(route('admin.products.preview',$id),false);
        $this->get('/admin/products/'.$id.'/preview')->assertOk()->assertViewIs('web.product')
            ->assertSee('Private admin preview')->assertSee('Back to admin product')
            ->assertViewHas('productCanBePurchased',false)->assertHeader('X-Robots-Tag','noindex, nofollow');
        $this->assertFalse(session()->has(\App\Services\VendorWorkspace::SESSION_KEY));
        $this->get('/product/'.$id)->assertNotFound();
        $this->assertDatabaseHas('products_data',['id'=>$id,'status'=>'draft','acceptance_status'=>'pending']);
    }

    public function test_customer_cannot_open_admin_preview(): void
    {
        $owner=$this->vendor();
        $id=$this->product($owner->id);
        $this->get('/admin/products/'.$id.'/preview')->assertRedirect();
        $customer=\App\Models\User::forceCreate(['name'=>'Customer','email'=>uniqid().'@example.test',
            'password'=>'fixture','role'=>json_encode(['customer'])]);
        $this->actingAs($customer)->get('/admin/products/'.$id.'/preview')->assertForbidden();
    }
}
