<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $pages = DB::table('pages')->where('slug', 'services')->where('is_active', true)
                ->whereNull('deleted_at')->pluck('id');
            $sections = DB::table('sections')->whereIn('page_id', $pages)
                ->whereIn('template', ['services', 'page-introduction'])->whereNull('deleted_at')->pluck('id');

            foreach ([
                'ar' => [
                    [['خدمات غسيل الملابس والعناية بالمفروشات | كلين ستيشن', 'خدماتنا | كلين ستيشن', 'خدمات الغسيل | كلين ستيشن'], 'مغسلة ملابس في الرياض مع استلام وتوصيل | كلين ستيشن'],
                    [['خدمات ذكية لحياة أسهل', 'خدمات الغسيل'], 'غسيل وكوي الملابس مع الاستلام والتوصيل في الرياض'],
                    [['نجمع بين أحدث تقنيات الغسيل والعناية الفائقة بالتفاصيل.', 'تعرّف على خدماتنا.'], 'تستلم كلين ستيشن ملابسك من باب البيت وتعيدها بعد الغسيل والكي. حدّد عنوانك في التطبيق واختر موعدي الاستلام والتوصيل من المواعيد المتاحة في حيّك.'],
                ],
                'en' => [
                    [['Laundry & Fabric Care Services in Riyadh | Clean Station', 'Our Services | Clean Station', 'Laundry Services | Clean Station'], 'Laundry Pickup and Delivery in Riyadh | Clean Station'],
                    [['Smart Services, Easier Life', 'Laundry Services'], 'Laundry pickup and delivery in Riyadh'],
                    [['Combining latest tech with extreme care.', 'Explore our services.'], 'Clean Station picks up your clothes at your door and returns them washed and ironed. Enter your address in the app to choose pickup and delivery times available in your neighbourhood.'],
                ],
            ] as $locale => [[$oldMeta, $meta], [$oldTitles, $title], [$oldDescriptions, $description]]) {
                DB::table('page_translations')->whereIn('page_id', $pages)->where('locale', $locale)
                    ->whereIn('meta_title', $oldMeta)->update(['meta_title' => $meta]);
                $translations = DB::table('section_translations')->whereIn('section_id', $sections)->where('locale', $locale);
                (clone $translations)->whereIn('title', $oldTitles)->update(['title' => $title]);
                foreach ($oldDescriptions as $old) {
                    (clone $translations)->whereIn('description', [$old, "<p>$old</p>"])->update(['description' => $description]);
                }
            }
        });
    }

    public function down(): void
    {
        // Retain editable content, including any subsequent dashboard changes.
    }
};
