<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('faqs', fn (Blueprint $table) => $table->unsignedInteger('sort_order')->nullable());
        DB::table('faqs')->whereNull('sort_order')->update(['sort_order' => DB::raw('id')]);
    }

    public function down(): void
    {
        Schema::table('faqs', fn (Blueprint $table) => $table->dropColumn('sort_order'));
    }
};
