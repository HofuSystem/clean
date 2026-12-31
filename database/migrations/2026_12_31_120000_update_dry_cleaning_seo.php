<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $pageId = DB::table('pages')
                ->where('slug', 'dry-cleaning')
                ->whereNull('deleted_at')
                ->value('id');

            if (!$pageId) {
                return;
            }

            $query = DB::table('page_translations')
                ->where('page_id', $pageId)
                ->where('locale', 'ar');

            $row = $query->first();
            if (!$row) {
                return;
            }

            $oldTitle = 'تنظيف جاف ودراي كلين في الرياض | كلين ستيشن';
            $newTitle = 'تنظيف جاف بالرياض من بابك | حقيبة 10 قطع بـ129 ريال — كلين ستيشن';
            $oldDescription = 'خدمة دراي كلين في الرياض للأقمشة الحساسة والبدل والفساتين، مع معالجة مناسبة للحالة واستلام وتوصيل من الباب.';
            $newDescription = 'تنظيف جاف ودراي كلين في الرياض مع الاستلام والتوصيل من بابك بوقت تختاره. حقيبة 10 قطع بـ129 ريال، كل طلب يُعتنى به منفصلاً، غالباً خلال 21–24 ساعة، وتوصيل مجاني للطلبات من 70 ريال. اطلب من تطبيق كلين ستيشن.';

            $updates = [];
            $currentTitle = trim((string) ($row->meta_title ?? ''));
            if ($currentTitle === '' || $currentTitle === $oldTitle) {
                $updates['meta_title'] = $newTitle;
            }

            $currentDescription = trim((string) ($row->meta_description ?? ''));
            if ($currentDescription === '' || $currentDescription === $oldDescription) {
                $updates['meta_description'] = $newDescription;
            }

            if ($updates !== []) {
                $query->update($updates);
            }
        });
    }

    public function down(): void
    {
        // Preserve subsequent editorial changes.
    }
};
