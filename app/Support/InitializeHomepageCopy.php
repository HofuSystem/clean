<?php

namespace App\Support;

use Core\Pages\Services\HomepageSectionCopy;
use Illuminate\Support\Facades\DB;

final class InitializeHomepageCopy
{
    // Only for the cutover migration and initial creation, never on page reads or edits.
    public static function run(int $pageId): void
    {
        DB::transaction(function () use ($pageId) {
            $page = DB::table('pages')->where('id', $pageId)->where('slug', 'home')
                ->whereNull('deleted_at')->lockForUpdate()->first();
            if (! $page) {
                return;
            }

            // Include deleted rows so an intentionally removed singleton stays removed.
            $sections = DB::table('sections')->where('page_id', $pageId)->orderBy('order')->get();
            $order = (int) $sections->max('order');
            $pricing = $sections->whereNull('deleted_at')->firstWhere('template', 'home-pricing-copy');
            $legacy = $pricing ? DB::table('section_translations')->where('section_id', $pricing->id)->pluck('title', 'locale') : [];
            $defaults = HomepageSectionCopy::DEFAULTS;
            foreach (['ar', 'en'] as $lang) {
                $ar = $lang === 'ar';
                $subtitle = $legacy[$lang] ?? null;
                if (filled($subtitle)) {
                    $defaults['pricing'][$lang]['small_title'] = $subtitle;
                }
                $defaults['order-modes'][$lang] = [
                    'title' => $ar ? 'طريقتين للطلب من التطبيق' : 'Two ways to order in the app',
                    'small_title' => $ar ? 'الأسعار نفسها في الطريقتين، وكلها واضحة في التطبيق' : 'Same prices both ways, all clearly shown in the app',
                ];
                $defaults['home-pricing-copy'][$lang] = ['title' => $defaults['pricing'][$lang]['small_title']] + HomepageSectionCopy::PRICE_TABLE_DEFAULTS[$lang];
                $defaults['home-closing-cta'][$lang] = [
                    'title' => $ar ? 'سلّمنا غسيلك… ويرجع لك في وقتك' : 'Hand us your laundry, get it back on your time',
                    'small_title' => $ar ? 'تختار وقت الاستلام والتسليم' : 'You choose pickup and delivery times',
                    'description' => $ar ? 'طلب كل عميل يُغسل لحاله' : "Every customer's order washed separately",
                    'link_text' => $ar ? 'توصيل مجاني للطلبات بـ:free_delivery ريال وما فوق' : 'Free delivery on orders of SAR :free_delivery and above',
                    'steps_text' => json_encode([
                        'prompt' => $ar ? 'للاستفسارات والملاحظات:' : 'Questions or feedback?',
                        'link' => $ar ? 'تواصل مع خدمة العملاء عبر واتساب' : 'Contact customer service on WhatsApp',
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ];
            }

            foreach ($defaults as $template => $translations) {
                $section = $sections->whereNull('deleted_at')->firstWhere('template', $template);
                if (! $section) {
                    if ($sections->contains('template', $template) || ! in_array($template, ['home-pricing-copy', 'home-closing-cta'], true)) {
                        continue;
                    }
                    $id = DB::table('sections')->insertGetId([
                        'page_id' => $pageId, 'template' => $template, 'order' => ++$order,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    foreach ($translations as $lang => $copy) {
                        DB::table('section_translations')->insert(['section_id' => $id, 'locale' => $lang] + $copy);
                    }
                    continue;
                }

                // Never change a saved title, a custom banner, or a translated table label.
                if (in_array($template, ['home-pricing-copy', 'home-closing-cta'], true)) {
                    continue;
                }
                foreach ($translations as $lang => $copy) {
                    foreach (['small_title', 'description'] as $field) {
                        if (! isset($copy[$field])) {
                            continue;
                        }
                        DB::table('section_translations')->where('section_id', $section->id)->where('locale', $lang)
                            ->where(fn ($query) => $query->whereNull($field)->orWhere($field, ''))
                            ->update([$field => $copy[$field]]);
                    }
                }
            }
        });
    }
}
