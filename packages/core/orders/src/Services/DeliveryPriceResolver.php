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
}
