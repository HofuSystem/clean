<?php

namespace App\Support;

use Core\Settings\Services\SettingsService;

class WebsiteFooter
{
    public static function defaults(): array
    {
        return [
            ['group' => 'quick', 'label_ar' => 'الرئيسية', 'label_en' => 'Home', 'url' => '/'],
            ['group' => 'quick', 'label_ar' => 'الخدمات', 'label_en' => 'Services', 'url' => '/services'],
            ['group' => 'quick', 'label_ar' => 'قائمة الأسعار', 'label_en' => 'Pricing List', 'url' => '/pricing'],
            ['group' => 'quick', 'label_ar' => 'تغطية المدن والأحياء', 'label_en' => 'Cities & Districts Coverage', 'url' => '/riyadh'],
            ['group' => 'quick', 'label_ar' => 'خدمات الأعمال والشركات', 'label_en' => 'Corporate & B2B Solutions', 'url' => '/b2b'],
            ['group' => 'quick', 'label_ar' => 'لماذا كلين ستيشن', 'label_en' => 'Why Clean Station', 'url' => '/why-us'],
            ['group' => 'quick', 'label_ar' => 'الأسئلة الشائعة', 'label_en' => 'FAQ', 'url' => '/faq'],
            ['group' => 'support', 'label_ar' => 'مركز المساعدة', 'label_en' => 'Help Center', 'url' => 'whatsapp'],
            ['group' => 'support', 'label_ar' => 'سياسة الخصوصية', 'label_en' => 'Privacy Policy', 'url' => '/privacy'],
            ['group' => 'support', 'label_ar' => 'الشروط والأحكام', 'label_en' => 'Terms and Conditions', 'url' => '/terms'],
        ];
    }

    public static function links(): array
    {
        $stored = SettingsService::getDataBaseSetting('website_footer_links');
        if (!is_array($stored)) return self::defaults();
        return array_map(fn ($item) => (array) $item, $stored);
    }

    public static function url(string $link, string $locale): ?string
    {
        if ($link === 'whatsapp') return 'https://wa.me/' . WebsiteContact::whatsapp();
        if (preg_match('~^https://[^\s]+$~i', $link)) return $link;
        if (!str_starts_with($link, '/') || str_starts_with($link, '//')) return null;
        if (preg_match('~^/(?:ar|en)(?:/|$)~', $link)) return url($link);
        return url('/' . ($locale === 'en' ? 'en' : 'ar') . ($link === '/' ? '' : $link));
    }
}
