<?php

namespace App\Support;

class WebsiteIdentity
{
    public const STORES = [
        'App Store' => 'https://apps.apple.com/sa/app/clean-station-ksa/id1670950492',
        'Google Play' => 'https://play.google.com/store/apps/details?id=com.googansolutions.cleanstation',
    ];

    public static function contactPoint(): array
    {
        $phone = preg_replace('/[\s()+-]+/', '', (string) setting('whatsapp'));
        $phone = preg_replace('/^(?:00966|0)(?=5\d{8}$)/', '966', $phone);
        $email = trim((string) setting('email'));

        return array_filter([
            '@type' => 'ContactPoint',
            'contactType' => 'customer service',
            'areaServed' => 'SA',
            'availableLanguage' => ['Arabic', 'English'],
            'telephone' => preg_match('/^9665\d{8}$/', $phone) ? '+'.$phone : null,
            'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
        ]);
    }
}
