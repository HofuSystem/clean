<?php

namespace App\Support;

use Core\Settings\Services\SettingsService;

class WebsiteContact
{
    public static function whatsapp(): string
    {
        $configured = SettingsService::getDataBaseSetting('whatsapp');
        $number = preg_replace('/\D+/', '', is_scalar($configured) ? (string) $configured : '');
        if (str_starts_with($number, '00')) $number = substr($number, 2);
        if (preg_match('/^05\d{8}$/', $number)) $number = '966' . substr($number, 1);
        return preg_match('/^[1-9]\d{7,14}$/', $number) ? $number : '966559098685';
    }
}
