<?php

namespace Core\Pages\Services;

use Illuminate\Validation\ValidationException;

class WebsitePageSettings
{
    private const KEYS = [
        'pricing' => [
            'website_carpet_price_per_meter', 'website_carpet_duration_ar', 'website_carpet_duration_en',
            'website_clothes_duration_ar', 'website_clothes_duration_en',
        ],
        'coverage' => ['website_pickup_window_ar', 'website_pickup_window_en'],
        'riyadh' => ['website_pickup_window_ar', 'website_pickup_window_en'],
        'privacy' => ['policy_ar', 'policy_en'],
        'terms' => ['terms_ar', 'terms_en'],
        'contact' => ['whatsapp', 'email', 'address'],
    ];

    public static function keys(string $slug): array
    {
        return self::KEYS[$slug] ?? [];
    }

    public static function allowedValues(string $slug, array $values): array
    {
        if (array_diff(array_keys($values), self::keys($slug))) {
            throw ValidationException::withMessages(['website_page_settings' => trans('Invalid settings for this page')]);
        }

        return $values;
    }

    public static function canEdit($user): bool
    {
        if (! $user) return false;
        if ($user->hasRole(['super_admin', 'admin', 'it'])) return true;
        foreach (['dashboard.settings.settings', 'settings.settings', 'settings settings'] as $permission) {
            if ($user->can($permission)) return true;
        }
        return false;
    }
}
