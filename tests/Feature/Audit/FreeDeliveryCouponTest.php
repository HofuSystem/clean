<?php

namespace Tests\Feature\Audit;

use Core\Orders\Models\Order;
use Core\Orders\Services\OrdersService;
use Core\Settings\Services\SettingsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class FreeDeliveryCouponTest extends IsolatedAuditTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        Schema::create('settings', function (Blueprint $table): void {
            $table->id(); $table->string('key'); $table->text('value')->nullable();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->id(); $table->string('b2b_type')->nullable(); $table->integer('coupon_id')->nullable();
            $table->string('type')->nullable(); $table->integer('city_id')->nullable(); $table->integer('district_id')->nullable();
            $table->text('coupon_data')->nullable(); $table->decimal('delivery_price')->default(0);
            $table->decimal('order_price')->default(0); $table->decimal('total_coupon')->default(0);
            $table->decimal('total_price')->default(0); $table->decimal('cashback')->nullable();
            $table->string('wash_type')->nullable(); $table->timestamps(); $table->softDeletes();
            $table->string('status')->nullable(); $table->string('reference_id')->nullable();
            $table->integer('client_id')->nullable(); $table->string('pay_type')->nullable();
            $table->text('order_status_times')->nullable(); $table->string('note')->nullable();
            $table->boolean('is_admin_accepted')->default(false);
            $table->boolean('wallet_used')->default(false); $table->boolean('points_used')->default(false);
            $table->decimal('paid')->default(0); $table->decimal('wallet_amount_used')->default(0);
            $table->decimal('points_amount_used')->default(0);
        });
        Schema::create('addresses', function (Blueprint $table): void {
            $table->id(); $table->softDeletes();
        });
        Schema::create('company_branches', function (Blueprint $table): void {
            $table->id(); $table->softDeletes();
        });
        Schema::create('coupons', function (Blueprint $table): void {
            $table->id(); $table->softDeletes();
        });
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id(); $table->integer('order_id'); $table->decimal('product_price');
            $table->integer('product_id')->nullable(); $table->text('product_data')->nullable();
            $table->decimal('product_cost')->default(0); $table->integer('quantity');
            $table->decimal('height')->nullable(); $table->decimal('width')->nullable();
            $table->text('customizations')->nullable(); $table->string('wash_type')->nullable(); $table->softDeletes();
        });
        Schema::create('order_types_of_datas', function (Blueprint $table): void {
            $table->id(); $table->integer('order_id'); $table->string('key'); $table->string('value');
            $table->timestamps(); $table->softDeletes();
        });
        Schema::create('delivery_prices', function (Blueprint $table): void {
            $table->id(); $table->integer('category_id')->nullable(); $table->integer('city_id')->nullable();
            $table->integer('district_id')->nullable(); $table->decimal('price'); $table->decimal('free_delivery')->nullable(); $table->softDeletes();
        });
        DB::table('settings')->insert([['key' => 'free_delivery', 'value' => '100'], ['key' => 'delivery_charge', 'value' => '12']]);
        (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);
    }

    protected function tearDown(): void
    {
        (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);
        parent::tearDown();
    }

    public function test_recalculation_compares_after_coupon_at_and_around_configured_threshold(): void
    {
        $service = Mockery::mock(OrdersService::class)->makePartial();
        $service->shouldReceive('calcOriginalProductsTotal')->andReturnNull();
        foreach ([119 => 12, 120 => 0, 121 => 0] as $subtotal => $expectedDelivery) {
            $id = DB::table('orders')->insertGetId([
                'coupon_data' => json_encode(['type' => 'value', 'value' => 20]),
                'delivery_price' => 12,
            ]);
            DB::table('order_items')->insert(['order_id' => $id, 'product_price' => $subtotal, 'quantity' => 1]);
            Order::withoutEvents(fn () => $service->reCalcOrder($id));
            $order = DB::table('orders')->find($id);
            $this->assertEquals($expectedDelivery, $order->delivery_price);
            $this->assertEquals($subtotal - 20 + $expectedDelivery, $order->total_price);
        }

        DB::table('settings')->where('key', 'free_delivery')->update(['value' => '130']);
        Cache::forget('app_database_settings');
        (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);
        $id = DB::table('orders')->insertGetId(['coupon_data' => json_encode(['type' => 'value', 'value' => 20]), 'delivery_price' => 12]);
        DB::table('order_items')->insert(['order_id' => $id, 'product_price' => 100, 'quantity' => 1]);
        Order::withoutEvents(fn () => $service->reCalcOrder($id));
        $this->assertEquals(12, DB::table('orders')->where('id', $id)->value('delivery_price'));
    }

    public function test_missing_threshold_does_not_make_recalculated_delivery_free(): void
    {
        DB::table('settings')->where('key', 'free_delivery')->update(['value' => null]);
        Cache::forget('app_database_settings');
        (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);
        $service = Mockery::mock(OrdersService::class)->makePartial();
        $service->shouldReceive('calcOriginalProductsTotal')->andReturnNull();
        $id = DB::table('orders')->insertGetId(['delivery_price' => 12]);
        DB::table('order_items')->insert(['order_id' => $id, 'product_price' => 100, 'quantity' => 1]);

        Order::withoutEvents(fn () => $service->reCalcOrder($id));

        $this->assertEquals(12, DB::table('orders')->where('id', $id)->value('delivery_price'));
        $this->assertEquals(112, DB::table('orders')->where('id', $id)->value('total_price'));

        DB::table('settings')->where('key', 'free_delivery')->update(['value' => '-1']);
        Cache::forget('app_database_settings');
        (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);
        Order::withoutEvents(fn () => $service->reCalcOrder($id));
        $this->assertEquals(12, DB::table('orders')->where('id', $id)->value('delivery_price'));
    }

    public function test_recalculation_preserves_the_checkout_fee_on_both_sides_of_the_threshold(): void
    {
        $service = Mockery::mock(OrdersService::class)->makePartial();
        $service->shouldReceive('calcOriginalProductsTotal')->andReturnNull();
        $service->shouldReceive('queueNewOrderTelegramNotification');
        foreach ([[75, 0], [150, 18]] as [$subtotal, $quotedFee]) {
            $order = Order::withoutEvents(fn () => $service->createOrder([
                'type' => 'clothes', 'delivery_price' => $quotedFee, 'status' => 'pending_payment',
                'pay_type' => 'cash', 'district_id' => 12, 'city_id' => 3,
            ], user: (object) ['id' => 1], fromMobile: true));
            $id = $order->id;
            DB::table('orders')->where('id', $id)->update([
                'coupon_data' => json_encode(['type' => 'value', 'value' => 20]),
            ]);
            DB::table('order_items')->insert(['order_id' => $id, 'product_price' => $subtotal, 'quantity' => 1]);

            $order = Order::withoutEvents(fn () => $service->reCalcOrder($id));

            $this->assertEquals($quotedFee, $order->delivery_price);
            $this->assertEquals($subtotal - 20 + $quotedFee, $order->total_price);
        }
    }

    public function test_sorted_order_reuses_area_quote_for_pricing_and_respects_manual_override(): void
    {
        DB::table('delivery_prices')->insert([
            ['category_id' => 8, 'city_id' => 3, 'district_id' => 12, 'price' => 18, 'free_delivery' => 120],
            ['category_id' => 8, 'city_id' => 3, 'district_id' => 99, 'price' => 30, 'free_delivery' => 200],
        ]);
        $service = Mockery::mock(OrdersService::class)->makePartial();
        $service->shouldReceive('calcOriginalProductsTotal')->andReturnNull();
        $service->shouldReceive('queueNewOrderTelegramNotification');
        $order = Order::withoutEvents(fn () => $service->createOrder([
            'type' => 'fastorder', 'delivery_price' => 0, 'status' => 'pending_payment',
            'pay_type' => 'cash', 'district_id' => 12, 'city_id' => 3,
        ], user: (object) ['id' => 1], fromMobile: true));
        $id = $order->id;
        DB::table('order_items')->insert([
            'order_id' => $id, 'product_data' => json_encode(['category_id' => 8]), 'product_price' => 110, 'quantity' => 1,
        ]);

        $order = Order::withoutEvents(fn () => $service->reCalcOrder($id));
        $this->assertEquals(18, $order->delivery_price);
        DB::table('order_items')->where('order_id', $id)->update(['product_price' => 120]);
        $order = Order::withoutEvents(fn () => $service->reCalcOrder($id));
        $this->assertEquals(0, $order->delivery_price);

        Order::withoutEvents(fn () => $service->updateDeliveryPrice([$id], 7));
        $order = Order::withoutEvents(fn () => $service->reCalcOrder($id));
        $this->assertEquals(7, $order->delivery_price);
        $this->assertEquals(127, $order->total_price);
    }
}
