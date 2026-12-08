<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $old = 'home-services-platform-saudi-arabia';
            $new = 'digital-laundry-platform-riyadh';
            $article = DB::table('blogs')->where('slug', $old)
                ->whereNull('deleted_at')->lockForUpdate()->first();

            if (!$article || DB::table('blogs')->where('slug', $new)->exists()
                || DB::table('blog_slug_redirects')->whereIn('old_slug', [$old, $new])->exists()) {
                return;
            }

            DB::table('blogs')->where('id', $article->id)->update(['slug' => $new]);
            DB::table('blog_slug_redirects')->where('new_slug', $old)->update(['new_slug' => $new, 'updated_at' => now()]);
            DB::table('blog_slug_redirects')->insert([
                'old_slug' => $old,
                'new_slug' => $new,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        // Preserve the canonical URL and inbound links.
    }
};
