<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Only replace the known old copy; leave later editorial changes intact.
        DB::table('faq_translations')
            ->where('locale', 'ar')
            ->where('question', 'ما هي مدة التوصيل المعتادة؟')
            ->whereIn('answer', ['للغسيل العادي 24 ساعة. للسجاد 4 أيام.', 'للغسيل العادي 24 ساعة. للسجاد 5 أيام.'])
            ->update(['answer' => 'للغسيل العادي من 21 إلى 24 ساعة، وللسجاد من 4 إلى 7 أيام.']);
        DB::table('faq_translations')
            ->where('locale', 'en')
            ->where('question', 'What is the standard delivery time?')
            ->whereIn('answer', ['24 hours for normal laundry. 4 days for carpets.', '24 hours for normal laundry. 5 days for carpets.'])
            ->update(['answer' => '21 to 24 hours for normal laundry, and 4 to 7 days for carpets.']);
    }

    public function down(): void
    {
        // The previous value may have been either 4 or 5 days; do not guess it.
    }
};
