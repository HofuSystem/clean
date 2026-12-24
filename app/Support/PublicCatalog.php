<?php

namespace App\Support;

use App\Http\Controllers\PageController;
use Core\Pages\Models\Page;
use Core\Pages\Services\WebsitePageIntroduction;
use Core\Settings\Models\Setting;

class PublicCatalog
{
    public function markdown(string $lang, string $query = '', bool $pricingOnly = false): string
    {
        $previous = app()->getLocale();
        app()->setLocale($lang);
        try {
            $ar = $lang === 'ar';
            $base = url('/'.$lang);
            $title = $ar ? 'كلين ستيشن | خدمات الغسيل في الرياض' : 'Clean Station | Laundry services in Riyadh';
            $lines = [$query === '' ? "# $title" : '# Search results', '', "[$title]($base)", ''];
            $entries = $pricingOnly ? [] : $this->services($lang, $base);
            $prices = $ar ? 'الأسعار في الرياض' : 'Prices in Riyadh';
            foreach ($this->prices($ar) as $price) {
                $entries[] = "- [$prices]($base/pricing) — ".$price;
            }
            $words = preg_split('/[^\p{L}\p{N}]+/u', self::normalize($query), -1, PREG_SPLIT_NO_EMPTY);
            $keywords = array_diff($words, ['كم', 'سعر', 'تكلفه', 'ما', 'هو', 'how', 'much', 'is', 'the', 'of', 'a', 'for', 'price']);
            if ($keywords) {
                $words = $keywords;
            }
            $matches = array_filter($entries, static function ($entry) use ($words) {
                if (! $words) {
                    return true;
                }
                $text = self::normalize(preg_replace('/\]\([^)]+\)/', ' ', $entry));
                foreach ($words as $word) {
                    if (! str_contains($text, $word)) {
                        return false;
                    }
                }

                return true;
            });

            return implode("\n", [...$lines, ...($matches ?: [$ar ? 'لا توجد نتائج.' : 'No results.'])])."\n";
        } finally {
            app()->setLocale($previous);
        }
    }

    private static function normalize(string $text): string
    {
        $text = strtr(mb_strtolower($text), ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي']);
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0640}]/u', '', $text);

        return preg_replace('/(?<!\p{L})ال(?=\p{Arabic}{3})/u', '', $text);
    }

    private function services(string $lang, string $base): array
    {
        $ar = $lang === 'ar';
        $info = [
            'faq' => $ar ? 'الأسئلة الشائعة' : 'Frequently asked questions',
            'contact' => $ar ? 'تواصل معنا' : 'Contact us',
            'why-us' => $ar ? 'عن كلين ستيشن' : 'About Clean Station',
        ];
        $pages = Page::with(['translations', 'sections' => fn ($query) => $query
            ->whereIn('template', ['service-faq', 'home-faq-item', 'faq', WebsitePageIntroduction::TEMPLATE])
            ->with('translations')])->where('is_active', true)
            ->whereIn('slug', ['home', ...WebsiteServicePages::SLUGS, ...array_keys($info)])
            ->get()->keyBy('slug');
        $entries = [$ar ? "- [تغطية الرياض]($base/riyadh)" : "- [Riyadh coverage]($base/riyadh)"];
        $additional = WebsiteServicePages::additional();
        $minimum = Setting::where('key', 'free_delivery')->value('value');
        $minimum = is_numeric($minimum) && $minimum >= 0 ? (float) $minimum : null;
        foreach (WebsiteFaqs::forHome($pages->get('home'), $lang, $minimum) as $faq) {
            $entries[] = '- ['.self::plain($faq['q'])."]($base#faq) — ".self::plain($faq['a']);
        }
        foreach (WebsiteFaqs::forPage($pages->get('faq')) as $faq) {
            $entries[] = '- ['.self::plain($faq['q'])."]($base/faq#faq-section) — ".self::plain($faq['a']);
        }
        foreach (PageController::serviceDefaults() as $slug => $service) {
            if (isset($additional[$slug]) && ! $pages->has($slug)) {
                continue;
            }
            $copy = $pages->get($slug)?->translate($lang);
            $name = self::plain($copy?->title ?: $service[$lang]['name']);
            $description = self::plain($copy?->description ?: $service[$lang]['description']);
            $url = "$base/services/$slug";
            $entries[] = "- [$name]($url) — $description";
            $duration = WebsiteServicePages::duration($slug, $lang);
            $faqs = WebsiteServicePages::faqs($pages->get($slug), $lang, $service[$lang]['faqs'] ?? [], $duration);
            foreach ($faqs as $faq) {
                $entries[] = "- [$name]($url#faq) — ".self::plain($faq['q']).' '.self::plain($faq['a']);
            }
        }
        foreach ($info as $slug => $label) {
            if ($pages->has($slug)) {
                $path = $slug === 'contact' ? 'contact-us' : $slug;
                $entries[] = "- [$label]($base/$path) ".self::plain($pages[$slug]->translate($lang)?->meta_description);
            }
        }

        return $entries;
    }

    public function prices(bool $ar): iterable
    {
        $settings = Setting::whereIn('key', ['website_carpet_price_per_meter', 'free_delivery'])->pluck('value', 'key');
        $min = $settings->get('free_delivery');
        if (is_numeric($min) && $min >= 0) {
            yield $ar ? "استلام وتوصيل مجاني للطلبات من $min ر.س وفق السياسة المعتمدة" : "Free pickup and delivery from $min SAR under the delivery policy";
        }
        $labels = $ar ? ['غسيل وكي', 'كوي فقط', 'غسيل جاف'] : ['Wash & Iron', 'Iron Only', 'Dry Clean'];
        foreach (WebsitePrices::categories() as $category) {
            $name = self::plain($category->name);
            if ($category->slug === WebsiteBagPrices::CATEGORY_SLUG) {
                $catalog = WebsiteBagPrices::catalog(false);
                foreach ($catalog['bags'] as $bag) {
                    foreach (WebsiteBagPrices::options($bag, $catalog['extraPrices']) as $option) {
                        if (! is_numeric($option['price'])) {
                            continue;
                        }
                        $item = self::plain($bag->name);
                        if ($count = $option['pieces_count']) {
                            [$item] = WebsiteBagPrices::titleAndCapacity($item);
                            $item .= " ($count ".($ar ? 'قطعة' : 'pieces').')';
                        }
                        $item .= ' — '.$option['price'].' SAR';
                        if (is_numeric($extra = $option['extra_piece_price'])) {
                            $item .= $ar ? "، القطعة الإضافية $extra ر.س" : ", extra piece $extra SAR";
                        }
                        yield "$name — $item";
                    }
                }

                continue;
            }
            $carpet = $category->slug === 'carpets-furnishings';
            $rate = $settings->get('website_carpet_price_per_meter');
            if ($carpet && is_numeric($rate) && $rate >= 0) {
                yield "$name — $rate SAR/m²";
            }
            foreach (WebsitePrices::rows($category, $ar) as [$item, $wash, $iron, $dry]) {
                $amounts = [];
                foreach ([$wash, $carpet ? null : $iron, $dry] as $index => $product) {
                    if ($product) {
                        $amounts[] = $labels[$index].' '.$product->price.' SAR';
                    }
                }
                if ($amounts) {
                    yield "$name — ".self::plain($item).' — '.implode(', ', $amounts);
                }
            }
        }
    }

    private static function plain(?string $text): string
    {
        $text = strip_tags(html_entity_decode($text ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return str_replace(['[', ']'], ['(', ')'], trim(preg_replace('/\s+/u', ' ', $text)));
    }
}
