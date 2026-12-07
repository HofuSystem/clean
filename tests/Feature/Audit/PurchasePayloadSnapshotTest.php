<?php

namespace Tests\Feature\Audit;

use Core\Orders\Models\Order;
use Core\Orders\Services\PurchasePayloadBuilder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IsolatedAuditTestCase;

class PurchasePayloadSnapshotTest extends IsolatedAuditTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('orders', function (Blueprint $t): void {
            $t->id(); $t->decimal('order_price'); $t->decimal('total_coupon'); $t->decimal('delivery_price');
            $t->decimal('total_price'); $t->decimal('wallet_amount_used')->default(0); $t->decimal('points_amount_used')->default(0);
            $t->boolean('points_used')->default(false); $t->decimal('points_amount')->default(0); $t->softDeletes();
        });
        Schema::create('order_items', function (Blueprint $t): void {
            $t->id(); $t->integer('order_id'); $t->integer('product_id')->nullable(); $t->text('product_data')->nullable();
            $t->decimal('product_price'); $t->integer('quantity'); $t->decimal('height')->nullable(); $t->decimal('width')->nullable();
            $t->text('customizations')->nullable(); $t->softDeletes();
        });
        Schema::create('wallet_transactions', function (Blueprint $t): void {
            $t->id(); $t->integer('order_id'); $t->string('type'); $t->string('status');
            $t->decimal('amount'); $t->string('wallet_bucket')->nullable(); $t->softDeletes();
        });
    }

    public function test_financial_snapshot_reconciles_discount_shipping_wallet_and_points(): void
    {
        $id = DB::table('orders')->insertGetId(['order_price' => 115, 'total_coupon' => 11.5, 'delivery_price' => 5,
            'total_price' => 108.5, 'wallet_amount_used' => 25, 'points_amount_used' => 3, 'points_used' => true, 'points_amount' => 300]);
        DB::table('order_items')->insert(['order_id' => $id, 'product_price' => 115, 'quantity' => 1, 'product_data' => '{"name":"Test item"}']);
        DB::table('wallet_transactions')->insert([
            ['order_id' => $id, 'type' => 'withdraw', 'status' => 'accepted', 'amount' => 20, 'wallet_bucket' => 'funded'],
            ['order_id' => $id, 'type' => 'withdraw', 'status' => 'accepted', 'amount' => 5, 'wallet_bucket' => 'promotional'],
        ]);
        $result = app(PurchasePayloadBuilder::class)->build(Order::findOrFail($id));
        $this->assertTrue($result['ready']);
        $payload = $result['payload'];
        $this->assertEquals(90, $payload['value']);
        $this->assertEquals(13.5, $payload['tax']);
        $this->assertEquals(5, $payload['shipping']);
        $this->assertEquals(20, $payload['funded_wallet_used']);
        $this->assertEquals(5, $payload['promo_wallet_used']);
        $this->assertEquals(3, $payload['loyalty_value_used']);
        $this->assertEquals(300, $payload['loyalty_points_used']);
        $this->assertEquals(108.5, $payload['value'] + $payload['tax'] + $payload['shipping']);
    }

    public function test_mismatched_items_are_blocked_instead_of_guessing(): void
    {
        $id = DB::table('orders')->insertGetId(['order_price' => 115, 'total_coupon' => 0, 'delivery_price' => 0, 'total_price' => 115]);
        DB::table('order_items')->insert(['order_id' => $id, 'product_price' => 90, 'quantity' => 1]);
        $this->assertSame(['ready' => false, 'reason' => 'purchase_item_total_mismatch'], app(PurchasePayloadBuilder::class)->build(Order::findOrFail($id)));
    }
}
