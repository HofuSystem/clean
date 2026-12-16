<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_acquisitions')) {
            Schema::create('user_acquisitions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unique('user_id');
                $table->string('acq_source')->nullable();
                $table->string('acq_campaign')->nullable();
                $table->string('acq_platform')->nullable();
                $table->json('acq_raw')->nullable();
                $table->timestamp('acq_at')->nullable();
            });
        }

        if (Schema::hasColumn('users', 'acq_source')) {
            DB::table('users')
                ->select('id', 'acq_source', 'acq_campaign', 'acq_platform', 'acq_raw', 'acq_at')
                ->where(function ($query) {
                    $query->whereNotNull('acq_source')
                        ->orWhereNotNull('acq_campaign')
                        ->orWhereNotNull('acq_platform')
                        ->orWhereNotNull('acq_raw')
                        ->orWhereNotNull('acq_at');
                })
                ->orderBy('id')
                ->chunkById(500, function ($users) {
                    $rows = $users->map(fn ($user) => [
                        'user_id' => $user->id,
                        'acq_source' => $user->acq_source,
                        'acq_campaign' => $user->acq_campaign,
                        'acq_platform' => $user->acq_platform,
                        'acq_raw' => $user->acq_raw,
                        'acq_at' => $user->acq_at,
                    ])->all();

                    DB::table('user_acquisitions')->insertOrIgnore($rows);
                });

            if (DB::connection()->getDriverName() === 'mysql') {
                DB::statement('ALTER TABLE users DROP COLUMN acq_source, DROP COLUMN acq_campaign, DROP COLUMN acq_platform, DROP COLUMN acq_raw, DROP COLUMN acq_at, ALGORITHM=INPLACE, LOCK=NONE');
            } else {
                Schema::table('users', function (Blueprint $table) {
                    $table->dropColumn(['acq_source', 'acq_campaign', 'acq_platform', 'acq_raw', 'acq_at']);
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('user_acquisitions') && !Schema::hasColumn('users', 'acq_source')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('acq_source')->nullable();
                $table->string('acq_campaign')->nullable();
                $table->string('acq_platform')->nullable();
                $table->json('acq_raw')->nullable();
                $table->timestamp('acq_at')->nullable();
            });
        }

        if (Schema::hasTable('user_acquisitions') && Schema::hasColumn('users', 'acq_source')) {
            DB::table('user_acquisitions')
                ->orderBy('id')
                ->chunkById(500, function ($acquisitions) {
                    foreach ($acquisitions as $acquisition) {
                        DB::table('users')
                            ->where('id', $acquisition->user_id)
                            ->whereNull('acq_source')
                            ->update([
                                'acq_source' => $acquisition->acq_source,
                                'acq_campaign' => $acquisition->acq_campaign,
                                'acq_platform' => $acquisition->acq_platform,
                                'acq_raw' => $acquisition->acq_raw,
                                'acq_at' => $acquisition->acq_at,
                            ]);
                    }
                });
        }

        Schema::dropIfExists('user_acquisitions');
    }
};
