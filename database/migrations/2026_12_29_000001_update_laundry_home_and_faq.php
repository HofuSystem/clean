<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $sections = DB::table('sections')->join('pages', 'pages.id', '=', 'sections.page_id')
                ->where('pages.slug', 'home')->whereNull('pages.deleted_at')->whereNull('sections.deleted_at')
                ->whereIn('sections.template', ['page-introduction', 'hero'])->pluck('sections.id');

            foreach ([
                'ar' => ['غسيلك علينا، ووقتك لك!', 'غسيل وكوي الملابس مع الاستلام والتوصيل في الرياض'],
                'en' => ['Your Laundry Is on Us, Your Time Is Yours!', 'Laundry and Ironing with Pickup and Delivery in Riyadh'],
            ] as $locale => [$old, $new]) {
                DB::table('section_translations')->whereIn('section_id', $sections)
                    ->where('locale', $locale)->where('title', $old)->update(['title' => $new]);
            }

            $order = (int) DB::table('faqs')->selectRaw('MAX(COALESCE(sort_order, id)) AS last_order')->value('last_order');
            foreach ([
                [
                    'ar' => ['كيف أعرف إذا كان حيّي في الرياض ضمن التغطية؟', 'راجع صفحة تغطية المدن والأحياء، ثم حدّد عنوان الاستلام في التطبيق للتأكد من توفر الخدمة.'],
                    'en' => ['Is pickup available in my Riyadh neighborhood?', 'Check the coverage page, then select your pickup address in the app to confirm availability.'],
                ],
                [
                    'ar' => ['أين أجد أسعار غسيل الملابس وكويها؟', 'افتح قائمة الأسعار واختر نوع القطعة، ثم راجع سعر الخدمة التي تحتاجها قبل الطلب.'],
                    'en' => ['Where can I find laundry and ironing prices?', 'Open the price list, find your item and check the price for the service you need before ordering.'],
                ],
                [
                    'ar' => ['كيف أختار بين الغسيل والتنظيف الجاف؟', 'راجع بطاقة العناية على القطعة. إذا كانت تشترط التنظيف الجاف فقط، فاختر التنظيف الجاف وأوضح أي تعليمات خاصة عند الاستلام.'],
                    'en' => ['Should I choose washing or dry cleaning?', 'Check the care label. If it says dry clean only, choose dry cleaning and mention any special instructions at pickup.'],
                ],
                [
                    'ar' => ['كيف أقيس السجادة قبل الطلب؟', 'قِس الطول والعرض بالمتر. للسجادة المستطيلة اضرب الطول في العرض لمعرفة المساحة بالمتر المربع.'],
                    'en' => ['How do I measure a rug before ordering?', 'Measure the length and width in meters. For a rectangular rug, multiply the two measurements to get the area in square meters.'],
                ],
            ] as $translations) {
                if (DB::table('faq_translations')->whereIn('question', array_column($translations, 0))->exists()) {
                    continue;
                }
                $id = DB::table('faqs')->insertGetId(['sort_order' => ++$order, 'created_at' => now(), 'updated_at' => now()]);
                foreach ($translations as $locale => [$question, $answer]) {
                    DB::table('faq_translations')->insert(compact('locale', 'question', 'answer') + ['faq_id' => $id]);
                }
            }
        });
    }

    public function down(): void
    {
        // Preserve subsequent editorial changes.
    }
};
