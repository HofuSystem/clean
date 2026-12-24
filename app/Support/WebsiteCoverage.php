<?php

namespace App\Support;

use Core\Info\Models\City;
use Illuminate\Support\Collection;

class WebsiteCoverage
{
    public static function cities(): Collection
    {
        $cities = City::whereIn('id', [2, 13])
            ->where('status', 'active')
            ->with(['districts' => function ($q) {
                $q->where('status', 'active');
            }, 'translations', 'districts.translations'])
            ->orderBy('id')
            ->get();

        // Keep the public list and its count in sync while legacy duplicate rows
        // are still referenced by saved addresses. Normalize the known spelling
        // variants before selecting the lowest-ID display record for each city.
        $normalizeDistrictName = static function (?string $name): string {
            $name = trim((string) $name);
            $name = preg_replace('/^حي\s+/u', '', $name) ?? $name;
            return strtr($name, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي']);
        };

        foreach ($cities as $city) {
            $seenDistricts = [];
            $districts = $city->districts
                ->sortBy('id')
                ->filter(function ($district) use (&$seenDistricts, $normalizeDistrictName) {
                    $name = $normalizeDistrictName($district->translate('ar')?->name);
                    if ($name === '' || $name === $normalizeDistrictName('غير موجود بالقائمة') || isset($seenDistricts[$name])) {
                        return false;
                    }
                    $seenDistricts[$name] = true;
                    return true;
                })
                ->values();
            $city->setRelation('districts', $districts);
        }

        return $cities;
    }
}
