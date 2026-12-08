<?php

namespace App\Support;

use Core\Settings\Services\SettingsService;

class WebsiteTiming
{
    public static function clothes(string $locale): string
    {
        $locale = $locale === 'ar' ? 'ar' : 'en';
        $value = SettingsService::getDataBaseSetting('website_clothes_duration_' . $locale);
        return is_string($value) && trim($value) !== ''
            ? trim($value)
            : ($locale === 'ar' ? 'من 21 إلى 24 ساعة' : '21 to 24 hours');
    }

    public static function carpet(string $locale): string
    {
        $locale = $locale === 'ar' ? 'ar' : 'en';
        $value = SettingsService::getDataBaseSetting('website_carpet_duration_' . $locale);

        return is_string($value) && trim($value) !== ''
            ? trim($value)
            : ($locale === 'ar' ? 'من 4 إلى 7 أيام' : '4 to 7 days');
    }
}
