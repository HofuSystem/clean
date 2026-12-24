<?php

use App\Support\InitializeHomepageCopy;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $id = DB::table('pages')->where('slug', 'home')->where('is_active', true)->whereNull('deleted_at')->value('id');
        if ($id) {
            InitializeHomepageCopy::run($id);
        }
    }

    public function down(): void
    {
        // Keep CMS content, which may have been edited after the migration.
    }
};
