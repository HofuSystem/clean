<?php

namespace Core\Pages\Services;

use Illuminate\Support\Collection;

class HomepageSectionCopy
{
    public const DEFAULTS = [
        'pricing' => [
            'ar' => ['title' => 'الحقائب الاقتصادية', 'small_title' => 'الأسعار', 'description' => 'عبّ الحقيبة بملابسك وادفع سعر ثابت يوفّر عليك، والقطع الزايدة بسعر رمزي'],
            'en' => ['title' => 'Value laundry bags', 'small_title' => 'Pricing', 'description' => 'Fill the bag and pay one fixed price that saves you more, with extra items at a small fee'],
        ],
        'why-us' => [
            'ar' => ['title' => 'كلهم يغسلون... بس كلين ستيشن غير الكل', 'small_title' => 'ليش كلين ستيشن؟'],
            'en' => ['title' => 'Everyone washes... but Clean Station is unlike the rest', 'small_title' => 'Why Clean Station?'],
        ],
        'services' => [
            'ar' => ['title' => 'رحلة العناية المتكاملة', 'small_title' => 'خطوات العمل'],
            'en' => ['title' => 'Complete care journey', 'small_title' => 'Work steps'],
        ],
        'app-features' => [
            'ar' => ['title' => 'كل شي من جوالك', 'small_title' => 'تطبيق كلين ستيشن'],
            'en' => ['title' => 'Everything from your phone', 'small_title' => 'Clean Station App'],
        ],
        'testimonials' => [
            'ar' => ['title' => 'ماذا قال عملاؤنا؟', 'small_title' => 'آراء وتجارب'],
            'en' => ['title' => 'What our customers say', 'small_title' => 'Customer reviews'],
        ],
        'faq' => [
            'ar' => ['title' => 'قبل أن تطلب'],
            'en' => ['title' => 'Before you order'],
        ],
        'home-mobile-cta' => [
            'ar' => ['title' => 'أسرع تطبيق غسيل بالرياض', 'small_title' => 'حمّل التطبيق'],
            'en' => ['title' => 'Fastest Laundry App in Riyadh', 'small_title' => 'Download App'],
        ],
    ];

    public const PRICE_TABLE_DEFAULTS = [
        'ar' => ['small_title' => 'أو بالقطعة، حسب الخدمة', 'description' => 'قائمة الأسعار كاملة'],
        'en' => ['small_title' => 'Or per item, by service', 'description' => 'Full price list'],
    ];

    public static function editorDefaults(Collection $sections): array
    {
        $defaults = self::DEFAULTS;
        $legacyPricing = $sections->firstWhere('template', 'home-pricing-copy');

        foreach (['ar', 'en'] as $locale) {
            $defaults['pricing'][$locale]['small_title'] = self::pricingSubtitle($locale, null, $legacyPricing?->translate($locale, false)?->title);
        }

        return $defaults;
    }

    public static function pricingSubtitle(string $locale, ?string $subtitle, ?string $legacyTitle): string
    {
        return $subtitle ?: ($legacyTitle ?: self::DEFAULTS['pricing'][$locale]['small_title']);
    }

    public static function priceTableLinkLabel(string $locale, ?string $label): string
    {
        $text = trim(preg_replace('/\s*[←→]\s*$/u', '', $label ?? '') ?? '');

        return $text ?: self::PRICE_TABLE_DEFAULTS[$locale]['description'];
    }

    public static function editorFields(Collection $sections, array $templates): array
    {
        $fields = [
            'pricing' => ['title', 'small_title', 'description'],
            'testimonials' => ['title', 'small_title', 'description'],
            'faq' => ['title'],
            'home-mobile-cta' => ['title', 'small_title'],
        ];

        foreach (['order-modes', 'why-us', 'services', 'app-features'] as $template) {
            $fields[$template] = ['title', 'small_title'];
            $section = $sections->firstWhere('template', $template);

            if ($section?->translations->contains(fn ($translation) => self::hasDescription($translation->description))) {
                $fields[$template][] = 'description';
            }
        }

        foreach ($fields as $template => $visible) {
            $templates[$template]['has'] = $visible;
            $templates[$template]['entity'] ??= [];
        }

        return $templates;
    }

    public static function hasDescription(?string $description): bool
    {
        $plain = html_entity_decode(strip_tags((string) $description), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_match('/[^\s\x{200B}\x{FEFF}]/u', $plain) === 1;
    }
}
