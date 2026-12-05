<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $defaults = [
            'gifts-collection-bouquet' => [
                'ar' => ['طبيعية وساحرة', 'تنسيقات من أجود الورود، مصممة بحب لتنقل مشاعرك'],
                'en' => ['Natural and charming', 'Arrangements of the finest roses, made with love to share your feelings'],
            ],
            'gifts-collection-vase' => [
                'ar' => ['أناقة تدوم', 'فازات مصممة بعناية تجمع بين سحر الورود وأناقة التقديم'],
                'en' => ['Lasting elegance', 'Carefully designed vases that pair beautiful roses with elegant presentation'],
            ],
        ];

        $sectionIds = DB::table('sections')->join('pages', 'pages.id', '=', 'sections.page_id')
            ->where('pages.slug', 'gifts')->whereNull('pages.deleted_at')->whereNull('sections.deleted_at')
            ->whereIn('sections.template', array_keys($defaults))
            ->select('sections.id', 'sections.template')->get();

        foreach ($sectionIds as $section) {
            foreach ($defaults[$section->template] as $locale => [$subtitle, $description]) {
                $translation = DB::table('section_translations')->where('section_id', $section->id)->where('locale', $locale);
                (clone $translation)->where(fn ($query) => $query->whereNull('small_title')->orWhere('small_title', ''))
                    ->update(['small_title' => $subtitle]);
                (clone $translation)->where(fn ($query) => $query->whereNull('description')->orWhere('description', ''))
                    ->update(['description' => $description]);
            }
        }
    }

    public function down(): void
    {
        // Preserve any copy edited after initialization.
    }
};
