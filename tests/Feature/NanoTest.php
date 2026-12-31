<?php

namespace Tests\Feature;

use Core\Financials\Services\InvoiceService;
use Core\Orders\Controllers\Dashboard\NanoController;
use Core\Orders\Services\NanoCatalog;
use Core\Orders\Services\NanoCheckout;
use Core\Orders\Services\NanoWorkflow;
use Core\Orders\Services\OrderLoyaltyService;
use Core\Orders\Services\OrdersService;
use Core\PaymentGateways\Controllers\FrontEnd\PaymentGatewayController;
use Core\PaymentGateways\Models\PaymentTransaction;
use Core\PaymentGateways\Services\MyFatoorahService;
use Core\Settings\Services\SettingsService;
use Core\Users\Models\User;
use Core\Wallet\Services\WalletTransactionsService;
use Database\Seeders\NanoSeeder;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Tests\Support\IsolatedAuditTestCase;

class NanoTest extends IsolatedAuditTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        DB::statement('PRAGMA foreign_keys = OFF');
        foreach (['categories' => ['categories', 'prices'], 'products' => ['products'], 'orders' => ['orders', 'order_items', 'order_representatives', 'order_transactions', 'analytics_outbox', 'order_analytics_contexts'], 'payment-gateways' => ['payment_transactions']] as $package => $tables) {
            foreach ($tables as $table) {
                (require glob(base_path("packages/core/$package/src/database/migrations/*_create_{$table}_table.php"))[0])->up();
            }
        }
        (require glob(base_path('packages/core/orders/src/database/migrations/*_create_checkout_events_table.php'))[0])->up();
        (require base_path('packages/core/orders/src/database/migrations/2026_12_30_120000_add_nano_orders.php'))->up();
        (require base_path('packages/core/orders/src/database/migrations/2026_10_21_100000_add_locked_at_to_analytics_outbox.php'))->up();
        foreach ([
            'city_translations' => 'name, city_id, locale', 'users' => 'fullname,default_language,wallet,points_balance',
            'addresses' => 'user_id, city_id,district_id,lat,lng', 'notifications' => 'types,"for",for_data,payload,title,body,order_id,sender_id',
            'order_histories' => 'order_id, action_type, notes, changed_by, old_value, new_value',
            'wallet_transactions' => 'order_id,type,status,wallet_bucket,amount,user_id,transaction_type,wallet_before,wallet_after,added_by_id,transaction_id',
            'points' => 'title,operation,amount,user_id,order_id,creator_id',
            'coupons' => 'code,order_type,status,applying,type,value,all_products,all_users,max_use_per_user,max_use,order_minimum,order_maximum,start_at,end_at,payment_method,max_value',
            'coupon_translations' => 'locale,title,coupon_id',
            'coupons_products' => 'coupon_id,product_id', 'coupons_categories' => 'coupon_id,category_id',
            'coupons_users' => 'coupon_id,user_id', 'coupons_roles' => 'coupon_id,role_id',
            'roles' => 'name', 'model_has_roles' => 'model_type,model_id,role_id',
        ] as $table => $fields) {
            DB::statement("create table $table(id integer primary key,$fields,created_at,updated_at,deleted_at)");
        }
        foreach ([
            'products' => 'cost points display_as quantity',
            'orders' => 'company_id branch_id b2b_type operator_id total_provider_invoice city_id district_id total_coupon points_used points_amount points_amount_used card_amount_used cash_amount_used has_been_refunded hide_payment_option online_payment_method',
            'order_items' => 'width height product_cost final_delete is_delivered', 'order_representatives' => 'to_time address_id',
            'order_transactions' => 'online_payment_method notes', 'payment_transactions' => 'stage gateway attempt_number wallet_bucket order_id succeeded_at failure_reason',
        ] as $table => $fields) {
            foreach (explode(' ', $fields) as $field) {
                if (! \Schema::hasColumn($table, $field)) {
                    DB::statement("alter table $table add column $field");
                }
            }
        }
        Event::fake(['eloquent.created: Core\Notification\Models\Notification', 'eloquent.created: Core\Orders\Models\OrderRepresentative']);
        DB::table('city_translations')->insert(['name' => 'الرياض', 'city_id' => 1, 'locale' => 'ar']);
        DB::table('users')->insert(['fullname' => 'test']);
        DB::table('addresses')->insert(['user_id' => 1, 'city_id' => 1, 'district_id' => 123]);
        (new NanoSeeder)->run();
        DB::statement('create table category_date_times(id integer primary key,type text,category_id integer,city_id integer,date text,"from" text,"to" text,order_count integer,receiver_count integer,delivery_count integer,creator_id integer,updater_id integer,created_at,updated_at,deleted_at)');
        (require base_path('packages/core/categories/src/database/migrations/2026_12_31_120000_enable_nano_delivery_slots.php'))->up();
    }

    public function test_demo_nano_orders_are_idempotent_and_do_not_trigger_side_effects(): void
    {
        DB::statement('alter table users add column is_active');
        DB::statement('alter table users add column is_allow_notify');
        $seeder = new \Database\Seeders\NanoDemoOrdersSeeder;
        $seeder->run();
        $seeder->run();

        $this->assertDatabaseHas('orders',['reference_id'=>'N-DEMO-01','status'=>'inspection_scheduled','paid'=>0]);
        $this->assertDatabaseHas('orders',['reference_id'=>'N-DEMO-02','status'=>'awaiting_approval','paid'=>0]);
        $this->assertDatabaseCount('orders',2);
        $this->assertDatabaseCount('nano_order_details',2);
        $this->assertDatabaseCount('order_quotes',1);
        $this->assertDatabaseCount('analytics_outbox',0);
        $this->assertDatabaseCount('payment_transactions',0);
        $this->assertDatabaseCount('notifications',0);
    }

    public function test_legacy_order_list_filters_joined_tables_without_exposing_nano(): void
    {
        DB::table('orders')->insert([
            ['type' => 'clothes', 'reference_id' => 'L1', 'order_price' => 10],
            ['type' => 'nano', 'reference_id' => 'N1', 'order_price' => 0],
        ]);
        request()->merge(['filters' => ['cancel_testing' => 1, 'type' => 'nano']]);
        $table = app(OrdersService::class)->dataTable(1);
        $this->assertSame(1, $table['recordsTotal']);
        $this->assertSame(0, $table['recordsFiltered']);
    }

    public function test_nano_import_uses_preferences_and_export_limits_order_type(): void
    {
        [$user,$order]=$this->fundedQuote();
        $this->withoutMiddleware();
        $this->actingAs($user);
        $catalog=app(NanoCatalog::class);
        $config=$catalog->settings();
        $row=[
            'request_key'=>(string) Str::uuid(), 'client_id'=>$user->id, 'address_id'=>1,
            'service'=>'furniture', 'slot'=>$catalog->slots($config,'furniture',1)[0],
            'items'=>json_encode([['product_id'=>$catalog->services($config)['furniture']['products'][0]['id'],'quantity'=>1]]),
        ];
        $url=route('dashboard.orders.import',['type'=>'nano']);
        $this->postJson($url,['data'=>[$row]])->assertStatus(422);
        $this->postJson($url,['data'=>[$row+['phone_share_consent'=>1]]])->assertOk();
        $this->postJson($url,['data'=>[$row+['phone_share_consent'=>1]]])->assertOk();
        $this->assertDatabaseCount('nano_order_details',2);
        DB::table('orders')->insert(['type'=>'clothes','reference_id'=>'L-EXPORT','order_price'=>10]);
        $this->assertSame(['nano','nano'], (new \Core\Orders\Exports\OrdersExport(false,[],'nano'))->collection()->pluck('type')->all());
    }

    public function test_product_page_urls_and_active_sidebar_use_the_stored_type(): void
    {
        $this->withoutMiddleware();
        foreach (['clothes','sales','nano'] as $type) {
            $id = DB::table('products')->insertGetId([
                'type'=>$type,'sku'=>'nav-'.$type,'price'=>10,'image'=>'','status'=>'active',
            ]);
            foreach (['show','edit'] as $action) {
                $name = 'dashboard.products.'.$action;
                $url = route($name,['id'=>$id,'type'=>$type]);
                $this->get(route($name,$id))->assertRedirect($url);
                $request = \Illuminate\Http\Request::create($url);
                $route = app('router')->getRoutes()->match($request);
                $request->setRouteResolver(static fn () => $route);
                app()->instance('request',$request);
                $menu = \Core\Admin\Services\DashboardService::getMenu();
                $groups = collect($menu)->filter(fn ($group) => collect($group['sub'] ?? [])->contains(
                    fn ($link) => ($link['route'] ?? null) === 'dashboard.products.index'
                        && ($link['routeArray']['type'] ?? null) === $type && $link['active']
                ));
                $this->assertCount(1,$groups);
                $this->assertTrue($groups->first()['active']);
            }
        }
    }

    public function test_catalog_washing_links_filter_the_shared_lists_without_redundant_tabs(): void
    {
        $this->withoutMiddleware();
        view()->replaceNamespace('admin',base_path('tests/Fixtures/nano'));
        DB::statement('create table cities(id integer primary key,deleted_at)');
        $washing = DB::table('categories')->insertGetId(['type'=>'clothes','slug'=>'wash-test','image'=>'']);
        DB::table('categories')->insert(['type'=>'services','slug'=>'service-test','image'=>'']);
        DB::table('products')->insert(['type'=>'clothes','category_id'=>$washing,'sku'=>'wash-test','price'=>10,'image'=>'','status'=>'active']);
        foreach (['categories','products'] as $section) {
            $route = 'dashboard.'.$section.'.index';
            $url = route($route,['type'=>'clothes']);
            $this->get($url)->assertOk()->assertDontSee('id="pills-tab"',false)
                ->assertSee('data-load="'.$url.'"',false);
            $view = app($section === 'categories'
                ? \Core\Categories\Controllers\Dashboard\CategoriesController::class
                : \Core\Products\Controllers\Dashboard\ProductsController::class)->index(request());
            $this->assertSame(1,$view->getData()['total']);
            foreach (['nano','sales'] as $type) {
                $typedUrl = route($route,['type'=>$type]);
                $this->get(route('dashboard.'.$section.'.'.$type,['trash'=>1]))
                    ->assertRedirect(route($route,['type'=>$type,'trash'=>1]));
                $this->get($typedUrl)->assertOk()->assertDontSee('id="pills-tab"',false)
                    ->assertSee('data-load="'.$typedUrl.'"',false);
            }
        }
    }

    public function test_app_settings_remain_available_before_migration_and_after_seed(): void
    {
        DB::statement('create table settings ("key" text, value text)');
        $this->withoutMiddleware();
        $seeded = $this->getJson('/api/app_settings')->assertOk()->assertJsonPath('data.nano_tab', false)->json('data');
        (require base_path('packages/core/orders/src/database/migrations/2026_12_30_120000_add_nano_orders.php'))->down();
        $legacy = $this->getJson('/api/app_settings')->assertOk()->assertJsonPath('data.nano_tab', false)->json('data');
        unset($legacy['nano_allowed_payment_methods'], $seeded['nano_allowed_payment_methods']);
        $this->assertSame($legacy, $seeded);
    }

    public function test_dashboard_can_edit_prices_and_schedules_without_reseeding(): void
    {
        $this->withoutMiddleware();
        $this->actingAs(User::findOrFail(1));
        DB::statement('create table cities(id integer primary key)');
        DB::table('cities')->insert(['id' => 1]);
        $catalog = app(NanoCatalog::class);
        $config = $catalog->settings();
        $catalog->saveGeneralSettings(['nano_tab'=>1,'nano_cities'=>[1],'nano_allowed_payment_methods'=>['card'],'nano_max_photos'=>2,'nano_contact_ar'=>'تواصل','nano_contact_en'=>'Contact']);
        $this->postJson(route('dashboard.products.create',['type'=>'nano']), ['type'=>'nano','category_id'=>$config['services']['carpet']['id'],'translations'=>['ar'=>['name'=>'يدوي'],'en'=>['name'=>'Handmade']],'price'=>130,'cost'=>0,'points'=>0,'sku'=>'nano-test','status'=>'active','prices_present'=>1,'prices'=>[['city_id'=>1,'price'=>150,'cost'=>0]]])->assertOk();
        $productId = DB::table('products')->where('sku','nano-test')->value('id');
        $this->get(route('dashboard.products.nano.edit',$productId))
            ->assertRedirect(route('dashboard.products.edit',['id'=>$productId,'type'=>'nano']));

        $this->assertSame($config['services']['carpet'],$catalog->settings()['services']['carpet']);
        (new NanoSeeder)->run();
        $config = $catalog->settings();
        $this->assertTrue($config['enabled']);
        $date=now('Asia/Riyadh')->addDays(20)->toDateString();
        $category=$config['services']['thermal']['id'];
        app(\Core\Categories\Services\CategoryDateTimesService::class)->createDateTimes('nano',$category,1,$date,$date,[],[],[
            ['from_time'=>'12:00','to_time'=>'13:00','receiver_count'=>1,'delivery_count'=>0],
        ]);
        $this->assertContains($date.' 12:00-13:00',$catalog->slots($config,'thermal',1));
        $this->assertNotContains($date.' 12:00-13:00',$catalog->slots($config,'carpet',1));
        $this->assertSame([], $catalog->slots($config,'thermal',999));
        $this->assertEquals(150, collect($catalog->services($config, false, 1)['carpet']['products'])->firstWhere('en', 'Handmade')['price']);
    }

    public function test_catalog_and_measurements(): void
    {
        $catalog = app(NanoCatalog::class);
        $config = $catalog->settings();
        $this->assertFalse($config['enabled']);
        $this->assertSame([1], $config['cities']);
        $services = $catalog->services($config);
        $this->assertCount(4, $services);
        $id = $services['carpet']['products'][0]['id'];
        DB::table('products')->whereId($id)->update(['price' => 100]);
        (new NanoSeeder)->run();
        $lines = $catalog->lines($catalog->services($config)['carpet'], [['product_id' => $id, 'width' => 1.5, 'height' => 3]]);
        $this->assertEquals(450, $lines[0]['total']);
        foreach (['thermal', 'marble'] as $key) {
            $item = ['product_id' => $services[$key]['products'][0]['id'], 'quantity' => 10];
            $this->assertNull($catalog->lines($services[$key], [$item])[0]['total']);
            $this->assertEquals(375, $catalog->lines($services[$key], [$item + ['unit_price' => 150, 'area' => 2.5]], true)[0]['total']);
        }
    }

    public function test_client_routes_validate_city_consent_and_keep_marketing_metadata(): void
    {
        $this->withoutMiddleware();
        $this->actingAs(User::findOrFail(1));
        $catalog = app(NanoCatalog::class);
        $config = $catalog->settings();
        $this->getJson('/api/client/nano/home')->assertOk()->assertJsonPath('data.enabled', false);
        $config['enabled'] = true;
        DB::table('nano_settings')->update(['config' => json_encode($config)]);
        DB::statement('create table sliders(id integer primary key,type text check (type in (\'services\',\'sales\',\'clothes\',\'host\',\'maid\')),status,category_id,city_id,image_ar,image_en,link,creator_id,updater_id,created_at,updated_at,deleted_at)');
        (require base_path('packages/core/categories/src/database/migrations/2026_12_31_140000_add_nano_slider_type.php'))->up();
        DB::statement('create table slider_views(id integer primary key,url,uuid,deleted_at)');
        $this->postJson(route('dashboard.sliders.create'), [
            'type' => 'nano', 'status' => 'active', 'image_ar' => 'global.jpg', 'image_en' => 'global-en.jpg',
        ])->assertOk();
        $this->assertDatabaseHas('sliders', ['type' => 'nano', 'category_id' => null, 'image_ar' => 'global.jpg']);
        foreach ([['nano','active',1],['clothes','active',1],['nano','active',2],['nano','not-active',1]] as [$type,$status,$city]) {
            DB::table('sliders')->insert(['type'=>$type,'status'=>$status,'city_id'=>$city,'image_ar'=>'a.jpg','image_en'=>'b.jpg']);
        }
        $this->getJson('/api/client/nano/home?address_id=1')->assertOk()->assertJsonCount(2,'data.sliders')
            ->assertJsonPath('data.sliders.0.image',url('storage/global.jpg'))
            ->assertJsonPath('data.sliders.1.image',url('storage/a.jpg'));
        DB::table('addresses')->insert(['user_id' => 1, 'city_id' => 2]);
        $this->getJson('/api/client/nano/slots?service=carpet&address_id=2')->assertStatus(422);
        $slot = $this->getJson('/api/client/nano/slots?service=carpet&address_id=1')->assertOk()->json('data.0');
        $product = $catalog->services($config)['carpet']['products'][0];
        $event = ['main_section' => 'nano', 'nano_service' => 'carpet', 'event_name' => 'view_item',
            'platform' => 'android', 'app_instance_id' => 'test-instance', 'event_id' => (string) Str::uuid(),
            'checkout_id' => (string) Str::uuid(), 'product_id' => $product['id']];
        $this->postJson('/api/client/analytics/checkout-events', $event)->assertOk();
        $this->postJson('/api/client/analytics/checkout-events', $event)->assertOk();
        $this->assertDatabaseCount('analytics_outbox', 1);
        $this->assertDatabaseCount('checkout_events', 1);
        $this->postJson('/api/client/analytics/checkout-events', ['event_name' => 'purchase'] + $event)->assertStatus(422);
        $input = ['address_id' => 1, 'service' => 'carpet', 'slot' => $slot,
            'items' => [['product_id' => $product['id'], 'width' => 2, 'height' => 3, 'unit_price' => 1]],
            'analytics_context' => ['platform' => 'android', 'app_instance_id' => 'test-instance', 'checkout_id' => $event['checkout_id']]];
        $headers = ['Idempotency-Key' => (string) Str::uuid()];
        $this->postJson('/api/client/nano/orders', $input, $headers)->assertStatus(422);
        $this->postJson('/api/client/nano/orders', $input + ['phone_share_consent' => true], $headers)
            ->assertSuccessful()->assertJsonPath('data.original.estimate', 1350)->assertJsonPath('data.hide_payment_option', true);
        $this->postJson('/api/client/nano/orders', ['phone_share_consent' => true, 'note' => 'Different request'] + $input, $headers)->assertStatus(409);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('checkout_events', ['order_id' => 1]);
        $this->assertDatabaseHas('order_analytics_contexts', ['app_instance_id' => 'test-instance']);
        $this->assertDatabaseHas('analytics_outbox', ['event_key' => 'ga4:lead_1']);
    }

    private function fundedQuote(): array
    {
        DB::table('users')->update(['wallet' => 500, 'points_balance' => 50000]);
        DB::table('wallet_transactions')->insert(['user_id' => 1, 'type' => 'deposit', 'status' => 'accepted', 'wallet_bucket' => 'cash', 'amount' => 500]);
        DB::table('points')->insert(['user_id' => 1, 'operation' => 'deposit', 'amount' => 50000]);
        $catalog = app(NanoCatalog::class);
        $config = $catalog->settings();
        $config['enabled'] = true;
        $config['methods'] = ['card', 'wallet', 'points'];
        DB::table('nano_settings')->update(['config' => json_encode($config)]);
        $user = User::findOrFail(1);
        $item = ['product_id' => $catalog->services($config)['furniture']['products'][0]['id'], 'quantity' => 2];
        $workflow = app(NanoWorkflow::class);
        $data = ['request_key' => (string) Str::uuid(), 'address_id' => 1, 'service' => 'furniture',
            'slot' => $catalog->slots($config, 'furniture', 1)[0], 'items' => [$item]];
        $order = $workflow->submit($user, $data, []);
        $this->assertSame($order->id, $workflow->submit($user, $data, [])->id);
        $this->assertSame('pending_contact', $order->status);
        $this->assertDatabaseCount('payment_transactions', 0);
        $workflow->change($order->id, 1, ['status' => 'awaiting_pricing']);
        $workflow->change($order->id, 1, ['status' => 'awaiting_approval', 'execute_date' => now()->addDays(2)->toDateString(),
            'from' => '10:00', 'to' => '11:00', 'items' => [$item + ['unit_price' => 200]]]);
        $order->refresh();

        return [$user, $order, ['quote_id' => $order->nanoQuote->id, 'expected_total' => 400]];
    }

    public function test_dashboard_cannot_convert_or_delete_a_wallet_hold(): void
    {
        [$user,$order,$input] = $this->fundedQuote();
        app(NanoCheckout::class)->approve($user, $order->id, $input + ['method' => 'card', 'wallet_amount' => 100, 'expected_card_amount' => 300], false);
        $id = $order->refresh()->nanoQuote->wallet_hold_id;
        $wallet = app(WalletTransactionsService::class);
        foreach ([fn () => $wallet->storeOrUpdate(['status' => 'accepted'], $id), fn () => $wallet->delete($id, true)] as $change) {
            try {
                $change();
                $this->fail('Reservation was editable');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('transaction_type', $error->errors());
            }
        }
        $this->assertDatabaseHas('wallet_transactions', ['id' => $id, 'status' => 'pending']);
    }

    public function test_dashboard_renders_order_and_locks_actions_while_paying(): void
    {
        [$user,$order,$input] = $this->fundedQuote();
        DB::statement('create table districts(id integer primary key, deleted_at)');
        view()->replaceNamespace('admin', base_path('tests/Fixtures/nano'));
        view()->share('errors', new ViewErrorBag);
        $dashboard = app(NanoController::class);
        $this->assertSame(route('dashboard.settings.settings'), $dashboard->settings()->getTargetUrl());
        $this->withoutMiddleware();
        $this->assertSame('index', app('router')->getRoutes()->match(\Illuminate\Http\Request::create(route('dashboard.products.index',['type'=>'nano']),'GET'))->getActionMethod());
        $this->assertSame('index', app('router')->getRoutes()->match(\Illuminate\Http\Request::create(route('dashboard.categories.index',['type'=>'nano']),'GET'))->getActionMethod());
        $this->assertSame('create', app('router')->getRoutes()->match(\Illuminate\Http\Request::create(route('dashboard.products.create',['type'=>'nano']),'GET'))->getActionMethod());
        $this->get(route('dashboard.category-date-times.nano'))->assertRedirect(route('dashboard.category-date-times.index',['type'=>'nano']));
        $overviewUrl = route('dashboard.orders.index',['type'=>'nano','nano_overview'=>1]);
        $this->get(route('dashboard.nano.index'))->assertRedirect($overviewUrl);
        DB::statement('create table cities(id integer primary key,deleted_at)');
        DB::statement('alter table users add column phone');
        DB::connection()->getPdo()->sqliteCreateFunction('CONCAT', static fn (...$parts) => implode('', $parts));
        $this->actingAs($user);
        \Illuminate\Support\Facades\Gate::before(static fn ($user, $ability) => (str_starts_with($ability, 'dashboard.orders.') || str_starts_with($ability, 'dashboard.nano.')) ? true : null);
        DB::statement('create table permissions(id integer primary key,name,guard_name)');
        DB::statement('create table role_has_permissions(permission_id integer,role_id integer)');
        DB::statement('create table model_has_permissions(permission_id integer,model_type text,model_id integer)');
        foreach ([[], ['type'=>'services']] as $filters) {
            $this->get(route('dashboard.orders.index',$filters))->assertOk()
                ->assertSee('id="view-datatable"',false)->assertSee('id="export"',false)
                ->assertSee(route('dashboard.orders.import'));
        }
        $this->get(route('dashboard.orders.index',['type'=>'nano']))->assertOk()
            ->assertSee('id="view-datatable"',false)->assertSee('id="visible_cols"',false)
            ->assertSee('id="collapseOne"',false)
            ->assertSee('data-type="nano"',false)->assertSee('data-type="all"',false)
            ->assertSee('aria-pressed="true"',false);
        DB::statement('create table profiles(id integer primary key,user_id,deleted_at)');
        DB::statement('create table invoices(id integer primary key,order_id,deleted_at)');
        DB::statement('create table settings ("key" text, value text)');
        $this->postJson(route('dashboard.orders.index',['type'=>'nano']), ['draw'=>1,'filters'=>['type'=>'nano']])
            ->assertOk()->assertJsonPath('recordsTotal',1)->assertJsonPath('recordsFiltered',1)
            ->assertJsonPath('orderCounts.active',1)->assertJsonPath('orderCounts.deleted',0)
            ->assertJsonPath('data.0.id',$order->id);
        $this->postJson(route('dashboard.orders.index'), ['draw'=>2])
            ->assertOk()->assertJsonPath('orderCounts.active',0)->assertJsonCount(0,'data');
        $this->postJson(route('dashboard.orders.index',['type'=>'nano','trash'=>1]), ['draw'=>1])
            ->assertOk()->assertJsonPath('recordsTotal',0)->assertJsonCount(0,'data');
        $this->get(route('dashboard.orders.show',$order->reference_id))
            ->assertRedirect(route('dashboard.nano.show',$order->id));
        $this->get($overviewUrl)->assertOk()
            ->assertSee('nano-overview__metrics',false)->assertSee('nano-overview__table',false)
            ->assertSee('nano-overview__detail',false)->assertSee('id="quote-form"',false)
            ->assertSee($order->reference_id)->assertDontSee('id="view-datatable"',false)
            ->assertDontSee('id="pills-tab"',false);
        $this->get($overviewUrl.'&status=finished&month=1')->assertOk()->assertSee('لا توجد طلبات مطابقة');
        $settings = view('settings::views.pages.settings.nano', [
            'nano'=>app(NanoCatalog::class)->settings(),
            'cities'=>collect([(object)['id'=>1,'name'=>'الرياض']]),
        ])->render();
        foreach (['nano_tab','nano_cities','nano_allowed_payment_methods','nano_max_photos','nano_contact_ar','nano_contact_en'] as $inputName) {
            $this->assertStringContainsString('id="'.$inputName.'"', $settings);
        }
        $this->assertStringContainsString('id="lines"', $dashboard->show($order->id)->render());
        app(NanoCheckout::class)->approve($user, $order->id, $input + ['method' => 'card'], false);
        $html = $dashboard->show($order->id)->render();
        $this->assertStringContainsString(PaymentTransaction::first()->transaction_id, $html);
        $this->assertStringNotContainsString('id="lines"', $html);
    }

    public function test_points_only_payment(): void
    {
        [$user,$order,$input] = $this->fundedQuote();
        $settings = new \ReflectionProperty(SettingsService::class, 'allSettings');
        $previous = $settings->getValue();
        $settings->setValue(null, ['riyal_per_point_redeem' => 100]);
        try {
            $checkout = app(NanoCheckout::class);
            $result = $checkout->approve($user, $order->id, $input + ['method' => 'points', 'points_amount' => 40000], false);
            $this->assertSame('paid', $result['state']);
            $this->assertEquals(10000, $user->refresh()->points_balance);
            $this->assertEquals(400, $order->refresh()->paid);
            $this->assertDatabaseCount('payment_transactions', 0);
        } finally {
            $settings->setValue(null, $previous);
        }
    }

    public function test_mixed_payment_expiry_and_settlement(): void
    {
        [$user,$order,$input] = $this->fundedQuote();
        $settings = new \ReflectionProperty(SettingsService::class, 'allSettings');
        $previous = $settings->getValue();
        $settings->setValue(null, ['riyal_per_point_redeem' => 100]);
        try {
            $checkout = app(NanoCheckout::class);
            $input += ['method' => 'card', 'points_amount' => 1000, 'wallet_amount' => 100, 'expected_card_amount' => 290];
            $this->assertEquals(290, $checkout->approve($user, $order->id, $input, true)['card_amount']);
            $checkout->approve($user, $order->id, $input, false);
            $this->assertEquals(400, $user->refresh()->wallet);
            $this->assertEquals(49000, $user->points_balance);
            $this->travel(16)->minutes();
            $this->artisan('nano:expire-unused')->assertSuccessful();
            $this->assertEquals(500, $user->refresh()->wallet);
            $this->assertEquals(50000, $user->points_balance);
            $this->assertSame('open', $order->refresh()->nanoQuote->state);
            $checkout->approve($user, $order->id, $input, false);
            $tx = PaymentTransaction::latest('id')->first();
            $this->assertTrue($checkout->claim($tx->id));
            $this->assertFalse($checkout->claim($tx->id));
            $this->travel(16)->minutes();
            $checkout->expireUnused($tx->id);
            $this->assertSame('paying', $order->refresh()->nanoQuote->state);
            $gateway = app(PaymentGatewayController::class);
            $result = ['success' => true, 'data' => ['InvoiceStatus' => 'Paid', 'InvoiceId' => '620', 'CustomerReference' => $tx->transaction_id, 'InvoiceValue' => '290', 'InvoiceDisplayValue' => '290.00 SAR']];
            $this->assertTrue($gateway->reconcileConfirmedPayment($tx, $result));
            $this->assertFalse($gateway->reconcileConfirmedPayment($tx, $result));
            $this->assertEquals(400, $order->refresh()->paid);
            $this->assertEquals(400, $user->refresh()->wallet);
            $this->assertEquals(49000, $user->points_balance);
        } finally {
            $settings->setValue(null, $previous);
        }
    }

    public function test_verified_expiry_then_wallet_payment(): void
    {
        [$user,$order,$input] = $this->fundedQuote();
        $checkout = app(NanoCheckout::class);
        $checkout->approve($user, $order->id, $input + ['method' => 'card', 'wallet_amount' => 100, 'expected_card_amount' => 300], false);
        $tx = PaymentTransaction::first();
        $gateway = app(PaymentGatewayController::class);
        $result = ['success' => true, 'data' => ['InvoiceStatus' => 'Pending', 'InvoiceId' => '620', 'CustomerReference' => $tx->transaction_id, 'InvoiceValue' => '300', 'InvoiceDisplayValue' => '300.00 SAR']];
        $this->assertFalse($gateway->reconcileClosedNanoInvoice($tx, $result));
        $result['data']['InvoiceStatus'] = 'Expired';
        $this->assertTrue($gateway->reconcileClosedNanoInvoice($tx, $result));
        $this->assertFalse($gateway->reconcileClosedNanoInvoice($tx, $result));
        $checkout->approve($user, $order->id, $input + ['method' => 'wallet'], false);
        $this->assertEquals(100, $user->refresh()->wallet);
        $this->assertEquals(400, $order->refresh()->paid);
    }

    public function test_validation_rejection_can_retry_but_timeout_cannot_charge_twice(): void
    {
        [$user,$order,$input] = $this->fundedQuote();
        app(NanoCheckout::class)->approve($user, $order->id, $input + ['method' => 'card'], false);
        $tx = PaymentTransaction::first();
        $request = Request::create('/', 'POST', ['session_id' => 'test-session']);
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['*' => Http::sequence()->push(['IsSuccess' => false, 'Data' => null, 'ValidationErrors' => [['Name' => 'SessionId']]], 400)->push([], 504)]);
        $gateway = app(PaymentGatewayController::class);
        $this->assertSame(400, $gateway->executeEmbeddedPayment($request, $tx->transaction_id)->getStatusCode());
        $this->assertSame('nano_payment', $tx->refresh()->stage);
        $this->assertSame(400, $gateway->executeEmbeddedPayment($request, $tx->transaction_id)->getStatusCode());
        $this->assertSame('nano_submitted', $tx->refresh()->stage);
        $this->assertSame(409, $gateway->executeEmbeddedPayment($request, $tx->transaction_id)->getStatusCode());
        Http::assertSentCount(2);
    }

    public function test_recover_invoice_requires_verified_reference_and_value(): void
    {
        [$user,$order,$input] = $this->fundedQuote();
        $checkout = app(NanoCheckout::class);
        $checkout->approve($user, $order->id, $input + ['method' => 'card'], false);
        $tx = PaymentTransaction::first();
        $this->assertTrue($checkout->claim($tx->id));
        $invoice = ['InvoiceId' => '620', 'CustomerReference' => $tx->transaction_id, 'InvoiceValue' => '400', 'InvoiceDisplayValue' => '400.00 SAR'];
        $this->mock(MyFatoorahService::class)->shouldReceive('getPaymentStatus')
            ->with('620', 'InvoiceId')->times(3)->andReturn(
                ['success' => true, 'data' => ['InvoiceStatus' => 'Paid', 'InvoiceValue' => 1] + $invoice],
                ['success' => true, 'data' => ['InvoiceStatus' => 'Pending'] + $invoice],
                ['success' => true, 'data' => ['InvoiceStatus' => 'Paid'] + $invoice]
            );
        $args = ['reference' => $tx->transaction_id, 'invoice' => '620'];
        $this->artisan('nano:verify-invoice', $args)->assertFailed();
        $this->assertNull($tx->refresh()->gateway_transaction_id);
        $this->artisan('nano:verify-invoice', $args)->assertSuccessful();
        $this->assertEquals('620', $tx->refresh()->gateway_transaction_id);
        $this->assertEquals('pending', $tx->status);
        $this->artisan('nano:verify-invoice', $args)->assertSuccessful();
        $this->assertSame('confirmed', $order->refresh()->status);
    }

    public function test_inspection_retry_and_verified_settlement(): void
    {
        $catalog = app(NanoCatalog::class);
        $config = $catalog->settings();
        $config['enabled'] = true;
        DB::table('nano_settings')->update(['config' => json_encode($config)]);
        $user = User::findOrFail(1);
        $item = ['product_id' => $catalog->services($config)['furniture']['products'][0]['id'], 'quantity' => 2];
        $workflow = app(NanoWorkflow::class);
        $data = ['request_key' => (string) Str::uuid(), 'address_id' => 1, 'service' => 'furniture',
            'slot' => $catalog->slots($config, 'furniture', 1)[0], 'items' => [$item]];
        $data['analytics_context'] = ['platform' => 'ios', 'app_instance_id' => 'test-instance'];
        $order = $workflow->submit($user, $data, []);
        $this->assertSame($order->id, $workflow->submit($user, $data, [])->id);
        $this->assertSame('pending_contact', $order->status);
        $this->assertDatabaseCount('payment_transactions', 0);
        $workflow->change($order->id, 1, ['status' => 'awaiting_pricing']);
        $workflow->change($order->id, 1, ['status' => 'awaiting_approval', 'execute_date' => now()->addDays(2)->toDateString(),
            'from' => '10:00', 'to' => '11:00', 'items' => [$item + ['unit_price' => 200]]]);
        $order->refresh();
        $this->assertEquals(450, $order->nanoDetail->original['estimate']);
        $checkout = app(NanoCheckout::class);
        $input = ['method' => 'card', 'quote_id' => $order->nanoQuote->id, 'expected_total' => 400];
        $this->assertEquals(400, $checkout->approve($user, $order->id, $input, true)['total']);
        DB::table('coupons')->where('code', 'NANO20')->update(['status' => 'active']);
        $this->assertEquals(320, $checkout->approve($user, $order->id, $input + ['coupon_code' => 'NANO20'], true)['total']);
        $this->withoutMiddleware();
        $this->actingAs($user);
        $url = '/api/client/nano/orders/'.$order->id.'/approve';
        $this->postJson($url, ['expected_total' => 1] + $input)->assertStatus(409);
        $this->postJson($url, ['quote_id' => 999] + $input)->assertStatus(409);
        $this->postJson($url, ['method' => 'cash'] + $input)->assertStatus(422);
        $this->assertDatabaseCount('payment_transactions', 0);
        DB::table('users')->insert(['fullname' => 'another client']);
        $this->actingAs(User::findOrFail(2));
        $this->postJson($url, $input)->assertNotFound();
        $this->actingAs($user);
        $first = $checkout->approve($user, $order->id, $input, false);
        $this->assertEquals($first, $checkout->approve($user, $order->id, $input, false));
        $this->assertDatabaseCount('payment_transactions', 1);
        $checkout->gateway(PaymentTransaction::first(), false);
        $this->assertSame('awaiting_approval', $order->refresh()->status);
        $checkout->approve($user, $order->id, $input, false);
        $transaction = PaymentTransaction::latest('id')->first();
        $result = ['success' => true, 'data' => ['InvoiceStatus' => 'Paid', 'InvoiceId' => '620',
            'CustomerReference' => $transaction->transaction_id, 'InvoiceValue' => '400', 'InvoiceDisplayValue' => '400.00 SAR']];
        $gateway = app(PaymentGatewayController::class);
        $this->assertTrue($gateway->reconcileConfirmedPayment($transaction, $result));
        $this->assertFalse($gateway->reconcileConfirmedPayment($transaction, $result));
        $this->assertSame('confirmed', $order->refresh()->status);
        $this->assertEquals(400, $order->paid);
        $this->assertDatabaseCount('order_transactions', 1);
        $this->assertDatabaseHas('analytics_outbox', ['event_name' => 'generate_lead']);
        $this->assertDatabaseMissing('analytics_outbox', ['event_name' => 'purchase']);
        $this->mock(InvoiceService::class)->shouldReceive('generateInvoice')->once()->andReturnNull();
        $this->mock(OrderLoyaltyService::class)->shouldReceive('awardForFinishedOrder')->once()->andReturnNull();
        foreach (['in_the_way', 'started', 'finished'] as $state) {
            $workflow->change($order->id, 1, ['status' => $state]);
        }
        $this->assertDatabaseHas('analytics_outbox', ['event_key' => 'ga4:nano_'.$order->id, 'status' => 'pending']);
        $this->assertDatabaseHas('analytics_outbox', ['event_key' => 'branch:nano_'.$order->id, 'status' => 'pending']);
        Http::swap(new Factory);
        Http::preventStrayRequests();
        config(['analytics.ga4.ios.firebase_app_id' => 'test-app', 'analytics.ga4.ios.api_secret' => 'test-secret', 'analytics.branch.ios_key' => 'key_test_example']);
        Http::fake(['www.google-analytics.com/*' => Http::response('', 204), 'api2.branch.io/*' => Http::response([], 200)]);
        $this->artisan('analytics:send-outbox')->assertSuccessful();
        $this->assertEquals(2, DB::table('analytics_outbox')->where('event_name', 'purchase')->where('status', 'sent')->count());
        $sent = Http::recorded()->count();
        $this->assertGreaterThanOrEqual(2, $sent);
        $this->artisan('analytics:send-outbox')->assertSuccessful();
        Http::assertSentCount($sent);
        $this->assertDatabaseCount('order_transactions', 1);
    }
}
