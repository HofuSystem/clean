<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('b2b_leads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->uuid('event_id')->unique();
            $table->string('company_name');
            $table->string('contact_person');
            $table->string('sector', 80);
            $table->string('volume_band', 32);
            $table->string('language', 2);
            $table->json('campaign')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('b2b_leads');
    }
};
