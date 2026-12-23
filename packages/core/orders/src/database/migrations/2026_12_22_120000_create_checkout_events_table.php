<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkout_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->uuid('checkout_id')->index();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_name', 40);
            $table->string('order_mode', 40)->nullable();
            $table->string('main_section', 64)->nullable();
            $table->string('platform', 16)->nullable();
            $table->string('app_version', 100)->nullable();
            $table->unsignedBigInteger('city_id')->nullable();
            $table->unsignedBigInteger('district_id')->nullable();
            $table->string('coverage_status', 32)->nullable();
            $table->string('location_permission', 24)->nullable();
            $table->decimal('cart_value', 10, 2)->nullable();
            $table->unsignedSmallInteger('cart_item_count')->nullable();
            $table->string('block_reason', 64)->nullable();
            $table->string('checkout_step', 32)->nullable();
            $table->string('payment_method', 32)->nullable();
            $table->string('failure_code', 40)->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->timestamps();

            $table->index(['checkout_id', 'event_name']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_events');
    }
};
