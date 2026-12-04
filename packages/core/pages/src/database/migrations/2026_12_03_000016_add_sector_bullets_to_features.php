<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('features', fn (Blueprint $table) => $table->boolean('sector_bullets_managed')->default(false));
        Schema::table('feature_translations', fn (Blueprint $table) => $table->text('bullets_text')->nullable());
    }

    public function down(): void
    {
        Schema::table('feature_translations', fn (Blueprint $table) => $table->dropColumn('bullets_text'));
        Schema::table('features', fn (Blueprint $table) => $table->dropColumn('sector_bullets_managed'));
    }
};
