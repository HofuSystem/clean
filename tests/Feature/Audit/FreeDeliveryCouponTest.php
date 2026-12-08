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
            $table->text('coupon_data')->nullable(); $table->decimal('delivery_price')->default(0);
            $table->decimal('order_price')->default(0); $table->decimal('total_coupon')->default(0);
            $table->decimal('total_price')->default(0); $table->decimal('cashback')->nullable();
            $table->string('wash_type')->nullable(); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id(); $table->integer('order_id'); $table->decimal('product_price');
            $table->decimal('product_cost')->default(0); $table->integer('quantity');
            $table->decimal('height')->nullable(); $table->decimal('width')->nullable();
            $table->text('customizations')->nullable(); $table->string('wash_type')->nullable(); $table->softDeletes();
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
}
