<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('acq_source')->nullable();
            $table->string('acq_campaign')->nullable();
            $table->string('acq_platform')->nullable();
            $table->json('acq_raw')->nullable();
            $table->timestamp('acq_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'acq_source',
                'acq_campaign',
                'acq_platform',
                'acq_raw',
                'acq_at',
            ]);
        });
    }
};
