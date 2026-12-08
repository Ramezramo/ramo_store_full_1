<?php

namespace Tests\Feature;

use App\Models\VendorUser;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorProductSubmissionTest extends TestCase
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

    public function test_repeated_save_and_preview_requests_create_one_product(): void
    {
        $vendor = $this->vendor();
        $this->actingAs($vendor, 'vendor_web');
        $payload = ['name'=>'One product', 'status'=>'draft', 'regular_price'=>100, 'stock_quantity'=>3,
            'submission_key'=>(string) \Illuminate\Support\Str::uuid(), 'save_action'=>'save_preview'];
        $first = $this->post('/seller/products', $payload)->assertSessionHasNoErrors()->assertRedirect();
        $id = DB::table('products_data')->where('vendor_id',$vendor->id)->value('id');
        $this->post('/seller/products', $payload)->assertRedirect($first->headers->get('Location'));
        $payload['save_action'] = 'save';
        $this->post('/seller/products', $payload)->assertRedirect('/seller/products');
        $this->assertSame(1, DB::table('products_data')->where('vendor_id',$vendor->id)->count());
        $this->assertSame(1, DB::table('vendor_product_submissions')->where('vendor_id',$vendor->id)->count());
        $this->assertSame(1, DB::table('product_variations')->where('product_id',$id)->count());
    }

    public function test_failed_save_can_retry_with_same_key(): void
    {
        $vendor = $this->vendor();
        $this->actingAs($vendor,'vendor_web');
        $payload = ['name'=>'Retry', 'status'=>'draft', 'regular_price'=>-1, 'stock_quantity'=>1,
            'submission_key'=>(string) \Illuminate\Support\Str::uuid()];
        $this->post('/seller/products', $payload)->assertSessionHasErrors('regular_price');
        $this->assertSame(0, DB::table('vendor_product_submissions')->where('vendor_id',$vendor->id)->count());
        $payload['regular_price']=50;
        $this->post('/seller/products', $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, DB::table('products_data')->where('vendor_id',$vendor->id)->count());
    }

    public function test_separate_forms_and_vendors_can_create_intentional_copies(): void
    {
        $vendor = $this->vendor();
        $key = (string) \Illuminate\Support\Str::uuid();
        $payload = ['name'=>'Same name', 'status'=>'draft', 'regular_price'=>20, 'stock_quantity'=>2,'submission_key'=>$key];
        $this->actingAs($vendor,'vendor_web')->post('/seller/products',$payload)->assertSessionHasNoErrors();
        $this->post('/seller/products', array_replace($payload,['submission_key'=>(string) \Illuminate\Support\Str::uuid()]))
            ->assertSessionHasNoErrors();
        $other = $this->vendor();
        $this->actingAs($other,'vendor_web')->post('/seller/products',$payload)->assertSessionHasNoErrors();
        $this->assertSame(2,DB::table('products_data')->where('vendor_id',$vendor->id)->count());
        $this->assertSame(1,DB::table('products_data')->where('vendor_id',$other->id)->count());
    }

    public function test_database_failure_rolls_back_product_and_keeps_request_retryable(): void
    {
        $vendor=$this->vendor();
        $controller=app(\App\Http\Controllers\Web\VendorProductController::class);
        $this->actingAs($vendor,'vendor_web');
        $payload=['name'=>'Retry after failure','status'=>'draft','regular_price'=>25,'stock_quantity'=>2,
            'submission_key'=>(string) \Illuminate\Support\Str::uuid()];
        $failed=false;
        $dispatcher=DB::connection()->getEventDispatcher();
        $dispatcher->listen(\Illuminate\Database\Events\QueryExecuted::class, function($event) use (&$failed) {
            if (!$failed && str_starts_with($event->sql, 'insert into "vendor_product_submissions"')) {
                $failed=true;
                throw new \RuntimeException('Simulated save failure');
            }
        });
        try {
            $controller->store(\Illuminate\Http\Request::create('/','POST',$payload));
            $this->fail('Expected simulated failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated save failure',$e->getMessage());
        }
        $this->assertSame(0,DB::table('products_data')->where('vendor_id',$vendor->id)->count());
        $controller->store(\Illuminate\Http\Request::create('/','POST',$payload));
        $this->assertSame(1,DB::table('products_data')->where('vendor_id',$vendor->id)->count());
    }
}
