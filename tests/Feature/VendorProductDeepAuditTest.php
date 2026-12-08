<?php

namespace Tests\Feature;

use App\Models\VendorUser;
use App\Services\Catalog\ProductPublicationValidator;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VendorProductDeepAuditTest extends TestCase
{
    use DatabaseTransactions;
    private int $id;
    private int $category;
    private VendorUser $seller;

    protected function setUp(): void
    {
        parent::setUp();
        if (!str_contains(DB::connection()->getDatabaseName(), '_test')) $this->markTestSkipped('Requires test database.');
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        Storage::fake('public');
        Http::fake();
        $this->seller = VendorUser::forceCreate([
            'first_name'=>'Deep', 'last_name'=>'Audit', 'email'=>uniqid().'@example.test',
            'phone'=>'','password'=>'temporary-fixture','status'=>'approved','shop_name'=>'Deep test',
            'shop_address'=>'Test','auth_token'=>'','holder_name'=>'','bank_name'=>'','branch'=>'',
        ]);
        $this->actingAs($this->seller,'vendor_web')->withSession(['locale'=>'en','locale_source'=>'manual']);
        $this->category = DB::table('categories2')->insertGetId(['name'=>'Test','slug'=>uniqid()]);
        $this->id = DB::table('products_data')->insertGetId([
            'name'=>'Original','slug'=>uniqid(),'sku'=>'DEEP','status'=>'publish','acceptance_status'=>'approved',
            'vendor_id'=>$this->seller->id,'purchasable'=>true,'stock_quantity'=>5,'minimum_order_qty'=>1,
            'images'=>'{"thumbnail":"https://images.example.test/a.jpg"}',
        ]);
        DB::table('product_category')->insert(['product_id'=>$this->id,'category_id'=>$this->category]);
        DB::table('product_variations')->insert([
            'product_id'=>$this->id,'main_variation'=>true,'status'=>'publish','stock_status'=>'instock',
            'regular_price'=>100,'sale_price'=>100,'price'=>100,'stock_quantity'=>5,'attributes'=>'{}','images'=>'[]',
        ]);
    }

    private static function color(string $size='M'): array
    {
        return ['type'=>'color','name'=>'Navy','color_code'=>'#223755','sizes'=>[$size],
            'price_map'=>[$size=>100],'stock'=>[$size=>5]];
    }

    public static function boundaries(): iterable
    {
        $simple=['name'=>'Deep audit','status'=>'draft','sku'=>'DEEP','regular_price'=>100,'stock_quantity'=>5];
        $color=self::color();
        $cases=[
            'standard price'=>[[],true],
            'negative price'=>[['regular_price'=>-0.01],false],
            'maximum price'=>[['regular_price'=>'99999999.99'],true],
            'above max price'=>[['regular_price'=>'100000000'],false],
            'subcent price'=>[['regular_price'=>'0.001'],false],
            'fractional rounding'=>[['regular_price'=>'1.005','sale_price'=>'1.004'],true],
            'non numeric price'=>[['regular_price'=>'NaN'],false],
            'discount at maximum'=>[['discount_percentage'=>'80.99'],true],
            'discount above maximum'=>[['discount_percentage'=>'81'],false],
            'negative discount'=>[['discount_percentage'=>-1],false],
            'tiny discounted price'=>[['regular_price'=>'0.01','discount_percentage'=>'80.99'],false],
            'stock maximum'=>[['stock_quantity'=>2147483647],true],
            'stock overflow'=>[['stock_quantity'=>2147483648],false],
            'fractional stock'=>[['stock_quantity'=>'1.5'],false],
            'missing name'=>[['name'=>''],false],
            'nested name'=>[['name'=>['broken']],false],
            'nested colors'=>[['has_variations'=>true,'colors'=>'broken'],false],
            'negative order minimum'=>[['minimum_order_qty'=>-1],false],
            'order maximum below minimum'=>[['minimum_order_qty'=>10,'max_orders_per_person'=>9],false],
            'zero sale'=>[['sale_price'=>0],true],
            'sale equal regular'=>[['sale_price'=>100],true],
            'sale above regular'=>[['sale_price'=>100.01],false],
            'normal variation'=>[['has_variations'=>true,'colors'=>[$color]],true],
            'zero size'=>[['has_variations'=>true,'colors'=>[self::color('0')]],true],
            'decimal shoe size'=>[['has_variations'=>true,'colors'=>[self::color('42.5')]],true],
            'numeric size'=>[['has_variations'=>true,'colors'=>[self::color('42')]],true],
            'slash size'=>[['has_variations'=>true,'colors'=>[self::color('S/M')]],true],
            'arabic size'=>[['has_variations'=>true,'colors'=>[self::color('كبير')]],true],
            'missing option price'=>[['has_variations'=>true,'colors'=>[array_replace($color,['price_map'=>[]])]],false],
            'bad stock map'=>[['has_variations'=>true,'colors'=>[array_replace($color,['stock'=>['M'=>['broken']]])]],false],
            'bad status map'=>[['has_variations'=>true,'colors'=>[array_replace($color,['status_map'=>['M'=>'broken']])]],false],
            'same option different hex'=>[['has_variations'=>true,'colors'=>[$color,array_replace($color,['color_code'=>'#334455'])]],false],
            'duplicate capitalization'=>[['has_variations'=>true,'colors'=>[$color,array_replace($color,['name'=>' NAVY '])]],false],
            'same color different sizes'=>[['has_variations'=>true,'colors'=>[$color,self::color('L')]],true],
        ];
        foreach ($cases as $name=>[$changes,$accept]) {
            foreach (['create','update','section'] as $op) {
                if ($op === 'section' && array_intersect(array_keys($changes), ['name','minimum_order_qty','max_orders_per_person'])) continue;
                yield $name.' '.$op=>[$op,array_replace($simple,$changes),$accept];
            }
        }
    }

    #[DataProvider('boundaries')]
    public function test_write_boundaries(string $operation,array $payload,bool $accept): void
    {
        $route=match($operation){'create'=>route('vendor.products.store'),'update'=>route('vendor.products.update',$this->id),
            'section'=>route('vendor.products.update-section',$this->id)};
        if($operation==='section')$payload['_section']='variations';
        $before=DB::table('product_variations')->where('product_id',$this->id)->get()->toJson();
        $count=DB::table('products_data')->count();
        $response=$this->postJson($route,$payload);
        $response->assertStatus($accept?302:422);
        if(!$accept){
            $this->assertSame($before,DB::table('product_variations')->where('product_id',$this->id)->get()->toJson());
            $this->assertSame($count,DB::table('products_data')->count());
        }
    }

    public function test_discounted_cent_price_must_not_pass_publication_at_zero(): void
    {
        DB::table('product_variations')->where('product_id',$this->id)->update([
            'regular_price'=>0.01,'price'=>0,'sale_price'=>0,
        ]);
        DB::table('products_data')->where('id',$this->id)->update(['discount_percentage'=>80.99]);
        $v=DB::table('product_variations')->where('product_id',$this->id)->first();
        $failures=app(ProductPublicationValidator::class)->failuresFor($this->id);
        $this->assertTrue((float)$v->price>0 || $failures!==[],'Zero effective price passed publication.');
    }


    public function test_zero_effective_price_cannot_enter_the_cart(): void
    {
        DB::table('product_variations')->where('product_id',$this->id)->update([
            'regular_price'=>0.01,'price'=>0,'sale_price'=>0,
        ]);
        DB::table('products_data')->where('id',$this->id)->update(['discount_percentage'=>80.99]);
        $v=DB::table('product_variations')->where('product_id',$this->id)->first();
        $this->actingAs(\App\Models\User::factory()->create(),'web');
        $response=$this->postJson(route('cart.add'),['product_id'=>$this->id,'variation_id'=>$v->id,'qty'=>1]);
        $response->assertStatus(422);
        $this->assertNotNull(\App\Services\CartRules::quantityError(
            DB::table('products_data')->where('id',$this->id)->first(), $v, 1));
        $this->assertSame(0, DB::table('cart_items')->where('product_id',$this->id)->count());
    }

    public function test_bulk_zero_percent_does_not_raise_a_subunit_price(): void
    {
        DB::table('product_variations')->where('product_id',$this->id)->update(['regular_price'=>0.50,'sale_price'=>0.50,'price'=>0.50]);
        $this->postJson(route('vendor.products.bulk-price'),[
            'product_ids'=>[$this->id],'action'=>'increase_price','value'=>0,
        ])->assertOk();
        $this->assertSame(0.5,(float)DB::table('product_variations')->where('product_id',$this->id)->value('price'));
    }

    public function test_bulk_zero_percent_does_not_remove_a_manual_sale(): void
    {
        DB::table('product_variations')->where('product_id',$this->id)->update(['sale_price'=>75,'price'=>75]);
        DB::table('products_data')->where('id',$this->id)->update(['on_sale'=>true,'discount_percentage'=>'0']);
        $this->postJson(route('vendor.products.bulk-price'),[
            'product_ids'=>[$this->id],'action'=>'increase_price','value'=>0,
        ])->assertOk();
        $this->assertSame(75.0,(float)DB::table('product_variations')->where('product_id',$this->id)->value('price'));
    }

    public function test_repeated_updates_preserve_ids_images_and_created_dates(): void
    {
        $colors=[self::color('M'),self::color('L')];
        $colors[1]['name']='Sand';
        $payload=['name'=>'Repeated edit','status'=>'publish','has_variations'=>true,'colors'=>$colors,
            'variation_image_urls'=>['https://images.example.test/navy.jpg','https://images.example.test/sand.jpg']];
        $this->postJson(route('vendor.products.update',$this->id),$payload)->assertRedirect();
        $old=DB::table('product_variations')->where('product_id',$this->id)->orderBy('id')->get();
        unset($payload['variation_image_urls']);
        for($i=0;$i<4;$i++){
            $payload['discount_percentage']=$i*5;
            $payload['colors']=array_reverse($payload['colors']);
            $this->postJson(route('vendor.products.update',$this->id),$payload)->assertRedirect();
            $new=DB::table('product_variations')->where('product_id',$this->id)->orderBy('id')->get();
            $this->assertSame($old->pluck('id')->all(),$new->pluck('id')->all());
            $this->assertSame($old->pluck('images')->all(),$new->pluck('images')->all());
            $this->assertSame($old->pluck('created_at')->all(),$new->pluck('created_at')->all());
            $this->assertSame(1,$new->where('main_variation',true)->count());
        }
    }

    public function test_exactly_500_variations_can_be_saved_and_501_is_rejected_without_changes(): void
    {
        $colors=[];
        for($i=0;$i<10;$i++){
            $c=self::color();
            $c['name']='Color '.$i;
            $c['sizes']=array_map(fn($n)=>'S'.$n,range(1,50));
            $c['price_map']=array_fill_keys($c['sizes'],100);
            $c['stock']=array_fill_keys($c['sizes'],1);
            $colors[]=$c;
        }
        $payload=['name'=>'500 variations','status'=>'draft','has_variations'=>true,'colors'=>$colors];
        $this->postJson(route('vendor.products.update',$this->id),$payload)->assertRedirect();
        $before=DB::table('product_variations')->where('product_id',$this->id)->orderBy('id')->get()->toJson();
        $this->assertSame(500,DB::table('product_variations')->where('product_id',$this->id)->count());
        $extra=self::color('S1');$extra['name']='Extra';
        $payload['colors'][]=$extra;
        $this->postJson(route('vendor.products.update',$this->id),$payload)->assertUnprocessable();
        $this->assertSame($before,DB::table('product_variations')->where('product_id',$this->id)->orderBy('id')->get()->toJson());
    }

    public function test_bulk_failure_rolls_back_earlier_products_in_the_same_batch(): void
    {
        $other=DB::table('products_data')->insertGetId([
            'name'=>'Overflow','slug'=>uniqid(),'vendor_id'=>$this->seller->id,'status'=>'draft','images'=>'{}',
        ]);
        DB::table('product_variations')->insert([
            'product_id'=>$other,'main_variation'=>true,'attributes'=>'{}','regular_price'=>99999999.99,
            'price'=>99999999.99,'sale_price'=>99999999.99,'stock_quantity'=>5,'status'=>'publish','stock_status'=>'instock',
        ]);
        $this->postJson(route('vendor.products.bulk-price'),[
            'product_ids'=>[$this->id,$other],'action'=>'increase_price','value'=>50,
        ])->assertUnprocessable();
        $this->assertSame(100.0,(float)DB::table('product_variations')->where('product_id',$this->id)->value('price'));
        $this->assertSame(99999999.99,(float)DB::table('product_variations')->where('product_id',$other)->value('price'));
    }
    public function test_bulk_price_changes_preserve_manual_discount_proportion_and_small_prices(): void
    {
        DB::table('product_variations')->where('product_id',$this->id)->update(['sale_price'=>75,'price'=>75]);
        $this->postJson(route('vendor.products.bulk-price'),[
            'product_ids'=>[$this->id],'action'=>'increase_price','value'=>10,
        ])->assertOk();
        $v=DB::table('product_variations')->where('product_id',$this->id)->first();
        $this->assertSame(110.0,(float)$v->regular_price);
        $this->assertSame(82.5,(float)$v->price);
        DB::table('product_variations')->where('product_id',$this->id)->update(['regular_price'=>0.5,'price'=>0.5,'sale_price'=>0.5]);
        $this->postJson(route('vendor.products.bulk-price'),[
            'product_ids'=>[$this->id],'action'=>'increase_price','value'=>10,
        ])->assertOk();
        $this->assertSame(0.55,(float)DB::table('product_variations')->where('product_id',$this->id)->value('price'));
    }

    public function test_pricing_and_bulk_cannot_round_a_positive_price_to_zero(): void
    {
        DB::table('product_variations')->where('product_id',$this->id)->update(['regular_price'=>0.01,'price'=>0.01,'sale_price'=>0.01]);
        $this->postJson(route('vendor.products.update-section',$this->id),[
            '_section'=>'pricing','discount_percentage'=>80.99,
        ])->assertUnprocessable()->assertJsonValidationErrors('discount_percentage');
        foreach ([
            ['action'=>'set_discount','value'=>80],
            ['action'=>'decrease_price','value'=>100],
        ] as $action) {
            $this->postJson(route('vendor.products.bulk-price'),['product_ids'=>[$this->id]]+$action)
                ->assertUnprocessable()->assertJsonValidationErrors('value');
        }
        $this->assertSame(0.01,(float)DB::table('product_variations')->where('product_id',$this->id)->value('price'));
    }

    public function test_legacy_zero_price_is_blocked_by_api_and_checkout_without_an_order(): void
    {
        DB::table('product_variations')->where('product_id',$this->id)->update(['price'=>0,'sale_price'=>0]);
        $v=DB::table('product_variations')->where('product_id',$this->id)->first();
        $user=\App\Models\User::factory()->create();
        $this->actingAs($user,'sanctum')->postJson('/api/cart/add',[
            'product_id'=>$this->id,'variation_id'=>$v->id,'qty'=>1,
        ])->assertUnprocessable();
        DB::table('cart_items')->insert(['user_id'=>$user->id,'product_id'=>$this->id,
            'variation_id'=>$v->id,'qty'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $before=DB::table('orders')->count();
        $this->actingAs($user,'web')->withSession(['_token'=>'deep-audit-token'])->post('/checkout/place',[
            '_token'=>'deep-audit-token','idempotency_key'=>(string)\Illuminate\Support\Str::uuid(),
            'first_name'=>'Deep','last_name'=>'Test','email'=>$user->email,'phone'=>'01000000000',
            'address'=>'Test address','city'=>'Cairo','state'=>'Cairo','save_address'=>'0',
            'payment_method'=>array_key_first(\App\Helpers\PaymentConfig::checkoutMethods()),
        ])->assertRedirect(route('cart'));
        $this->assertSame($before,DB::table('orders')->count());
        $this->assertSame(5,(int)DB::table('product_variations')->where('id',$v->id)->value('stock_quantity'));
    }

}
