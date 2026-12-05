<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::transaction(function (): void {
            $pages = DB::table('pages')->where('slug', 'gifts')->whereNull('deleted_at')->where('gift_collections_managed', true)->pluck('id');

            foreach ($pages as $pageId) {
                $gallery = DB::table('sections')->where('page_id', $pageId)->where('template', 'gifts-collections')->whereNull('deleted_at')->value('images');
                $galleryImages = array_map('trim', explode(',', (string) $gallery));

                foreach (['gifts-collection-bouquet', 'gifts-collection-vase'] as $index => $template) {
                    $selected = $galleryImages[$index] ?? '';
                    if ($selected === '') continue;
                    $card = DB::table('sections')->where('page_id', $pageId)->where('template', $template)->whereNull('deleted_at')->first();
                    if (!$card) continue;

                    // The gallery previously won over card images. Keep that
                    // displayed image first while retaining any stored card images.
                    $existing = array_values(array_filter(array_map('trim', explode(',', (string) $card->images)), fn ($image) => $image !== ''));
                    $images = array_values(array_unique(array_merge([$selected], $existing)));
                    $value = implode(',', $images);
                    if (mb_strlen($value) > 255) {
                        throw new RuntimeException('Gift card images exceed the storage limit; review them before migration.');
                    }
                    DB::table('sections')->where('id', $card->id)->update(['images' => $value]);
                }
            }
        });
    }

    public function down(): void
    {
        // Keep images and subsequent edits intact.
    }
};
