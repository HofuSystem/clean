<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('district_slot_exclusions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->constrained('districts')->cascadeOnDelete();
            $table->string('type', 32);
            $table->time('from');
            $table->time('to');
            $table->timestamps();
            $table->unique(['district_id', 'type', 'from', 'to'], 'district_slot_exclusions_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('district_slot_exclusions');
    }
};
