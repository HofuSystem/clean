<?php

use App\Support\ServiceCardDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $pageId = DB::table('pages')->where('slug', 'services')->value('id');
        if (!$pageId) return;

        foreach (DB::table('sections')->where('page_id', $pageId)->where('template', 'service-card')->whereNull('deleted_at')->get() as $card) {
            $titles = DB::table('section_translations')->where('section_id', $card->id)->pluck('title', 'locale');
            foreach (ServiceCardDefaults::all() as [$link, $icon, $ar, $en]) {
                if ($titles->get('ar') !== $ar[0] || $titles->get('en') !== $en[0]) continue;
                $updates = [];
                if (!$card->link_url) $updates['link_url'] = $link;
                if (!$card->icon_class) $updates['icon_class'] = $icon;
                if ($updates) DB::table('sections')->where('id', $card->id)->update($updates);
                break;
            }
        }
    }

    public function down(): void
    {
        // Retain existing card links and icons when rolling back.
    }
};
