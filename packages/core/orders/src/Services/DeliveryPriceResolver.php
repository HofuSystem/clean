<?php

namespace Core\Orders\Services;

use Core\Orders\Models\DeliveryPrice;
use Illuminate\Database\Eloquent\Builder;

class DeliveryPriceResolver
{
    /** Match the existing category/area rules and select the highest delivery price. */
    public function find(mixed $categoryId, mixed $cityId, mixed $districtId): ?DeliveryPrice
    {
        $query = DeliveryPrice::query();
        foreach (['category_id' => $categoryId, 'city_id' => $cityId, 'district_id' => $districtId] as $column => $identifier) {
            $query->where(function (Builder $scope) use ($column, $identifier): void {
                $scope->whereNull($column);
                if (is_int($identifier) || (is_string($identifier) && ctype_digit($identifier))) {
                    $scope->orWhere($column, $identifier);
                } elseif (is_array($identifier)) {
                    $scope->orWhereIn($column, $identifier);
                }
            });
        }

        return $query->orderBy('price', 'desc')->first();
    }

    /** Use the area's threshold when set, otherwise the configured global threshold. */
    public function charge(?DeliveryPrice $rule, mixed $subtotal, mixed $globalThreshold, mixed $globalCharge): mixed
    {
        $threshold = $rule?->free_delivery ?? $globalThreshold;
        $charge = $rule?->price ?? $globalCharge;
        if (is_numeric($subtotal) && is_numeric($threshold) && (float) $threshold >= 0 && (float) $subtotal >= (float) $threshold) {
            return 0;
        }

        return $charge;
    }
}
