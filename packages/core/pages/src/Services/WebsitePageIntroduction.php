<?php

namespace Core\Pages\Services;

use App\Support\WebsiteTiming;
use Core\Pages\Models\Page;
use Core\Pages\Models\SectionTranslation;

class WebsitePageIntroduction
{
    public const TEMPLATE = 'page-introduction';

    public static function fields(string $slug): array
    {
        return match ($slug) {
            'home', 'services', 'b2b', 'faq', 'gifts' => ['title', 'small_title', 'description'],
            'pricing', 'coverage', 'riyadh', 'contact' => ['title', 'description'],
            'app', 'why-us', 'privacy', 'terms' => ['title'],
            default => [],
        };
    }

    public static function legacyTemplate(string $slug): ?string
    {
        return match ($slug) {
            'home' => 'hero',
            'gifts' => 'gifts-hero',
            'riyadh' => 'coverage',
            'app' => 'app-features',
            'services', 'b2b', 'faq', 'pricing', 'coverage', 'contact' => $slug,
            default => null,
        };
    }

    public static function saved(?Page $page, string $locale): ?SectionTranslation
    {
        return $page?->sections->firstWhere('template', self::TEMPLATE)?->translate($locale);
    }

    public static function pricingDescription(string $description, string $locale, ?float $threshold): string
    {
        $lines = explode("\n", $description);
        if ($threshold === null) {
            $lines = array_filter($lines, fn ($line) => !str_contains($line, ':free_delivery'));
        }

        return strtr(implode("\n", $lines), [
            ':clothes_duration' => WebsiteTiming::clothes($locale),
            ':free_delivery' => (string) $threshold,
        ]);
    }

    public static function editorValues(Page $page, string $locale): array
    {
        if ($page->slug === 'home') {
            $section = $page->sections->firstWhere('template', self::TEMPLATE)
                ?? $page->sections->firstWhere('template', 'hero');
            $copy = $section?->translate($locale, false);

            return [
                'title' => $copy?->title ?? '',
                'small_title' => $copy?->small_title ?? '',
                'description' => $section?->template === self::TEMPLATE
                    ? ($copy?->description ?? '')
                    : trim(strip_tags(preg_replace('~</p>\s*<p\b[^>]*>|<br\s*/?>~i', "\n", html_entity_decode((string) $copy?->description, ENT_QUOTES | ENT_HTML5, 'UTF-8')))),
            ];
        }

        $ar = $locale === 'ar';
        $legacy = $page->sections->firstWhere('template', self::legacyTemplate($page->slug))?->translate($locale);
        $translation = $page->translate($locale);
        $titles = match ($page->slug) {
            'services' => ['خدمات الغسيل والكي والتنظيف الجاف', 'Laundry, Ironing and Dry Cleaning Services'],
            'b2b' => ['حلول غسيل متكاملة لقطاع الأعمال والمنشآت', 'Integrated Laundry Solutions for Enterprises'],
            'faq' => ['الأسئلة الشائعة عن كلين ستيشن', 'Clean Station FAQs'],
            'gifts' => ['نهتم بما ترتديه ونعتني بما تهديه', 'We care for what you wear and what you give'],
            'pricing' => ['قائمة الأسعار', 'Pricing List'],
            'coverage', 'riyadh' => ['تغطية الأحياء والمدن', 'Districts & Cities Coverage'],
            'contact' => ['تواصل مع كلين ستيشن', 'Contact Clean Station'],
            'app' => ['مميزات تطبيق كلين ستيشن', 'Clean Station App Features'],
            'privacy' => ['سياسة الخصوصية | كلين ستيشن', 'Privacy Policy | Clean Station'],
            'terms' => ['الشروط والأحكام | كلين ستيشن', 'Terms and Conditions | Clean Station'],
            default => ['', ''],
        };
        $title = match ($page->slug) {
            'contact', 'app', 'privacy', 'terms' => null,
            'gifts' => $legacy?->title ?: $translation?->title,
            'why-us' => $translation?->title,
            default => $legacy?->title,
        };

        $subtitle = $legacy?->small_title ?: match ($page->slug) {
            'gifts' => $ar ? 'جديد · الورود والهدايا' : 'New · Flowers & Gifts',
            'services' => $ar ? 'خدمات متكاملة' : 'All Services',
            'b2b' => $ar ? 'حلول الشركات والأعمال B2B' : 'B2B Corporate Solutions',
            default => '',
        };
        $description = $legacy?->description;
        if ($page->slug === 'gifts' && blank($description)) {
            $description = $translation?->description ?: ($ar
                ? 'باقات ورود وفازات فاخرة، تهديها لنفسك أو لمن تحب، وتختار موعد التوصيل من تطبيق كلين ستيشن'
                : 'Flower bouquets and luxury vases for yourself or someone special, with the delivery time you choose in the Clean Station app');
        }
        if ($page->slug === 'services' && blank($description)) {
            $description = $ar ? 'تعرّف على خدمات الغسيل والعناية بالأقمشة مع الاستلام والتوصيل.' : 'Explore laundry and fabric care services with pickup and delivery.';
        }
        if ($page->slug === 'b2b' && $description === null) {
            $description = $ar
                ? 'نقدم حلول غسيل وتعقيم متطورة بالتعاون مع الفنادق، الشقق المخدومة، المستشفيات، المراكز الرياضية، وصالونات التجميل مع نظام رقمي دقيق لإدارة الطلبات.'
                : 'Advanced laundering and sanitization solutions tailored for hotels, serviced apartments, clinics, wellness clubs, and salons with full digital lifecycle tracking.';
        }
        if ($page->slug === 'pricing' && blank($description)) {
            $description = $ar
                ? "غسيل ملابسك يرجع لك جاهز ومرتب :clothes_duration.\nاستلام وتوصيل مجاني لباب بيتك للطلبات بـ :free_delivery ريال وفوق."
                : "Your laundry is delivered back clean and organized within :clothes_duration.\nFree pickup and delivery for orders of :free_delivery SAR and above.";
        }
        if (in_array($page->slug, ['coverage', 'riyadh'], true) && blank($description)) {
            $description = $ar
                ? 'نخدمك في أكثر من :count حياً نشطاً بالرياض والمبرز (الأحساء) مع استلام وتوصيل لباب بيتك، وقريباً في جدة والدمام.'
                : 'Serving you in over :count active districts across Riyadh & Al-Mubarraz (Al-Ahsa) with door-to-door delivery, and coming soon to Jeddah & Dammam.';
        }
        $saved = self::saved($page, $locale);

        return [
            'title' => $saved?->title ?: ($title ?: $titles[$ar ? 0 : 1]),
            'small_title' => $saved?->small_title ?? $subtitle,
            'description' => $saved?->description ?? trim(strip_tags(preg_replace(
                '~</p>\s*<p\b[^>]*>|<br\s*/?>~i', "\n", html_entity_decode((string) $description, ENT_QUOTES | ENT_HTML5, 'UTF-8')
            ))),
        ];
    }
}
