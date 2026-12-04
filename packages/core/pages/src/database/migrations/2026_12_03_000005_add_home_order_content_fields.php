<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pages', fn (Blueprint $table) => $table->boolean('home_orders_managed')->default(false));
        Schema::table('section_translations', fn (Blueprint $table) => $table->text('steps_text')->nullable());
    }

    public function down(): void
    {
        Schema::table('section_translations', fn (Blueprint $table) => $table->dropColumn('steps_text'));
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn('home_orders_managed'));
    }
};
