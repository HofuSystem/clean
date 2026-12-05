<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('user_attributions', function (Blueprint $table): void {
            $table->text('referring_link')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Do not truncate links saved after this migration.
    }
};
