<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nano_settings', function (Blueprint $table) {
            $table->id();
            $table->json('config');
            $table->timestamps();
        });
        Schema::create('nano_order_details', function (Blueprint $table) {
            $table->foreignId('order_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('client_id');
            $table->uuid('request_key');
            $table->unique(['client_id', 'request_key']);
            $table->string('service', 24);
            $table->json('original');
            $table->dateTime('inspection_at')->nullable();
            $table->json('history');
            $table->timestamps();
        });
        Schema::create('order_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by');
            $table->json('lines');
            $table->decimal('gross', 12, 2);
            $table->dateTime('execute_at');
            $table->time('execute_to');
            $table->string('note', 1000)->nullable();
            $table->string('state', 24)->default('open');
            $table->json('checkout')->nullable();
            $table->unsignedBigInteger('wallet_hold_id')->nullable();
            $table->unsignedBigInteger('point_hold_id')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_quotes');
        Schema::dropIfExists('nano_order_details');
        Schema::dropIfExists('nano_settings');
    }
};
