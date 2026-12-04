<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::transaction(function () {
            $old = 'termite-control-saudi-arabia';
            $new = 'clean-station-app-features';
            $article = DB::table('blogs')->where('id', 12)->first();
            if (!$article || !in_array($article->slug, [$old, $new], true)) {
                return;
            }
            if (DB::table('blogs')->where('slug', $new)->where('id', '!=', 12)->exists()
                || DB::table('blogs')->where('slug', $old)->where('id', '!=', 12)->exists()) {
                throw new RuntimeException('Cannot update the app features article: a slug is already used by another article.');
            }
            $redirect = DB::table('blog_slug_redirects')->where('old_slug', $old)->first();
            if ($redirect && $redirect->new_slug !== $new) {
                throw new RuntimeException('Cannot replace an existing blog redirect with a different destination.');
            }
            if ($article->slug === $old) {
                DB::table('blogs')->where('id', 12)->update(['slug' => $new, 'updated_at' => now()]);
            }
            if (!$redirect) {
                DB::table('blog_slug_redirects')->insert([
                    'old_slug' => $old,
                    'new_slug' => $new,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        // Keep the current article URL and its redirect if code is rolled back.
    }
};
