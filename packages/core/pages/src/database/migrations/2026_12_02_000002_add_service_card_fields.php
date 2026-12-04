<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->string('link_url', 500)->nullable();
            $table->string('icon_class', 120)->nullable();
        });
        Schema::table('section_translations', function (Blueprint $table) {
            $table->string('link_text', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('section_translations', fn (Blueprint $table) => $table->dropColumn('link_text'));
        Schema::table('sections', fn (Blueprint $table) => $table->dropColumn(['link_url', 'icon_class']));
    }
};
